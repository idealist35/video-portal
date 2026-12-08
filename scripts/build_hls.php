<?php
/**
 * Build and publish HLS ladders for curated story episodes.
 *
 * For each episode: pull the master MP4 from R2, encode a three-rung ladder,
 * upload the segments back to R2 alongside the original, and record the slug in
 * includes/hls_manifest.php so the site starts serving it.
 *
 * The original MP4 is never touched. It stays the master copy and the fallback
 * for players that cannot do HLS, so a bad ladder is reverted by deleting the
 * slug from the manifest rather than by restoring video.
 *
 * Usage:
 *   php scripts/build_hls.php --world=oasis
 *   php scripts/build_hls.php --slug=camel-who-collected-laughter
 *   php scripts/build_hls.php --world=oasis --limit=3 --dry-run
 *
 * ffmpeg is located via the FFMPEG environment variable, or found on PATH.
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/includes/config.php';
require_once $root . '/includes/i18n.php';
require_once $root . '/includes/r2.php';
require_once $root . '/includes/story_worlds.php';
require_once $root . '/includes/hls.php';

/**
 * The ladder. Rungs are capped rather than fixed-bitrate: quality drives the
 * encode where the picture is easy, and the ceiling only binds on the busy
 * scenes that would otherwise starve a weak connection.
 */
const HLS_RUNGS = [
    ['height' => 360,  'width' => 640,  'crf' => 23, 'maxrate' => '800k',  'bufsize' => '1600k', 'audio' => '64k'],
    ['height' => 540,  'width' => 960,  'crf' => 22, 'maxrate' => '1600k', 'bufsize' => '3200k', 'audio' => '96k'],
    ['height' => 720,  'width' => 1280, 'crf' => 20, 'maxrate' => '5000k', 'bufsize' => '10000k', 'audio' => '128k'],
];

const SEGMENT_SECONDS = 6;
const KEYFRAME_SECONDS = 2;

$options = getopt('', ['world::', 'slug::', 'limit::', 'dry-run', 'keep-temp', 'force']);
$dryRun = isset($options['dry-run']);
$keepTemp = isset($options['keep-temp']);
$force = isset($options['force']);
$limit = isset($options['limit']) ? max(1, (int) $options['limit']) : PHP_INT_MAX;

$ffmpeg = locateFfmpeg();
if ($ffmpeg === null) {
    fwrite(STDERR, "ffmpeg not found. Set FFMPEG=/path/to/ffmpeg.exe or put it on PATH.\n");
    exit(1);
}

$episodes = selectEpisodes($options);
if (empty($episodes)) {
    fwrite(STDERR, "No episodes matched. Pass --world=<slug> or --slug=<slug>.\n");
    exit(1);
}
$episodes = array_slice($episodes, 0, $limit);

printf("ffmpeg: %s\n", $ffmpeg);
printf("episodes queued: %d%s\n\n", count($episodes), $dryRun ? '  (dry run)' : '');

$workRoot = sys_get_temp_dir() . '/hls-build-' . getmypid();
@mkdir($workRoot, 0777, true);

$converted = [];
$failed = [];
$startedAll = microtime(true);

foreach ($episodes as $index => $episode) {
    $slug = (string) $episode['slug'];
    $prefix = storyEpisodeHlsPrefix($episode);
    printf("[%d/%d] %s\n", $index + 1, count($episodes), $slug);

    if ($prefix === '') {
        printf("      skipped: cannot derive an HLS prefix from %s\n\n", (string) ($episode['r2_key'] ?? ''));
        $failed[] = $slug;
        continue;
    }

    // Already published: skip so an interrupted batch can simply be rerun.
    if (!$force && storyEpisodeHasHls($episode)) {
        printf("      already published, skipping (use --force to rebuild)\n\n");
        continue;
    }
    if ($dryRun) {
        printf("      would write %s\n\n", $prefix);
        $converted[] = $slug;
        continue;
    }

    $work = $workRoot . '/' . $slug;
    @mkdir($work . '/out', 0777, true);
    $source = $work . '/source.mp4';
    $started = microtime(true);

    try {
        $bytes = downloadR2Object((string) $episode['r2_key'], $source);
        printf("      downloaded %.1f MB\n", $bytes / 1e6);

        encodeLadder($ffmpeg, $source, $work . '/out');
        $ladderBytes = directorySize($work . '/out');
        printf("      encoded    %.1f MB in %s\n", $ladderBytes / 1e6, formatDuration(microtime(true) - $started));

        $uploaded = uploadDirectory($work . '/out', $prefix);
        printf("      uploaded   %d objects to %s\n", $uploaded, $prefix);

        verifyLadder($prefix);
        printf("      verified   master playlist reachable\n");

        $converted[] = $slug;
    } catch (\Throwable $e) {
        printf("      FAILED: %s\n", $e->getMessage());
        $failed[] = $slug;
    }

    if (!$keepTemp) {
        removeDirectory($work);
    }
    printf("      %s elapsed\n\n", formatDuration(microtime(true) - $started));
}

