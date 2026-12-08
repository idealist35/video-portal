<?php
/**
 * Concurrent device cap.
 *
 * What this does and does not buy: it limits how many browsers one account can
 * be signed in on, which is a control against a shared password, not against
 * bulk extraction. A scraper running twenty workers behind one cookie is still
 * one device — that is what the distinct-episode cap in media_access.php is
 * for. The two answer different halves of the same message.
 *
 * Identity is a long-lived cookie, not the session id, because the session
 * cookie here has lifetime 0 and a returning visitor arrives with a new session
 * every time they reopen the browser.
 *
 * Everything fails open. Losing the database should cost the cap, never the
 * ability to sign in.
 */

declare(strict_types=1);

const DEVICE_COOKIE = 'univeome_device';
const DEVICE_COOKIE_LIFETIME = 31536000;  // one year
const DEVICE_TOUCH_SECONDS = 300;         // how stale last_seen may get

/**
 * This browser's device id, minting and setting one when it has none.
 *
 * Returns '' when no id exists and none can be set because output has already
 * started; the caller then skips the cap for this request rather than guessing.
 */
function currentDeviceId(): string
{
    $existing = (string) ($_COOKIE[DEVICE_COOKIE] ?? '');
    if (preg_match('/^[a-f0-9]{32}$/', $existing) === 1) {
        return $existing;
    }

    if (headers_sent()) {
        return '';
    }

    $id = bin2hex(random_bytes(16));
    setcookie(DEVICE_COOKIE, $id, [
        'expires'  => time() + DEVICE_COOKIE_LIFETIME,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[DEVICE_COOKIE] = $id;

    return $id;
}

/**
 * The caller's address, via the media module when it is loaded.
 *
 * Only public/index.php pulls both in today, but this file should not fatal if
 * it is ever required on its own.
 */
function deviceClientIp(): string
{
    return function_exists('mediaAccessClientIp')
        ? mediaAccessClientIp()
        : (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

/**
 * Record this browser against the account and apply the cap.
 *
 * Returns false when this device has been evicted by a newer sign-in, which
 * tells the caller to treat the request as signed out.
 *
 * @param array<string, mixed> $user
 */
function registerUserDevice(array $user): bool
{
    static $checked = null;
    if ($checked !== null) {
        return $checked;
    }
    $checked = true;

    if (MAX_ACTIVE_DEVICES <= 0) {
        return true;
    }

    $deviceId = currentDeviceId();
    if ($deviceId === '') {
        return true;
    }

    try {
        $db = getDB();
        $userId = (int) $user['id'];

        $stmt = $db->prepare("SELECT id, revoked_at, last_seen_at FROM user_devices WHERE user_id = :uid AND device_id = :did");
        $stmt->execute([':uid' => $userId, ':did' => $deviceId]);
        $row = $stmt->fetch();

        if ($row && !empty($row['revoked_at'])) {
            return $checked = false;
        }

        if ($row) {
            // Touching on every request would write on every page view for no
            // gain; the cap only needs last_seen accurate to a few minutes.
            if (strtotime((string) $row['last_seen_at']) < time() - DEVICE_TOUCH_SECONDS) {
                $stmt = $db->prepare("UPDATE user_devices SET last_seen_at = datetime('now'), ip = :ip WHERE id = :id");
                $stmt->execute([':ip' => deviceClientIp(), ':id' => (int) $row['id']]);
            }
            return true;
        }

        $stmt = $db->prepare("
            INSERT INTO user_devices (user_id, device_id, ip, user_agent)
            VALUES (:uid, :did, :ip, :ua)
        ");
        $stmt->execute([
            ':uid' => $userId,
            ':did' => $deviceId,
            ':ip'  => deviceClientIp(),
            ':ua'  => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);

        enforceDeviceLimit($userId, $deviceId);
    } catch (\Throwable $e) {
        error_log('device cap unavailable, allowing: ' . $e->getMessage());
        return true;
    }

    return true;
}

/**
 * Revoke the least recently seen devices until the account is back at the cap.
 *
 * The device making the current request is never the one evicted: a new sign-in
 * should push off the oldest browser, not refuse the person in front of you.
 */
function enforceDeviceLimit(int $userId, string $keepDeviceId): void
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id FROM user_devices
        WHERE user_id = :uid AND revoked_at IS NULL AND device_id <> :keep
        ORDER BY last_seen_at DESC
    ");
    $stmt->execute([':uid' => $userId, ':keep' => $keepDeviceId]);
    $others = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    // The current device occupies one slot, so the rest may fill the remainder.
    $surplus = array_slice($others, max(0, MAX_ACTIVE_DEVICES - 1));
    if (!$surplus) {
        return;
    }

    $stmt = $db->prepare("UPDATE user_devices SET revoked_at = datetime('now') WHERE id = :id");
    foreach ($surplus as $id) {
        $stmt->execute([':id' => (int) $id]);
    }

    error_log(sprintf(
        'device-cap user_id=%d limit=%d revoked=%d',
        $userId,
        MAX_ACTIVE_DEVICES,
        count($surplus)
    ));
}

/**
 * Drop this browser's registration, so signing out frees its slot.
 */
function forgetUserDevice(int $userId): void
{
    $deviceId = (string) ($_COOKIE[DEVICE_COOKIE] ?? '');
    if ($deviceId === '') {
        return;
    }

    try {
        $stmt = getDB()->prepare("DELETE FROM user_devices WHERE user_id = :uid AND device_id = :did");
        $stmt->execute([':uid' => $userId, ':did' => $deviceId]);
    } catch (\Throwable $e) {
        error_log('device forget failed: ' . $e->getMessage());
    }
}
