<?php
/**
 * Authentication Module
 * 
 * Handles registration, login, logout, sessions, remember_me,
 * CSRF tokens, rate limiting, password reset.
 */

require_once __DIR__ . '/db.php';

// Start session if not already started
function ensureSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    // The session cookie was being set with no flags at all, so it was readable
    // by any script on the page and was sent over plain HTTP. Secure is tied to
    // the current request rather than hard-coded, so local development over
    // http://127.0.0.1 keeps working.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ── Registration ─────────────────────────────────────────────

/**
 * Register a new user. Returns user id or throws on duplicate email.
 */
function registerUser(string $email, string $password): int
{
    $db = getDB();
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $verifyToken = bin2hex(random_bytes(32));

    $stmt = $db->prepare("
        INSERT INTO users (email, password_hash, verify_token)
        VALUES (:email, :hash, :token)
    ");
    $stmt->execute([
        ':email' => strtolower(trim($email)),
        ':hash'  => $hash,
        ':token' => $verifyToken,
    ]);

    return (int) $db->lastInsertId();
}

/**
 * Verify email by token.
 */
function verifyEmail(string $token): bool
{
    $db = getDB();
    $stmt = $db->prepare("
        UPDATE users SET is_verified = 1, verify_token = NULL
        WHERE verify_token = :token
    ");
    $stmt->execute([':token' => $token]);
    return $stmt->rowCount() > 0;
}

// ── Login / Logout ───────────────────────────────────────────

/**
 * Normalise a mobile number for storage and comparison.
 */
function normalizePhoneNumber(string $phone): string
{
    $phone = trim($phone);
    if ($phone === '') {
        return '';
    }

    $hasLeadingPlus = str_starts_with($phone, '+');
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    if (strlen($digits) < 7 || strlen($digits) > 15) {
        return '';
    }

    return ($hasLeadingPlus ? '+' : '') . $digits;
}

function latinDigits(string $text): string
{
    $map = [];
    foreach ([0x0660, 0x06F0, 0x09E6, 0xFF10] as $zero) {
        for ($digit = 0; $digit < 10; $digit++) {
            $map[mb_chr($zero + $digit, 'UTF-8')] = (string) $digit;
        }
    }
    return strtr($text, $map);
}

function bdMobileDigits(string $input): ?string
{
    $input = latinDigits(preg_replace(['/\p{Cf}+/u', '/^\s*tel:/i'], '', $input) ?? '');
    if (preg_match('/^[\d\s+().\-\x{00A0}\x{2000}-\x{200A}\x{202F}\x{3000}\x{FF0B}]+$/u', $input) !== 1) {
        return null;
    }
    $digits = preg_replace('/\D+/', '', $input) ?? '';
    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) === 14 && str_starts_with($digits, '8800')) {
        $digits = substr($digits, 4);
    } elseif (strlen($digits) === 13 && str_starts_with($digits, '880')) {
        $digits = substr($digits, 3);
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }
    return preg_match('/^1[3-9]\d{8}$/', $digits) === 1 ? '880' . $digits : null;
}

/** @return list<string> */
function phoneSpellings(string $phone): array
{
    $digits = preg_replace('/\D+/', '', latinDigits($phone)) ?? '';
    $bd = bdMobileDigits($phone);
    if ($bd === null) {
        return $digits === '' ? [] : [$digits];
    }
    return array_values(array_unique([$bd, '0' . substr($bd, 3), $digits]));
}

/**
 * Attempt login by mobile number. Email remains an internal fallback for
 * accounts created before mobile sign-in was introduced.
 */
function loginUser(string $identifier, string $password, bool $remember = false): ?array
{
    $identifier = trim($identifier);
    $email = strtolower($identifier);
    $numbers = str_contains($identifier, '@') ? [] : phoneSpellings($identifier);
    $rateLimitKey = $numbers[0] ?? $email;

    // Check rate limit
    if (isLoginLocked($rateLimitKey)) {
        return null;
    }

    $db = getDB();
    $marks = implode(', ', array_fill(0, count($numbers), '?'));
    $stmt = $db->prepare("SELECT * FROM users WHERE REPLACE(phone, '+', '') IN ($marks) OR email = ?");
    $stmt->execute([...$numbers, $email]);
    $user = null;
    foreach ($stmt->fetchAll() as $row) {
        if (password_verify($password, $row['password_hash'])) {
            $user = $row;
            break;
        }
    }

    if ($user === null) {
        recordLoginAttempt($rateLimitKey);
        return null;
    }

    // Clear old login attempts on success
    clearLoginAttempts($rateLimitKey);

    signInUser($user, $remember);

    return $user;
}