if (!$dryRun && !empty($converted)) {
    $total = writeManifest($converted);
    printf("manifest: %d episodes now serving HLS\n", $total);
}

printf("\ndone in %s — %d converted, %d failed\n",
    formatDuration(microtime(true) - $startedAll), count($converted), count($failed));
if (!empty($failed)) {
    printf("failed: %s\n", implode(', ', $failed));
    exit(1);
}

// ── helpers ─────────────────────────────────────────────────────

function locateFfmpeg(): ?string
{
    $candidate = getenv('FFMPEG');
    if ($candidate !== false && $candidate !== '' && is_file($candidate)) {
        return $candidate;
    }

    $probe = stripos(PHP_OS_FAMILY, 'Windows') === 0 ? 'where ffmpeg' : 'command -v ffmpeg';
    $found = trim((string) @shell_exec($probe));
    if ($found !== '') {
        return strtok($found, "\r\n");
    }

    return null;
}

/**
 * @param array<string, mixed> $options
 * @return array<int, array<string, mixed>>
 */
function selectEpisodes(array $options): array
{
    if (!empty($options['slug'])) {
        $episode = findStoryEpisode((string) $options['slug']);

        return $episode === null ? [] : [$episode];
    }
    if (!empty($options['world'])) {
        return getStoryWorldEpisodes((string) $options['world']);
    }

    return [];
}

function downloadR2Object(string $key, string $destination): int
{
    $handle = fopen($destination, 'wb');
    if ($handle === false) {
        throw new RuntimeException('cannot open ' . $destination);
    }

    $ch = curl_init(getR2()->getPresignedUrl($key, 3600));
    curl_setopt_array($ch, [
        CURLOPT_FILE => $handle,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 1800,
        CURLOPT_FAILONERROR => true,
    ]);
    $ok = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    fclose($handle);

    if ($ok === false) {
        throw new RuntimeException('download failed: ' . $error);
    }

    return (int) filesize($destination);
}

/**
 * One ffmpeg pass produces every rung, so the source is decoded once and the
 * keyframes land on identical timestamps across renditions — which is what lets
 * a player switch rung mid-episode without a visible seek.
 */
function encodeLadder(string $ffmpeg, string $source, string $outDir): void
{
    $splits = [];
    $scales = [];
    foreach (HLS_RUNGS as $i => $rung) {
        $splits[] = '[v' . $i . ']';
        $scales[] = sprintf('[v%d]scale=w=%d:h=%d[out%d]', $i, $rung['width'], $rung['height'], $i);
    }
    $filter = '[0:v]split=' . count(HLS_RUNGS) . implode('', $splits) . ';' . implode(';', $scales);

    $args = ['-hide_banner', '-v', 'error', '-y', '-i', $source, '-filter_complex', $filter];

    foreach (HLS_RUNGS as $i => $rung) {
        array_push($args,
            '-map', '[out' . $i . ']',
            '-c:v:' . $i, 'libx264',
            '-preset', 'slow',
            '-crf', (string) $rung['crf'],
            '-maxrate:v:' . $i, $rung['maxrate'],
            '-bufsize:v:' . $i, $rung['bufsize'],
        );
    }
    foreach (HLS_RUNGS as $i => $rung) {
        array_push($args, '-map', 'a:0', '-b:a:' . $i, $rung['audio']);
    }

    $varMap = [];
    foreach (HLS_RUNGS as $i => $rung) {
        $varMap[] = 'v:' . $i . ',a:' . $i;
    }

    array_push($args,
        '-c:a', 'aac', '-ac', '2',
        '-pix_fmt', 'yuv420p', '-profile:v', 'high',
        '-force_key_frames', 'expr:gte(t,n_forced*' . KEYFRAME_SECONDS . ')',
        '-var_stream_map', implode(' ', $varMap),
        '-f', 'hls',
        '-hls_time', (string) SEGMENT_SECONDS,
        '-hls_playlist_type', 'vod',
        '-hls_segment_type', 'fmp4',
        '-hls_flags', 'independent_segments',
        '-master_pl_name', 'master.m3u8',
        '-hls_segment_filename', $outDir . '/stream_%v/seg_%03d.m4s',
        $outDir . '/stream_%v/index.m3u8',
    );

    runCommand($ffmpeg, $args);

    if (!is_file($outDir . '/master.m3u8')) {
        throw new RuntimeException('ffmpeg produced no master playlist');
    }
}

