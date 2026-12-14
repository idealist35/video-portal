<?php
declare(strict_types=1);

function blSpConfigured(): bool
{
    return SP_BASE_URL !== '' && BL_SP_SERVICE !== '' && BL_DEFAULT_PID > 0 && BL_DEFAULT_OFFER_ID > 0;
}

function blCaptureClick(): void
{
    $click = [
        'clickid' => is_string($_GET['clickid'] ?? null) ? trim($_GET['clickid']) : '',
        'pid' => (int) ($_GET['pid'] ?? 0),
        'offer_id' => (int) ($_GET['offer_id'] ?? 0),
    ];
    if ($click['clickid'] !== '' && strlen($click['clickid']) <= 128 && $click['pid'] > 0 && $click['offer_id'] > 0) {
        ensureSession();
        $_SESSION['bl_click'] = $click;
    }
}

/** @return array{clickid: string, pid: int, offer_id: int} */
function blClick(): array
{
    ensureSession();
    return $_SESSION['bl_click'] ??= ['clickid' => 'organic-' . bin2hex(random_bytes(8)), 'pid' => BL_DEFAULT_PID, 'offer_id' => BL_DEFAULT_OFFER_ID];
}

/**
 * @param array<string, string|int> $query
 * @return array<string, mixed>
 */
function blSpGet(string $path, array $query, string $base = SP_BASE_URL): array
{
    $ch = curl_init($base . $path . '?' . http_build_query($query));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 60,
    ]);
    $data = json_decode((string) curl_exec($ch), true);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($status !== 200) {
        error_log('bl-sp: ' . $path . ' answered http ' . $status . ' ' . curl_error($ch));
    }
    return ['_http' => $status] + (is_array($data) ? $data : []);
}

/**
 * @param array<string, string|int> $extra
 * @param array{clickid: string, pid: int, offer_id: int}|null $click
 * @return array<string, mixed>
 */
function blPinapi(string $method, string $msisdn, array $extra = [], ?array $click = null): array
{
    $click ??= blClick();
    return blSpGet('/papi/' . BL_SP_CODENAME, $extra + [
        'method' => $method,
        'msisdn' => $msisdn,
        'operator' => 'banglalink',
        'clickid' => $click['clickid'],
        'pid' => $click['pid'],
        'offer_id' => $click['offer_id'],
        'userIP' => mediaAccessClientIp(),
        'userUA' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
    ]);
}

/** @param list<string> $allowed */
function blRefusal(array $answer, array $allowed): string
{
    $message = strtolower((string) ($answer['message'] ?? ''));
    $refusal = match (true) {
        ($answer['response'] ?? '') === 'pending', str_contains($message, 'in progress') => 'in_progress',
        str_contains($message, 'invalid otp'), str_contains($message, 'wrong otp') => 'invalid_otp',
        str_contains($message, 'insufficient balance'), str_contains($message, 'grace') => 'low_balance',
        str_contains($message, 'blacklist') => 'blacklisted',
        str_contains($message, 'already exists') => 'already_subscribed',
        default => 'sp_error',
    };
    return in_array($refusal, $allowed, true) ? $refusal : 'sp_error';
}

