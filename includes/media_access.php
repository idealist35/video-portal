<?php
/**
 * Media access log and the per-account extraction cap.
 *
 * The threat this addresses is not someone recording their screen — that is
 * real time and lossy — but a script pulling the whole catalogue overnight. A
 * normal household watches a handful of episodes in an evening; a scraper asks
 * for a hundred different ones in an hour. Counting *distinct episodes* per
 * identity separates the two cleanly, where counting requests would not: a
 * single viewing produces many requests as the player seeks and switches
 * variant.
 *
 * An episode already seen inside the window is never blocked, so hitting the
 * cap can never interrupt something already playing.
 */

declare(strict_types=1);

/**
 * How this requester is counted: by account when signed in, by address when not.
 *
 * @param array<string, mixed>|null $viewer
 * @return array{0: string, 1: string|int|null}
 */
function mediaAccessIdentity(?array $viewer): array
{
    if ($viewer !== null && !empty($viewer['id'])) {
        return ['user_id', (int) $viewer['id']];
    }

    return ['ip', mediaAccessClientIp()];
}

/**
 * The caller's address, preferring what the proxy reports.
 *
 * Cloudflare sits in front of the origin, so REMOTE_ADDR is the edge rather
 * than the visitor. Only the first hop of X-Forwarded-For is taken, and only
 * when it parses as an address.
 */
function mediaAccessClientIp(): string
{
    $candidates = [];
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $candidates[] = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $candidates[] = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    }
    $candidates[] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    foreach ($candidates as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
            return $candidate;
        }
    }

    return '';
}

/**
 * Would serving this episode put the requester over the cap?
 *
 * @param array<string, mixed>|null $viewer
 */
function isMediaRateLimited(?array $viewer, string $episodeSlug): bool
{
    if (MEDIA_HOURLY_ASSET_LIMIT <= 0) {
        return false;
    }

    [$column, $identity] = mediaAccessIdentity($viewer);
    if ($identity === '' || $identity === null) {
        return false;
    }

    $since = date('Y-m-d H:i:s', time() - MEDIA_RATE_WINDOW);

    // Fails open. This cap is a heuristic against bulk extraction, and before it
    // existed the media routes needed no database at all — letting a database
    // problem take playback down with it would trade a real outage for a
    // guess.
    try {
        $db = getDB();

        // Already served inside the window: let it through whatever the count
        // is, so a cap reached mid-episode never stops what is being watched.
        $sql = $column === 'user_id'
            ? "SELECT 1 FROM media_access WHERE user_id = :id AND requested_at >= :since AND episode_slug = :slug LIMIT 1"
            : "SELECT 1 FROM media_access WHERE ip = :id AND requested_at >= :since AND episode_slug = :slug LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $identity, ':since' => $since, ':slug' => $episodeSlug]);
        if ($stmt->fetchColumn() !== false) {
            return false;
        }

        $sql = $column === 'user_id'
            ? "SELECT COUNT(DISTINCT episode_slug) FROM media_access WHERE user_id = :id AND requested_at >= :since"
            : "SELECT COUNT(DISTINCT episode_slug) FROM media_access WHERE ip = :id AND requested_at >= :since";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $identity, ':since' => $since]);
        $distinct = (int) $stmt->fetchColumn();
    } catch (\Throwable $e) {
        error_log('media-access rate check unavailable, allowing: ' . $e->getMessage());
        return false;
    }

    if ($distinct < MEDIA_HOURLY_ASSET_LIMIT) {
        return false;
    }

    // The hook an alert hangs off: this line is the anomaly, in the server log.
    error_log(sprintf(
        'media-rate-limit %s=%s distinct>=%d window=%ds blocked=%s ua=%s',
        $column,
        (string) $identity,
        MEDIA_HOURLY_ASSET_LIMIT,
        MEDIA_RATE_WINDOW,
        $episodeSlug,
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120)
    ));

    return true;
}

/**
 * Record that a playable URL was handed out.
 *
 * @param array<string, mixed>|null $viewer
 */
function logMediaAccess(?array $viewer, string $episodeSlug, string $delivery): void
{
    try {
        $stmt = getDB()->prepare("
            INSERT INTO media_access (user_id, ip, episode_slug, delivery, user_agent)
            VALUES (:user_id, :ip, :slug, :delivery, :ua)
        ");
        $stmt->execute([
            ':user_id'  => $viewer !== null && !empty($viewer['id']) ? (int) $viewer['id'] : null,
            ':ip'       => mediaAccessClientIp(),
            ':slug'     => $episodeSlug,
            ':delivery' => $delivery,
            ':ua'       => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (\Throwable $e) {
        // Logging must never cost someone their episode.
        error_log('media-access log failed: ' . $e->getMessage());
        return;
    }

    pruneMediaAccessLog();
}

/**
 * Drop rows past the retention window.
 *
 * Done inline on a small fraction of writes rather than on a schedule, because
 * the host runs no cron for this project.
 */
function pruneMediaAccessLog(): void
{
    if (MEDIA_LOG_RETENTION_DAYS <= 0 || random_int(1, 200) !== 1) {
        return;
    }

    try {
        $stmt = getDB()->prepare("DELETE FROM media_access WHERE requested_at < :cutoff");
        $stmt->execute([':cutoff' => date('Y-m-d H:i:s', time() - MEDIA_LOG_RETENTION_DAYS * 86400)]);
    } catch (\Throwable $e) {
        error_log('media-access prune failed: ' . $e->getMessage());
    }
}