/**
 * Run a binary with an argument list, never through a shell.
 *
 * proc_open() is given an array deliberately: on Windows escapeshellarg()
 * replaces '%' with a space, which silently corrupts the '%v' and '%03d'
 * placeholders ffmpeg needs for per-variant output paths.
 *
 * @param array<int, string> $args
 */
function runCommand(string $binary, array $args): void
{
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open(array_merge([$binary], $args), $descriptors, $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('cannot start ' . $binary);
    }

    stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    foreach ($pipes as $pipe) {
        fclose($pipe);
    }
    $status = proc_close($process);

    if ($status !== 0) {
        throw new RuntimeException('ffmpeg exited ' . $status . ': ' . trim((string) $stderr));
    }
}

function uploadDirectory(string $directory, string $prefix): int
{
    $r2 = getR2();
    $count = 0;

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));
        if (!$r2->upload($prefix . $relative, $file->getPathname(), hlsContentType($relative))) {
            throw new RuntimeException('upload failed for ' . $relative);
        }
        $count++;
    }

    return $count;
}

/**
 * video/mp4 for fMP4 segments, not the video/iso.segment the type is sometimes
 * given. hls.js never looks at this header -- it feeds the bytes to Media
 * Source itself -- but iOS hands the URL to AVFoundation, which does look, and
 * refuses anything it does not recognise. Apple's HLS authoring specification
 * asks for video/mp4.
 */
function hlsContentType(string $path): string
{
    return match (pathinfo($path, PATHINFO_EXTENSION)) {
        'm3u8' => 'application/vnd.apple.mpegurl',
        'm4s', 'mp4' => 'video/mp4',
        default => 'application/octet-stream',
    };
}

/**
 * Confirm the ladder is actually readable before the manifest advertises it.
 */
function verifyLadder(string $prefix): void
{
    $master = fetchR2Object($prefix . 'master.m3u8');
    if ($master === null || !str_contains($master, '#EXTM3U')) {
        throw new RuntimeException('master playlist missing from R2 after upload');
    }

    foreach (HLS_RUNGS as $i => $rung) {
        $variant = fetchR2Object($prefix . 'stream_' . $i . '/index.m3u8');
        if ($variant === null || !str_contains($variant, '#EXT-X-ENDLIST')) {
            throw new RuntimeException('variant playlist stream_' . $i . ' incomplete in R2');
        }
    }
}

/**
 * @param array<int, string> $slugs
 */
function writeManifest(array $slugs): int
{
    $file = BASE_PATH . '/includes/hls_manifest.php';
    $existing = is_file($file) ? (array) require $file : [];
    $merged = array_values(array_unique(array_merge($existing, $slugs)));
    sort($merged);

    $lines = array_map(static fn(string $slug): string => "    '" . addslashes($slug) . "',", $merged);
    $body = "<?php\n"
        . "/**\n"
        . " * Episodes with an HLS ladder in R2.\n"
        . " *\n"
        . " * Generated by scripts/build_hls.php — edit that pipeline, not this list.\n"
        . " * Anything absent here falls back to progressive MP4 playback.\n"
        . " *\n"
        . " * @return array<int, string>\n"
        . " */\n\n"
        . "return [\n"
        . implode("\n", $lines) . "\n"
        . "];\n";

    file_put_contents($file, $body);

    return count($merged);
}

function directorySize(string $directory): int
{
    $total = 0;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $total += $file->getSize();
        }
    }

    return $total;
}

function removeDirectory(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }
    @rmdir($directory);
}

function formatDuration(float $seconds): string
{
    return $seconds < 60
        ? sprintf('%.1fs', $seconds)
        : sprintf('%dm %02ds', (int) ($seconds / 60), (int) $seconds % 60);
}
