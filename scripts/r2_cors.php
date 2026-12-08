<?php
/**
 * Inspect or set the bucket CORS policy on R2.
 *
 * HLS needs this and progressive MP4 did not: a native <video> element fetches
 * media with a plain media load, but hls.js pulls every segment over XHR, and a
 * cross-origin XHR without CORS headers is blocked by the browser. Playback
 * therefore fails on every non-Safari browser until the bucket allows the
 * site's origin.
 *
 * Reading is safe. Writing replaces the whole policy, so it prints the existing
 * one and requires --confirm before changing anything.
 *
 * Usage:
 *   php scripts/r2_cors.php --show
 *   php scripts/r2_cors.php --set --origin=https://univeome.com --confirm
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/includes/config.php';

$options = getopt('', ['show', 'set', 'origin::', 'confirm']);

$accessKey = R2_ACCESS_KEY;
$secretKey = R2_SECRET_KEY;
$bucket = R2_BUCKET;
$region = R2_REGION;
$endpoint = R2_ENDPOINT;

if ($accessKey === '' || $secretKey === '' || $bucket === '') {
    fwrite(STDERR, "R2 credentials are not configured.\n");
    exit(1);
}

if (isset($options['show']) || !isset($options['set'])) {
    [$status, $body] = r2Request('GET', '/' . $bucket, 'cors=', '');
    printf("GET bucket CORS -> HTTP %d\n\n%s\n", $status, $body === '' ? '(empty)' : $body);
    if (!isset($options['set'])) {
        exit(0);
    }
}

$origins = [];
foreach ((array) ($options['origin'] ?? []) as $origin) {
    $origins[] = (string) $origin;
}
if (empty($origins)) {
    $origins = [rtrim(SITE_URL, '/')];
}

// Range and the presign query parameters are what a segment request carries;
// ETag is exposed so players can revalidate.
$rules = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<CORSConfiguration xmlns="http://s3.amazonaws.com/doc/2006-03-01/">' . "\n";
foreach ($origins as $origin) {
    $rules .= "  <CORSRule>\n"
        . '    <AllowedOrigin>' . htmlspecialchars($origin, ENT_XML1) . "</AllowedOrigin>\n"
        . "    <AllowedMethod>GET</AllowedMethod>\n"
        . "    <AllowedMethod>HEAD</AllowedMethod>\n"
        . "    <AllowedHeader>range</AllowedHeader>\n"
        . "    <AllowedHeader>if-none-match</AllowedHeader>\n"
        . "    <ExposeHeader>Content-Length</ExposeHeader>\n"
        . "    <ExposeHeader>Content-Range</ExposeHeader>\n"
        . "    <ExposeHeader>ETag</ExposeHeader>\n"
        . "    <MaxAgeSeconds>3600</MaxAgeSeconds>\n"
        . "  </CORSRule>\n";
}
$rules .= "</CORSConfiguration>\n";

printf("\nAbout to REPLACE the bucket CORS policy on '%s' with:\n\n%s\n", $bucket, $rules);

if (!isset($options['confirm'])) {
    fwrite(STDERR, "Refusing to write without --confirm.\n");
    exit(1);
}

[$status, $body] = r2Request('PUT', '/' . $bucket, 'cors=', $rules, 'application/xml');
printf("PUT bucket CORS -> HTTP %d\n%s\n", $status, $body === '' ? '(no body)' : $body);
exit($status >= 200 && $status < 300 ? 0 : 1);

// ── SigV4, standalone so the production R2 client stays untouched ──

/**
 * @return array{0:int,1:string}
 */
function r2Request(string $method, string $path, string $query, string $body, string $contentType = ''): array
{
    global $accessKey, $secretKey, $region, $endpoint;

    $now = gmdate('Ymd\THis\Z');
    $date = gmdate('Ymd');
    $payloadHash = hash('sha256', $body);

    $headers = [
        'host' => (string) parse_url($endpoint, PHP_URL_HOST),
        'x-amz-content-sha256' => $payloadHash,
        'x-amz-date' => $now,
    ];
    if ($contentType !== '') {
        $headers['content-type'] = $contentType;
    }
    ksort($headers);

    $signedHeaders = implode(';', array_keys($headers));
    $canonicalHeaders = '';
    foreach ($headers as $name => $value) {
        $canonicalHeaders .= $name . ':' . trim($value) . "\n";
    }

    $canonicalRequest = implode("\n", [
        $method,
        implode('/', array_map('rawurlencode', explode('/', $path))),
        $query,
        $canonicalHeaders,
        $signedHeaders,
        $payloadHash,
    ]);

    $scope = $date . '/' . $region . '/s3/aws4_request';
    $stringToSign = implode("\n", [
        'AWS4-HMAC-SHA256',
        $now,
        $scope,
        hash('sha256', $canonicalRequest),
    ]);

    $kDate = hash_hmac('sha256', $date, 'AWS4' . $secretKey, true);
    $kRegion = hash_hmac('sha256', $region, $kDate, true);
    $kService = hash_hmac('sha256', 's3', $kRegion, true);
    $signingKey = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $signingKey);

    $curlHeaders = [];
    foreach ($headers as $name => $value) {
        $curlHeaders[] = $name . ': ' . $value;
    }
    $curlHeaders[] = 'Authorization: AWS4-HMAC-SHA256 '
        . 'Credential=' . $accessKey . '/' . $scope . ', '
        . 'SignedHeaders=' . $signedHeaders . ', '
        . 'Signature=' . $signature;

    $ch = curl_init($endpoint . $path . '?' . $query);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $curlHeaders,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($body !== '') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $response = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$status, trim($response)];
}