/** @return array<string, mixed> */
function blActivateSubscriber(string $msisdn): array
{
    try {
        $id = blSaveSubscription($msisdn);
    } catch (\PDOException $e) {
        if (!str_contains($e->getMessage(), 'UNIQUE')) {
            throw $e;
        }
        $id = blSaveSubscription($msisdn);
    }
    $stmt = getDB()->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

function blSaveSubscription(string $msisdn): int
{
    $db = getDB();
    $until = date('Y-m-d H:i:s', time() + BL_PLAN_DAYS * 86400);
    $now = date('Y-m-d H:i:s');
    [$intl, $plus, $local] = blPhoneSpellings($msisdn);
    $stmt = $db->prepare("SELECT * FROM users WHERE phone IN (:intl, :plus, :local) AND phone <> ''
        ORDER BY source = :source DESC, phone = :intl DESC LIMIT 1");
    $stmt->execute([':intl' => $intl, ':plus' => $plus, ':local' => $local, ':source' => BL_SOURCE]);
    $existing = $stmt->fetch() ?: null;
    if ($existing !== null) {
        $started = blHasLiveSubscription($existing) ? ($existing['subscription_started_at'] ?? $now) : $now;
        $db->prepare("
            UPDATE users SET subscription_until = MAX(COALESCE(subscription_until, ''), :until),
                subscription_status = 'active', subscription_plan = :plan, subscription_started_at = :started
            WHERE id = :id
        ")->execute([':until' => $until, ':plan' => BL_PLAN_NAME, ':started' => $started, ':id' => $existing['id']]);
        return (int) $existing['id'];
    }
    $email = $msisdn . '@msisdn.com';
    $taken = $db->prepare("SELECT 1 FROM users WHERE email = :email");
    $taken->execute([':email' => $email]);
    if ($taken->fetchColumn() !== false) {
        $email = $msisdn . '.' . bin2hex(random_bytes(3)) . '@msisdn.com';
    }
    $db->prepare("
        INSERT INTO users (email, phone, password_hash, is_verified, subscription_until, source,
                           subscription_status, subscription_plan, subscription_started_at)
        VALUES (:email, :phone, :hash, 1, :until, :source, 'active', :plan, :now)
    ")->execute([
        ':email' => $email,
        ':phone' => $msisdn,
        ':hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
        ':until' => $until,
        ':source' => BL_SOURCE,
        ':plan' => BL_PLAN_NAME,
        ':now' => $now,
    ]);
    return (int) $db->lastInsertId();
}

function blBdTime(?string $stored): string
{
    $time = $stored ? date_create($stored, new DateTimeZone(SITE_TIMEZONE)) : false;
    if ($time === false) {
        return '-';
    }
    $local = $time->setTimezone(new DateTimeZone('Asia/Dhaka'));
    return t('bl.date', [
        'day' => $local->format('j'),
        'month' => t('bl.month_' . $local->format('n')),
        'year' => $local->format('Y'),
        'time' => $local->format('h:i'),
        'ampm' => t('bl.' . $local->format('a')),
    ]);
}

/** @param array<string, mixed>|null $user */
function blLockedKey(string $key, ?array $user): string
{
    $subscribe = [
        'card.locked' => 'bl.card_locked',
        'card.locked_aria' => 'bl.card_locked_aria',
        'card.locked_note' => 'bl.card_locked_note',
        'map.locked_aria' => 'bl.map_locked_aria',
        'world.unlock_series' => 'bl.card_locked',
    ];
    return BL_LOGIN && isBlSubscriber($user) && !hasActiveSubscription($user) ? ($subscribe[$key] ?? $key) : $key;
}

function blPendingOtp(): ?array
{
    ensureSession();
    $otp = $_SESSION['bl_otp'] ?? null;
    return is_array($otp) && ($otp['msisdn'] ?? '') === ($_SESSION['bl_msisdn'] ?? null) ? $otp : null;
}

function blForgetOtp(string $msisdn): void
{
    unset($_SESSION['bl_otp']);
    getDB()->prepare("DELETE FROM bl_otp_sends WHERE msisdn = :msisdn")->execute([':msisdn' => $msisdn]);
}

function blSendOtp(string $msisdn, ?string $next): void
{
    unset($_SESSION['bl_otp_blacklisted']);
    $db = getDB();
    $db->prepare("DELETE FROM bl_otp_sends WHERE sent_at <= :old")->execute([':old' => time() - BL_OTP_SECONDS]);
    $click = blClick();
    $reserve = $db->prepare("INSERT OR IGNORE INTO bl_otp_sends (msisdn, reqid, sent_at, click) VALUES (:msisdn, '', :now, :click)");
    $reserve->execute([':msisdn' => $msisdn, ':now' => time(), ':click' => json_encode($click)]);
    if ($reserve->rowCount() === 0) {
        $stmt = $db->prepare("SELECT msisdn, reqid, sent_at, click FROM bl_otp_sends WHERE msisdn = :msisdn AND reqid <> ''");
        $stmt->execute([':msisdn' => $msisdn]);
        $sent = $stmt->fetch();
        if (!$sent) {
            blSetPopup('in_progress');
            header('Location: ' . withNext('/subscribe', $next));
            exit;
        }
        $_SESSION['bl_otp'] = ['click' => json_decode($sent['click'], true)] + $sent;
        header('Location: ' . withNext('/subscribe/otp', $next));
        exit;
    }
    $answer = blPinapi('sendOtp', $msisdn, [], $click);
    if (($answer['response'] ?? '') === 'success' && !empty($answer['reqid'])) {
        $otp = ['msisdn' => $msisdn, 'reqid' => (string) $answer['reqid'], 'sent_at' => time(), 'click' => $click];
        $db->prepare("UPDATE bl_otp_sends SET reqid = :reqid, sent_at = :sent_at WHERE msisdn = :msisdn")
            ->execute([':msisdn' => $msisdn, ':reqid' => $otp['reqid'], ':sent_at' => $otp['sent_at']]);
        $_SESSION['bl_otp'] = $otp;
        header('Location: ' . withNext('/subscribe/otp', $next));
        exit;
    }
    blForgetOtp($msisdn);
    $refusal = blRefusal($answer, ['blacklisted', 'already_subscribed', 'low_balance', 'in_progress']);
    $subscriber = $refusal === 'already_subscribed' ? blFindSubscriber($msisdn) : null;
    if (hasActiveSubscription($subscriber)) {
        blClearMisses(currentDeviceId());
        signInUser($subscriber, true);
        blSetPopup('login_success');
        header('Location: ' . ($next ?? '/'));
        exit;
    }
    blSetPopup($refusal);
    if ($refusal === 'blacklisted') {
        $_SESSION['bl_otp_blacklisted'] = $msisdn;
        header('Location: ' . withNext('/subscribe/otp', $next));
        exit;
    }
    header('Location: ' . withNext('/subscribe', $next));
    exit;
}

function blLeaveIfSubscribed(?array $user, ?string $next): void
{
    if (blHasLiveSubscription($user)) {
        header('Location: ' . withNext('/subscribed', $next));
        exit;
    }
}

/** @param array<string, mixed> $subscriber */
function blFinishPayment(string $msisdn, array $subscriber, ?string $next): void
{
    blForgetOtp($msisdn);
    blClearMisses(currentDeviceId());
    signInUser($subscriber, true);
    header('Location: ' . withNext('/subscribed', $next));
    exit;
}

function handleBlSubscribe(string $method, ?string $next): void
{
    $user = getCurrentUser();
    blLeaveIfSubscribed($user, $next);
    if (isBlSubscriber($user)) {
        $_SESSION['bl_msisdn'] ??= (string) $user['phone'];
    }
    $msisdn = (string) ($_SESSION['bl_msisdn'] ?? '');
    if ($msisdn === '') {
        header('Location: ' . withNext('/login', $next));
        exit;
    }
    if ($method === 'POST') {
        if (!validateCsrf() || !blSpConfigured()) {
            header('Location: ' . withNext('/subscribe', $next));
            exit;
        }
        blSendOtp($msisdn, $next);
    }
    render('bl-subscribe', [
        'pageTitle' => t('bl.subscribe_title'),
        'msisdn' => $msisdn,
        'next' => $next,
        'canPay' => blSpConfigured(),
    ]);
}

function handleBlOtp(string $method, ?string $next): void
{
    blLeaveIfSubscribed(getCurrentUser(), $next);
    $pending = blPendingOtp();
    if ($pending === null) {
        if ($method === 'GET' && ($_SESSION['bl_otp_blacklisted'] ?? null) === ($_SESSION['bl_msisdn'] ?? '')) {
            render('bl-otp', ['pageTitle' => t('bl.subscribe_title'), 'next' => $next, 'blacklisted' => true]);
            return;
        }
        header('Location: ' . withNext('/subscribe', $next));
        exit;
    }
    $msisdn = (string) $pending['msisdn'];
    $subscriber = blFindSubscriber($msisdn);
    if (blHasLiveSubscription($subscriber)) {
        blFinishPayment($msisdn, $subscriber, $next);
    }
    $secondsLeft = blOtpSecondsLeft($pending);
    $otpUrl = withNext('/subscribe/otp', $next);

    if ($method === 'POST') {
        if (!validateCsrf()) {
            header('Location: ' . $otpUrl);
            exit;
        }
        $otp = preg_replace('/\D+/', '', latinDigits(is_string($_POST['otp'] ?? null) ? $_POST['otp'] : '')) ?? '';
        if ($secondsLeft === 0 || $otp === '') {
            blSetPopup($secondsLeft === 0 ? 'otp_expired' : 'invalid_otp');
            header('Location: ' . $otpUrl);
            exit;
        }
        $answer = blPinapi('verifyOtp', $msisdn, ['reqid' => (string) $pending['reqid'], 'otp' => $otp], $pending['click'] ?? null);
        if (($answer['response'] ?? '') !== 'success') {
            blSetPopup(blRefusal($answer, ['invalid_otp', 'low_balance', 'blacklisted', 'in_progress']));
            header('Location: ' . $otpUrl);
            exit;
        }
        blFinishPayment($msisdn, blActivateSubscriber($msisdn), $next);
    }

    render('bl-otp', [
        'pageTitle' => t('bl.subscribe_title'),
        'next' => $next,
        'secondsLeft' => $secondsLeft,
    ]);
}

/** @param array<string, mixed> $pending */
function blOtpSecondsLeft(array $pending): int
{
    return max(0, BL_OTP_SECONDS - (time() - (int) $pending['sent_at']));
}

function handleBlSubscribed(?string $next): void
{
    $user = getCurrentUser();
    if (!blHasLiveSubscription($user)) {
        header('Location: ' . ($user === null ? '/login' : withNext('/subscribe', $next)));
        exit;
    }
    render('bl-subscribed', ['pageTitle' => t('bl.subscribe_title'), 'next' => $next ?? '/']);
}

/** @return array<string, mixed> */
function blRequireSubscriber(): array
{
    $user = getCurrentUser();
    if (!isBlSubscriber($user)) {
        header('Location: ' . ($user === null ? withNext('/login', '/account') : '/'));
        exit;
    }
    return $user;
}

function handleBlAccount(): void
{
    $user = blRequireSubscriber();
    render('bl-account', ['pageTitle' => t('bl.profile_title'), 'subscriber' => $user]);
}

function handleBlUnsubscribe(string $method): void
{
    $user = blRequireSubscriber();
    if ($method !== 'POST' && ($_GET['confirm'] ?? null) === 'logout') {
        header('Location: /account?confirm=logout');
        exit;
    }
    if ($method !== 'POST') {
        render('bl-account', ['pageTitle' => t('bl.profile_title'), 'subscriber' => $user, 'confirmUnsubscribe' => true]);
        return;
    }
    if (!validateCsrf() || ($user['subscription_status'] ?? '') === 'inactive') {
        header('Location: /account');
        exit;
    }
    $answer = SP_API_URL !== '' && BL_SP_SERVICE !== ''
        ? blSpGet('/cloud7/unsubscribe', ['msisdn' => blNormalizeMsisdn((string) $user['phone']) ?? '', 'service' => BL_SP_SERVICE], SP_API_URL)
        : [];
    $message = strtolower((string) ($answer['message'] ?? ''));
    if (($answer['result'] ?? '') === 'ok' || str_contains($message, 'already deactivated') || str_contains($message, 'doesnot_exist')) {
        getDB()->prepare("UPDATE users SET subscription_status = 'inactive' WHERE id = :id")->execute([':id' => $user['id']]);
        blSetPopup('unsubscribed');
    } else {
        blSetPopup(($answer['_http'] ?? 0) === 429 || str_contains($message, 'too many') ? 'too_many_cancellations' : 'sp_error');
    }
    header('Location: /account');
    exit;
}

function blUrlWithConfirm(?string $confirm): string
{
    $query = http_build_query(['confirm' => $confirm] + $_GET);
    $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    return $path . ($query === '' ? '' : '?' . $query);
}

function handleBlLogout(string $method): void
{
    if (getCurrentUser() === null) {
        header('Location: /login');
        exit;
    }
    if ($method === 'POST' && validateCsrf()) {
        logoutUser();
        header('Location: /login');
        exit;
    }
    header('Location: /?confirm=logout');
    exit;
}
