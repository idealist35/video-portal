<?php
/**
 * Adaptive-bitrate playback.
 *
 * Episodes are stored twice in R2: the original progressive MP4, and an HLS
 * ladder built by scripts/build_hls.php. The MP4 stays as the fallback for
 * anything that cannot do HLS, so nothing regresses if a ladder is missing.
 *
 * Only playlists pass through PHP. They are small, and routing them here keeps
 * the same access check the MP4 endpoint applies. Segment URIs inside a variant
 * playlist are rewritten to presigned R2 URLs, so the media itself streams
 * straight from R2 without a PHP hop per segment.
 */

/** Presigned segment URLs must outlive a paused tab, not just a playthrough. */
// Signed once, when the playlist is served, so this has to outlast a whole
// viewing session including pauses. The longest episode is 7:10, so 30 minutes
// leaves generous room while cutting the old six-hour window by 12x.
const HLS_SEGMENT_TTL = 1800; // 30 minutes

/**
 * Slugs with a ladder in R2, written by scripts/build_hls.php.
 *
 * @return array<string, true>
 */
function hlsRegistry(): array
{
    static $registry = null;
    if ($registry !== null) {
        return $registry;
    }

    $file = BASE_PATH . '/includes/hls_manifest.php';
    $raw = is_file($file) ? (array) require $file : [];

    // The manifest used to be a flat list of slugs, back when only the English
    // master had a ladder. Tolerate that shape so a part-finished deploy reads
    // as English rather than as nothing.
    if ($raw !== [] && array_is_list($raw)) {
        $raw = ['en' => $raw];
    }

    $registry = [];
    foreach ($raw as $locale => $slugs) {
        $registry[(string) $locale] = array_fill_keys((array) $slugs, true);
    }

    return $registry;
}

/**
 * @param array<string, mixed> $episode
 */
function storyEpisodeHasHls(array $episode, ?string $locale = null): bool
{
    $locale = $locale ?? hlsPlaybackLocale();

    return isset(hlsRegistry()[$locale][(string) ($episode['slug'] ?? '')]);
}

/**
 * The soundtrack locale this request will be served.
 *
 * Its own helper because both the ladder lookup and the prefix have to agree on
 * it, and the build script runs without the media-locale module loaded.
 */
function hlsPlaybackLocale(): string
{
    return function_exists('requestedStoryMediaLocale') ? requestedStoryMediaLocale() : 'en';
}

/**
 * R2 prefix holding an episode's ladder.
 *
 * Derived from the MP4 key rather than rebuilt from scratch, because the five
 * series do not share one key scheme and deriving keeps the two in step.
 *
 * @param array<string, mixed> $episode
 */
function storyEpisodeHlsPrefix(array $episode, ?string $locale = null): string
{
    $locale = $locale ?? hlsPlaybackLocale();
    $key = function_exists('storyEpisodeR2KeyForLocale')
        ? storyEpisodeR2KeyForLocale($episode, $locale)
        : (string) ($episode['r2_key'] ?? '');
    if ($key === '' || !str_starts_with($key, 'stories/') || !str_ends_with($key, '.mp4')) {
        return '';
    }

    return 'hls/' . substr($key, strlen('stories/'), -4) . '/';
}

/**
 * The master playlist URL the player should load, or '' when there is no ladder.
 *
 * @param array<string, mixed> $episode
 */
function storyEpisodeHlsUrl(array $episode): string
{
    if (!storyEpisodeHasHls($episode)) {
        return '';
    }

    return '/media/hls/' . (string) $episode['slug'] . '/master.m3u8';
}

/**
 * Read an object from R2 into memory over a presigned URL.
 *
 * Used only for playlists, which are a few kilobytes.
 */
function fetchR2Object(string $key): ?string
{
    $ch = curl_init(getR2()->getPresignedUrl($key, 300));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($body === false || $status !== 200) ? null : (string) $body;
}

/**
 * Rewrite the URIs in a playlist so the player can reach them.
 *
 * Variant playlists inside a master keep pointing at this origin, so each one
 * is access-checked when requested. Media inside a variant is swapped for
 * presigned R2 URLs so segments bypass PHP entirely.
 *
 * @param array<string, mixed> $episode
 */
function rewriteHlsPlaylist(string $playlist, array $episode, string $requestPath): string
{
    $prefix = storyEpisodeHlsPrefix($episode);
    $slug = (string) $episode['slug'];

    // The directory the playlist sits in, since the URIs inside it are relative
    // to that. Done with string operations rather than dirname(), which returns
    // a backslash on Windows and would corrupt the URL.
    $slash = strrpos($requestPath, '/');
    $directory = $slash === false ? '' : substr($requestPath, 0, $slash + 1);

    $out = [];
    foreach (preg_split('/\R/', $playlist) as $line) {
        $trimmed = trim($line);

        // EXT-X-MAP carries the init segment inside a quoted attribute.
        if (str_starts_with($trimmed, '#EXT-X-MAP:')) {
            $out[] = preg_replace_callback(
                '/URI="([^"]+)"/',
                static fn(array $m): string => 'URI="' . getR2()->getPresignedUrl(
                    $prefix . $directory . $m[1],
                    HLS_SEGMENT_TTL
                ) . '"',
                $line
            );
            continue;
        }

        if ($trimmed === '' || $trimmed[0] === '#') {
            $out[] = $line;
            continue;
        }

        // A bare line is a URI: either a nested playlist or a media segment.
        if (str_ends_with($trimmed, '.m3u8')) {
            $out[] = '/media/hls/' . rawurlencode($slug) . '/' . $directory . $trimmed;
            continue;
        }

        $out[] = getR2()->getPresignedUrl($prefix . $directory . $trimmed, HLS_SEGMENT_TTL);
    }

    return implode("\n", $out);
}