function signInUser(array $user, bool $remember): void
{
    ensureSession();
    session_regenerate_id(true);
    if (function_exists('forgetUserDevice')) {
        forgetUserDevice((int) $user['id']);
    }
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];

    // Remember me — persistent cookie token
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $stmt = getDB()->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
        $stmt->execute([':token' => $token, ':id' => $user['id']]);
        setcookie('remember_token', $token, [
            'expires'  => time() + SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
            'httponly'  => true,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Logout current user.
 */
function logoutUser(): void
{
    ensureSession();

    if (isset($_SESSION['user_id'])) {
        // Clear remember token in DB
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);

        // Signing out should give the slot back, not leave it held.
        if (function_exists('forgetUserDevice')) {
            forgetUserDevice((int) $_SESSION['user_id']);
        }
    }

    $_SESSION = [];
    session_destroy();

    // Delete remember cookie
    setcookie('remember_token', '', ['expires' => 1, 'path' => '/']);
}

// ── Current User ─────────────────────────────────────────────

/**
 * Get current authenticated user or null.
 * Checks session first, then remember_me cookie.
 */
function getCurrentUser(): ?array
{
    ensureSession();

    // Already in session
    if (!empty($_SESSION['user_id'])) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;

        return $user && acceptUserDevice($user) ? $user : null;
    }

    // Try remember_me cookie
    if (!empty($_COOKIE['remember_token'])) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE remember_token = :token");
        $stmt->execute([':token' => $_COOKIE['remember_token']]);
        $user = $stmt->fetch();

        if ($user && acceptUserDevice($user)) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            return $user;
        }
    }

    return null;
}

/**
 * Is this browser still one of the account's allowed devices?
 *
 * A browser evicted by a newer sign-in is signed out here: the session and the
 * remember cookie are cleared so it lands on the login page rather than
 * half-authenticated. Guarded by function_exists because the auth helpers are
 * also loaded by API entry points that do not pull the device module in.
 *
 * @param array<string, mixed> $user
 */
function acceptUserDevice(array $user): bool
{
    if (!function_exists('registerUserDevice') || registerUserDevice($user)) {
        return true;
    }

    $_SESSION = [];
    if (!headers_sent()) {
        setcookie('remember_token', '', ['expires' => 1, 'path' => '/']);
    }
    unset($_COOKIE['remember_token']);

    return false;
}

/**
 * Require authentication — redirect to login if not logged in.
 */
function requireAuth(): array
{
    $user = getCurrentUser();
    if (!$user) {
        header('Location: /login');
        exit;
    }
    return $user;
}

/**
 * Check if user has active subscription.
 */
function hasActiveSubscription(?array $user): bool
{
    if (!$user) return false;
    if (empty($user['subscription_until'])) return false;
    $grace = ($user['subscription_status'] ?? null) === 'active' ? BL_GRACE_SECONDS : 0;
    return $user['subscription_until'] >= date('Y-m-d H:i:s', time() - $grace);
}

// ── Password Reset ───────────────────────────────────────────

/**
 * Generate password reset token. Returns token or null if email not found.
 */
function createResetToken(string $email): ?string
{
    $db = getDB();
    $email = strtolower(trim($email));
    $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);

    if (!$stmt->fetch()) {
        return null;
    }

    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

    $stmt = $db->prepare("
        UPDATE users SET reset_token = :token, reset_token_expires = :expires
        WHERE email = :email
    ");
    $stmt->execute([':token' => $token, ':expires' => $expires, ':email' => $email]);

    return $token;
}

/**
 * Reset password using token.
 */
function resetPassword(string $token, string $newPassword): bool
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id FROM users
        WHERE reset_token = :token AND reset_token_expires >= datetime('now')
    ");
    $stmt->execute([':token' => $token]);
    $user = $stmt->fetch();

    if (!$user) return false;

    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmt = $db->prepare("
        UPDATE users SET password_hash = :hash, reset_token = NULL, reset_token_expires = NULL
        WHERE id = :id
    ");
    $stmt->execute([':hash' => $hash, ':id' => $user['id']]);

    return true;
}

// ── CSRF Protection ──────────────────────────────────────────

/**
 * Generate CSRF token and store in session.
 */
function csrfToken(): string
{
    ensureSession();
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_time']) 
        || (time() - $_SESSION['csrf_time']) > CSRF_TOKEN_LIFETIME) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden CSRF input for forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Validate CSRF token from POST request.
 */
function validateCsrf(): bool
{
    ensureSession();
    $token = $_POST['csrf_token'] ?? '';
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ── Rate Limiting ────────────────────────────────────────────

function recordLoginAttempt(string $email): void
{
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO login_attempts (email) VALUES (:email)");
    $stmt->execute([':email' => $email]);
}

function isLoginLocked(string $email): bool
{
    $db = getDB();
    $since = date('Y-m-d H:i:s', time() - LOGIN_LOCKOUT_SECONDS);
    $stmt = $db->prepare("
        SELECT COUNT(*) as cnt FROM login_attempts
        WHERE email = :email AND attempted_at >= :since
    ");
    $stmt->execute([':email' => $email, ':since' => $since]);
    $row = $stmt->fetch();
    return ($row['cnt'] ?? 0) >= LOGIN_MAX_ATTEMPTS;
}

function clearLoginAttempts(string $email): void
{
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM login_attempts WHERE email = :email");
    $stmt->execute([':email' => $email]);
}
