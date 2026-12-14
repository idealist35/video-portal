<?php
declare(strict_types=1);

const BL_SOURCE = 'bl';

function passwordLoginPath(): string
{
    return BL_LOGIN && PASSWORD_LOGIN ? '/login/password' : '/login';
}

function withNext(string $path, ?string $next): string
{
    return $path . ($next === null ? '' : '?next=' . rawurlencode($next));
}

/** @param array<string, string> $typed */
function formError(string $key, array $typed = []): void
{
    if (!BL_LOGIN) {
        setFlash('error', t($key));
        return;
    }
    ensureSession();
    $_SESSION['form_error'] = ['key' => $key, 'typed' => array_map(static fn ($v): string => mb_substr((string) $v, 0, 60), $typed)];
}

/** @return array{key: string, typed: array<string, string>}|null */
function takeFormError(): ?array
{
    ensureSession();
    $error = $_SESSION['form_error'] ?? null;
    unset($_SESSION['form_error']);
    return is_array($error) ? $error : null;
}

function blNormalizeMsisdn(string $input): ?string
{
    $msisdn = bdMobileDigits($input);
    return $msisdn !== null && in_array('0' . substr($msisdn, 3, 2), BL_PREFIXES, true) ? $msisdn : null;
}

function blPrefixText(): string
{
    $prefixes = BL_PREFIXES;
    $last = array_pop($prefixes);
    return $prefixes === [] ? (string) $last : implode(', ', $prefixes) . ' ' . t('bl.or') . ' ' . $last;
}

/** @param array<string, mixed>|null $user */
function isBlSubscriber(?array $user): bool
{
    return $user !== null && (($user['source'] ?? null) === BL_SOURCE
        || (!PASSWORD_LOGIN && blNormalizeMsisdn((string) ($user['phone'] ?? '')) !== null));
}

/** @param array<string, mixed>|null $user */
function blHasLiveSubscription(?array $user): bool
{
    return hasActiveSubscription($user) && ($user['subscription_status'] ?? 'active') !== 'inactive';
}

/** @return list<string> */
function blPhoneSpellings(string $msisdn): array
{
    return [$msisdn, '+' . $msisdn, '0' . substr($msisdn, 3)];
}

function blHasPasswordAccount(string $msisdn): bool
{
    $stmt = getDB()->prepare("SELECT 1 FROM users WHERE phone IN (?, ?, ?) AND phone <> '' AND COALESCE(source, '') <> ? LIMIT 1");
    $stmt->execute([...blPhoneSpellings($msisdn), BL_SOURCE]);
    return $stmt->fetchColumn() !== false;
}

/** @return array<string, mixed>|null */
function blFindSubscriber(string $msisdn): ?array
{
    if (PASSWORD_LOGIN) {
        $stmt = getDB()->prepare("SELECT * FROM users WHERE phone = :phone AND phone <> '' AND source = :source LIMIT 1");
        $stmt->execute([':phone' => $msisdn, ':source' => BL_SOURCE]);
        return $stmt->fetch() ?: null;
    }
    [$intl, $plus, $local] = blPhoneSpellings($msisdn);
    $stmt = getDB()->prepare("SELECT * FROM users WHERE phone IN (:intl, :plus, :local) AND phone <> ''
        ORDER BY source = :source DESC, phone = :intl DESC LIMIT 1");
    $stmt->execute([':intl' => $intl, ':plus' => $plus, ':local' => $local, ':source' => BL_SOURCE]);
    return $stmt->fetch() ?: null;
}

function blDeviceBlock(string $deviceId): ?string
{
    $stmt = getDB()->prepare("SELECT ref FROM bl_login_blocks WHERE device_id = :device AND created_at >= datetime('now', '-1 day')");
    $stmt->execute([':device' => $deviceId]);
    return $stmt->fetchColumn() ?: null;
}

function blRecordMiss(string $deviceId, string $msisdn): bool
{
    if ($deviceId === '') {
        return false;
    }
    $db = getDB();
    $db->exec("DELETE FROM bl_login_misses WHERE created_at < datetime('now', '-1 day')");
    $db->exec("DELETE FROM bl_login_blocks WHERE created_at < datetime('now', '-1 day')");
    $stmt = $db->prepare("INSERT OR IGNORE INTO bl_login_misses (device_id, msisdn) VALUES (:device, :msisdn)");
    $stmt->execute([':device' => $deviceId, ':msisdn' => $msisdn]);
    $stmt = $db->prepare("SELECT COUNT(*) FROM bl_login_misses WHERE device_id = :device");
    $stmt->execute([':device' => $deviceId]);
    if ((int) $stmt->fetchColumn() < BL_DEVICE_MISS_LIMIT) {
        return false;
    }
    $ref = strtoupper(substr(hash('sha256', $deviceId), 0, 8));
    $stmt = $db->prepare("INSERT OR REPLACE INTO bl_login_blocks (device_id, ref) VALUES (:device, :ref)");
    $stmt->execute([':device' => $deviceId, ':ref' => $ref]);
    error_log('bl-login: device blocked ref=' . $ref);
    return true;
}

function blClearMisses(string $deviceId): void
{
    getDB()->prepare("DELETE FROM bl_login_misses WHERE device_id = :device")->execute([':device' => $deviceId]);
}

function blSetPopup(string $type): void
{
    ensureSession();
    $_SESSION['bl_popup'] = $type;
}

function blTakePopup(): ?string
{
    ensureSession();
    $type = $_SESSION['bl_popup'] ?? null;
    unset($_SESSION['bl_popup']);
    return is_string($type) ? $type : null;
}

function handleBlLogin(string $method, ?string $next): void
{
    $user = getCurrentUser();
    if ($user !== null) {
        header('Location: ' . (isBlSubscriber($user) && !hasActiveSubscription($user) ? withNext('/subscribe', $next) : ($next ?? '/')));
        exit;
    }
    $deviceId = currentDeviceId();
    $loginUrl = withNext('/login', $next);

    if ($method === 'POST') {
        $typed = is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '';
        if (!validateCsrf()) {
            formError('flash.invalid_form', ['phone' => $typed]);
            header('Location: ' . $loginUrl);
            exit;
        }
        if (blDeviceBlock($deviceId) !== null) {
            header('Location: ' . $loginUrl);
            exit;
        }
        $msisdn = blNormalizeMsisdn($typed);
        if ($msisdn === null) {
            formError('bl.invalid_number', ['phone' => $typed]);
            header('Location: ' . $loginUrl);
            exit;
        }
        $_SESSION['bl_msisdn'] = $msisdn;
        $subscriber = blFindSubscriber($msisdn);
        if (hasActiveSubscription($subscriber)) {
            signInUser($subscriber, true);
            blSetPopup('login_success');
            header('Location: ' . ($next ?? '/'));
            exit;
        }
        if (PASSWORD_LOGIN && blHasPasswordAccount($msisdn)) {
            formError('bl.has_password_account', ['phone' => $typed]);
            header('Location: ' . withNext(passwordLoginPath(), $next));
            exit;
        }
        if (blRecordMiss($deviceId, $msisdn)) {
            unset($_SESSION['bl_msisdn']);
            header('Location: ' . $loginUrl);
            exit;
        }
        blSetPopup('not_subscribed');
        header('Location: ' . withNext('/subscribe', $next));
        exit;
    }

    render('bl-login', [
        'pageTitle' => t('page.login'),
        'next' => $next,
        'blockRef' => blDeviceBlock($deviceId),
    ]);
}
