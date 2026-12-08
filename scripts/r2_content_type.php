<?php
/**
 * Correct the Content-Type of objects already in R2, in place.
 *
 * Needed because segments were first uploaded as video/iso.segment. hls.js
 * ignores that header, so browsers using it played fine, but iOS hands the URL
 * to AVFoundation, which reads the header and refuses anything it does not
 * recognise. Apple's HLS authoring specification asks for video/mp4.
 *
 * Uses a server-side copy onto itself with REPLACE metadata, so nothing is
 * re-encoded, re-downloaded or re-uploaded -- only the stored header changes.
 *
 * Usage:
 *   php scripts/r2_content_type.php --prefix=hls/ --dry-run
 *   php scripts/r2_content_type.php --prefix=hls/ --confirm
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/includes/config.php';
require_once $root . '/includes/i18n.php';
require_once $root . '/includes/r2.php';

$options = getopt('', ['prefix::', 'confirm', 'dry-run', 'skip-probe']);
$prefix = (string) ($options['prefix'] ?? 'hls/');
$dryRun = isset($options['dry-run']) || !isset($options['confirm']);
// Checking the current type costs a request per object, which doubles the run
// over a few thousand segments. When a whole batch is known to have been
// written with the wrong type, skip the check and just set it.
$skipProbe = isset($options['skip-probe']);

$accessKey = R2_ACCESS_KEY;
$secretKey = R2_SECRET_KEY;
$bucket = R2_BUCKET;
$region = R2_REGION;
$endpoint = R2_ENDPOINT;

/** Extension to the type iOS expects. */
function wantedType(string $key): ?string
{
    return match (pathinfo($key, PATHINFO_EXTENSION)) {
        'm3u8' => 'application/vnd.apple.mpegurl',
        'm4s', 'mp4' => 'video/mp4',
        default => null,
    };
}

$keys = getR2()->listObjects($prefix, 5000);
printf("objects under '%s': %d%s\n\n", $prefix, count($keys), $dryRun ? '   (dry run)' : '');

$fixed = 0;
$skipped = 0;
$failed = [];

foreach ($keys as $key) {
    $key = (string) $key;
    $want = wantedType($key);
    if ($want === null) {
        $skipped++;
        continue;
    }

    $current = $skipProbe ? null : headContentType($key);
    if ($current === $want) {
        $skipped++;
        continue;
    }

    if ($dryRun) {
        printf("  would set %-70s %s -> %s\n", shortKey($key), $current ?? '?', $want);
        $fixed++;
        continue;
    }

    [$status, $body] = copyWithType($key, $want);
    if ($status >= 200 && $status < 300) {
        $fixed++;
        if ($fixed % 25 === 0) {
            printf("  %d fixed...\n", $fixed);
        }
    } else {
        $failed[] = $key . ' (HTTP ' . $status . ' ' . substr($body, 0, 120) . ')';
    }
}

printf("\n%s: %d objects, %d already correct, %d failed\n",
    $dryRun ? 'would fix' : 'fixed', $fixed, $skipped, count($failed));
foreach (array_slice($failed, 0, 10) as $f) {
    printf("  FAILED %s\n", $f);
}
if ($dryRun) {
    printf("\nRe-run with --confirm to apply.\n");
}
exit(empty($failed) ? 0 : 1);

function shortKey(string $key): string
{
    return strlen($key) <= 70 ? $key : '...' . substr($key, -67);
}

/**
 * A one-byte ranged GET, not a HEAD: the URL is presigned for GET, and sending
 * HEAD against it fails the signature check, so the header read back would
 * describe R2's error page rather than the object.
 */
function headContentType(string $key): ?string
{
    $ch = curl_init(getR2()->getPresignedUrl($key, 300));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Range: bytes=0-0'],
        CURLOPT_TIMEOUT => 20,
    ]);
    curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($status < 200 || $status >= 300) {
        return null;
    }

    return $type === null ? null : trim(explode(';', (string) $type)[0]);
}

/**
 * @return array{0:int,1:string}
 */
function copyWithType(string $key, string $contentType): array
{
    global $accessKey, $secretKey, $bucket, $region, $endpoint;

    $path = '/' . $bucket . '/' . $key;
    $now = gmdate('Ymd\THis\Z');
    $date = gmdate('Ymd');
    $payloadHash = hash('sha256', '');

    $headers = [
        'content-type' => $contentType,
        'host' => (string) parse_url($endpoint, PHP_URL_HOST),
        'x-amz-content-sha256' => $payloadHash,
        'x-amz-copy-source' => '/' . $bucket . '/' . $key,
        'x-amz-date' => $now,
        'x-amz-metadata-directive' => 'REPLACE',
    ];
    ksort($headers);

    $signedHeaders = implode(';', array_keys($headers));
    $canonicalHeaders = '';
    foreach ($headers as $name => $value) {
        $canonicalHeaders .= $name . ':' . trim($value) . "\n";
    }

    $canonicalRequest = implode("\n", [
        'PUT',
        implode('/', array_map('rawurlencode', explode('/', $path))),
        '',
        $canonicalHeaders,
        $signedHeaders,
        $payloadHash,
    ]);

    $scope = $date . '/' . $region . '/s3/aws4_request';
    $stringToSign = implode("\n", ['AWS4-HMAC-SHA256', $now, $scope, hash('sha256', $canonicalRequest)]);

    $kDate = hash_hmac('sha256', $date, 'AWS4' . $secretKey, true);
    $kRegion = hash_hmac('sha256', $region, $kDate, true);
    $kService = hash_hmac('sha256', 's3', $kRegion, true);
    $signature = hash_hmac('sha256', $stringToSign, hash_hmac('sha256', 'aws4_request', $kService, true));

    $curlHeaders = [];
    foreach ($headers as $name => $value) {
        $curlHeaders[] = $name . ': ' . $value;
    }
    $curlHeaders[] = 'Authorization: AWS4-HMAC-SHA256 '
        . 'Credential=' . $accessKey . '/' . $scope . ', '
        . 'SignedHeaders=' . $signedHeaders . ', '
        . 'Signature=' . $signature;

    $ch = curl_init($endpoint . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $curlHeaders,
        CURLOPT_TIMEOUT => 60,
    ]);
    $response = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$status, trim($response)];
}
