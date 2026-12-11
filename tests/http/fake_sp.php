<?php
declare(strict_types=1);

const FAKE_OTP = '12345';

$state = (string) getenv('FAKE_SP_STATE');
$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = $_GET;

function record(string $state, array $call): void
{
    $calls = is_file($state) ? (json_decode((string) file_get_contents($state), true) ?: []) : [];
    $calls[] = $call;
    file_put_contents($state, json_encode($calls));
}

function answer(array $body): void
{
    header('Content-Type: application/json');
    echo json_encode($body);
}

function syncPortal(string $msisdn): void
{
    $ch = curl_init(trim((string) file_get_contents((string) getenv('FAKE_SP_PORTAL_FILE'))) . '/api/users');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . getenv('FAKE_SP_PORTAL_TOKEN')],
        CURLOPT_POSTFIELDS => json_encode([
            'email' => $msisdn . '@msisdn.com',
            'password' => bin2hex(random_bytes(12)),
            'phone' => $msisdn,
            'source' => 'bl',
            'subscription_until' => date('Y-m-d H:i:s', time() + 86400),
            'subscription_status' => 'active',
        ]),
    ]);
    curl_exec($ch);
}

if (getenv('FAKE_SP_ROLE') === 'api') {
    if ($path !== '/cloud7/unsubscribe') {
        http_response_code(404);
        return;
    }
    record($state, ['path' => $path] + $query);
    $msisdn = (string) ($query['msisdn'] ?? '');
    if ($msisdn === '' || ($query['service'] ?? '') === '') {
        answer(['result' => 'error', 'message' => 'Unknown service']);
    } elseif (str_ends_with($msisdn, '0005')) {
        http_response_code(429);
        echo 'Too Many Requests';
    } elseif (str_ends_with($msisdn, '0006')) {
        http_response_code(400);
        answer(['statusCode' => 400, 'message' => 'Subscription already deactivated']);
    } elseif (str_ends_with($msisdn, '0007')) {
        http_response_code(400);
        answer(['statusCode' => 400, 'message' => 'Subscription_doesnot_exist ']);
    } else {
        answer(['result' => 'ok', 'message' => 'Successful']);
    }
    return;
}

if (preg_match('#^/papi/[A-Za-z0-9_]+$#', $path) !== 1) {
    http_response_code(404);
    return;
}

record($state, ['path' => $path] + $query);
foreach (['pid', 'offer_id'] as $field) {
    if ((int) ($query[$field] ?? 0) < 1) {
        answer(['response' => 'error', 'message' => "$field param error"]);
        return;
    }
}
if (($query['clickid'] ?? '') === '' || ($query['msisdn'] ?? '') === '') {
    answer(['response' => 'error', 'message' => 'Clickid cannot be blank.']);
    return;
}
$msisdn = (string) $query['msisdn'];

if (($query['method'] ?? '') === 'sendOtp') {
    if (str_ends_with($msisdn, '0009')) {
        http_response_code(429);
        echo 'Too Many Requests';
    } elseif (str_ends_with($msisdn, '0002')) {
        answer(['response' => 'error', 'message' => 'Dear User, you are blacklisted from this service.']);
    } elseif (str_ends_with($msisdn, '0003')) {
        syncPortal($msisdn);
        answer(['response' => 'error', 'message' => 'Subscription Already Exists']);
    } else {
        answer(['response' => 'success', 'message' => 'otp sent', 'reqid' => substr(md5($msisdn . microtime()), 0, 16), 'pin_length' => 5]);
    }
    return;
}

if (($query['method'] ?? '') === 'verifyOtp') {
    if (str_ends_with($msisdn, '0001')) {
        answer(['response' => 'error', 'message' => 'Dear user, your transaction cannot be completed due to insufficient balance.']);
    } elseif (str_ends_with($msisdn, '0004')) {
        answer(['response' => 'error', 'message' => 'Request in progress']);
    } elseif (str_ends_with($msisdn, '0008')) {
        answer(['response' => 'error', 'message' => 'Subscription_doesnot_exist ']);
    } elseif (str_ends_with($msisdn, '0011')) {
        answer(['response' => 'pending', 'message' => 'Processing']);
    } elseif (str_ends_with($msisdn, '0012')) {
        answer(['response' => 'error', 'message' => 'Subscription Already Exists']);
    } elseif (($query['otp'] ?? '') === '88888') {
        answer(['response' => 'error', 'message' => 'Wrong OTP']);
    } elseif (($query['otp'] ?? '') !== FAKE_OTP || ($query['reqid'] ?? '') === '') {
        answer(['response' => 'error', 'message' => 'Invalid OTP']);
    } else {
        answer(['response' => 'success', 'message' => 'otp verified']);
    }
    return;
}

answer(['response' => 'error', 'message' => 'invalid method requested']);
