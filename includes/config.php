<?php
/**
 * Portal Configuration
 * 
 * Reads credentials from .env file in project root.
 * Copy .env.example to .env and fill in real values.
 */

// Load .env file
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// Helper: read from .env with fallback
function env(string $key, string $default = ''): string
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// -- Site Settings --
define('SITE_TITLE', env('SITE_TITLE', 'Hikaya Worlds'));
define('SITE_URL', env('SITE_URL', 'http://localhost:8080'));
define('SITE_TIMEZONE', env('SITE_TIMEZONE', 'UTC'));

// -- Paths --
define('BASE_PATH', dirname(__DIR__));
define('DATA_PATH', BASE_PATH . '/data');
define('TEMPLATES_PATH', BASE_PATH . '/templates');
define('EMAILS_PATH', BASE_PATH . '/emails');
define('MIGRATIONS_PATH', BASE_PATH . '/migrations');

// -- Local cartoon library (used by the development story portal) --
$cartoonLibraryPath = env('CARTOON_LIBRARY_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'Delivery');
if (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $cartoonLibraryPath)) {
    $cartoonLibraryPath = BASE_PATH . DIRECTORY_SEPARATOR . $cartoonLibraryPath;
}
define('CARTOON_LIBRARY_PATH', rtrim($cartoonLibraryPath, '/\\'));

// -- SQLite --
define('DB_PATH', DATA_PATH . '/portal.db');

// -- R2 / S3 --
define('R2_ACCOUNT_ID', env('R2_ACCOUNT_ID'));
define('R2_ACCESS_KEY', env('R2_ACCESS_KEY'));
define('R2_SECRET_KEY', env('R2_SECRET_KEY'));
define('R2_BUCKET', env('R2_BUCKET'));
define('R2_ENDPOINT', 'https://' . R2_ACCOUNT_ID . '.r2.cloudflarestorage.com');
define('R2_REGION', 'auto');

// -- SMTP (PHPMailer) --
define('SMTP_HOST', env('SMTP_HOST', 'smtp.example.com'));
define('SMTP_PORT', (int) env('SMTP_PORT', '587'));
define('SMTP_USER', env('SMTP_USER'));
define('SMTP_PASS', env('SMTP_PASS'));
define('SMTP_FROM_EMAIL', env('SMTP_FROM_EMAIL'));
define('SMTP_FROM_NAME', SITE_TITLE);

// -- API Auth --
define('API_ADMIN_TOKEN', env('API_ADMIN_TOKEN'));
define('UPDATE_THUMBNAILS_TOKEN', env('UPDATE_THUMBNAILS_TOKEN'));

// -- Public demo --
// The whole library is browsable, but only the free preview plays without an
// account: by default the first episode of each series. That keeps the
// catalogue showable to partners while access is handed out one account at a
// time. Override with a comma-separated slug list to pick different episodes,
// or set it to 'none' to require a login for every episode.
define('DEMO_EPISODE_SLUGS', env('DEMO_EPISODE_SLUGS', ''));

// -- Registration --
// Closed while access is granted by hand: the sign-up form is replaced by a
// notice and POSTs to /register are refused. Set REGISTRATION_OPEN=1 in .env to
// reopen self-service sign-up.
define('REGISTRATION_OPEN', in_array(strtolower(env('REGISTRATION_OPEN', '0')), ['1', 'true', 'yes', 'on'], true));

// -- Paid access --
// Off by default, and deliberately so: the gate on story episodes is currently
// "has an account", not "has paid", and flipping this without first giving every
// real account a subscription_until would lock those people out on the next
// request. Grant the subscriptions, then set ENFORCE_SUBSCRIPTION=1 in .env.
define('ENFORCE_SUBSCRIPTION', in_array(strtolower(env('ENFORCE_SUBSCRIPTION', '0')), ['1', 'true', 'yes', 'on'], true));

// -- Media access limits --
// The cap counts distinct episodes per hour, not requests: one viewing makes
// many requests as the player seeks and switches variant, while a catalogue
// scraper is defined by how many *different* episodes it asks for. A household
// marathon of a dozen episodes stays well under; a hundred in an hour does not.
// Set MEDIA_HOURLY_ASSET_LIMIT=0 to switch the cap off and keep only the log.
define('MEDIA_RATE_WINDOW', 3600);
define('MEDIA_HOURLY_ASSET_LIMIT', (int) env('MEDIA_HOURLY_ASSET_LIMIT', '30'));
define('MEDIA_LOG_RETENTION_DAYS', (int) env('MEDIA_LOG_RETENTION_DAYS', '30'));

// -- Concurrent devices --
// How many browsers one account may stay signed in on. A new sign-in past the
// cap evicts the least recently used browser rather than refusing the person
// signing in. Three, not one or two, because a household is a phone, a tablet
// and a television before anything is being shared. Set 0 to switch it off.
define('MAX_ACTIVE_DEVICES', (int) env('MAX_ACTIVE_DEVICES', '3'));

// -- Session --
define('SESSION_LIFETIME', 86400 * 30); // 30 days for remember_me
define('CSRF_TOKEN_LIFETIME', 3600);    // 1 hour

// -- Rate Limiting --
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 900); // 15 minutes

$authMethods = array_intersect(array_map('trim', explode(',', strtolower(env('AUTH_METHODS', 'phone')))), ['phone', 'password']) ?: ['phone'];
define('BL_LOGIN', in_array('phone', $authMethods, true));
define('PASSWORD_LOGIN', in_array('password', $authMethods, true));

define('SP_BASE_URL', rtrim(env('SP_BASE_URL', ''), '/'));
define('SP_API_URL', rtrim(env('SP_API_URL', ''), '/'));
define('BL_GRACE_SECONDS', 12 * 3600);
define('BL_SP_CODENAME', 'Univeomebd_bl');
define('BL_SP_SERVICE', env('BL_SP_SERVICE', ''));
define('BL_DEFAULT_PID', (int) env('BL_DEFAULT_PID', '0'));
define('BL_DEFAULT_OFFER_ID', (int) env('BL_DEFAULT_OFFER_ID', '0'));
define('BL_OTP_SECONDS', (int) env('BL_OTP_SECONDS', '300'));

define('BL_SUPPORT_EMAIL', 'main@helptoclients.com');
define('BL_PREFIXES', ['014', '019']);
define('BL_DEVICE_MISS_LIMIT', 3);
define('BL_PLAN_NAME', 'Univeome Daily');
define('BL_PLAN_PRICE', '3');
define('BL_PLAN_DAYS', 1);
define('BL_CARE_EMAIL', 'support@cloud7bd.com');
define('BL_CARE_PHONE', '+8801957931782');
define('BL_CARE_HOURS', '10 AM - 6 PM');

// -- Presigned URL TTL --
define('VIDEO_URL_TTL', 1800);  // 30 minutes
define('UPLOAD_URL_TTL', 3600); // 1 hour

// -- Timezone --
date_default_timezone_set(SITE_TIMEZONE);
