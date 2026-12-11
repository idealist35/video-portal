<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

const TOKEN = 'test-admin-token';
const FREE_EPISODE = '/story/lost-smartphone';
const PAID_EPISODE = '/story/swapped-memory-sticks';
const SUBSCRIBER = '8801938472615';
const EXPIRED = '8801438112907';
const PARTNER_PHONE = '8801938604417';
const UNKNOWN = ['01938155204', '01947306918', '01425870391', '01972648150', '01450937286', '01918463705', '01936027481', '01463819052'];

$root = dirname(__DIR__, 2);
$suite = new Suite();
$future = date('Y-m-d H:i:s', time() + 30 * 86400);
$past = date('Y-m-d H:i:s', time() - 86400);

function fieldError(Response $page): string
{
    return preg_match('/<p id="phone-error" class="bl-field-error" role="alert">\s*(.*?)\s*<\/p>/s', $page->body, $m) === 1
        ? html_entity_decode($m[1])
        : '';
}

$other = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'AUTH_METHODS' => 'password']);
try {
    $suite->section('AUTH_METHODS=password keeps the old password sign-in');
    $g = $other->client();
    $login = $g->get('/login');
    $suite->check('login form still asks for a password', $login->has('name="password"') && !$login->has('data-bl-login'));
    $g->submit('/login', '/login', ['phone' => '01938000000', 'password' => 'wrong-one']);
    $old = $g->get('/login');
    $suite->check('wrong password still shows the old top message', $old->has('flash--error') && !$old->has('id="form-error"'));
    $suite->check('old card look', $login->has('<div class="auth-card">') && !$login->has('bl-card'));
    $forgot = $g->get('/forgot-password');
    $suite->check('forgot password keeps the old look and /login', $forgot->has('<div class="auth-card">') && $forgot->has('href="/login"'));
    $suite->check('no BL stylesheet', !$login->has('/assets/css/bl.css'));
    $suite->check('no switch links', !$login->has('href="/login/password') && !$login->has('data-bl-switch'));
    $suite->check('/login/password is 404', $g->get('/login/password')->status === 404);
    $suite->check('/subscribe is 404', $g->get('/subscribe')->status === 404);
    $suite->check('languages unchanged, no Bengali', $login->has('lang=ar') && $login->has('lang=fr') && $login->has('lang=th')
        && !$login->has('lang=bn'));
    $g->get('/login?lang=bn');
    $suite->check('?lang=bn is ignored there', $g->get('/login')->has('<html lang="en"'));
} finally {
    $other->stop();
}

$phoneOnly = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN]);
try {
    $suite->section('By default only phone sign-in is on and the password pages are hidden');
    $g = $phoneOnly->client();
    $suite->check('number sign-in on /login', $g->get('/login')->has('data-bl-login'));
    $suite->check('no password link when password is off', !$g->get('/login')->has('data-bl-switch="password"'));
    foreach (['/login/password', '/register', '/forgot-password', '/reset-password?token=x'] as $hidden) {
        $suite->check("$hidden is 404", $g->get($hidden)->status === 404, (string) $g->get($hidden)->status);
    }
    $suite->check('password POST is refused too', $g->submit('/login', '/login/password', ['email' => 'a@b.c', 'password' => 'x'])->status === 404);
    $r = $g->get('/verify?token=nope');
    $suite->check('/verify does not lead to a hidden page', $r->location() === '/login', $r->location());

    $suite->section('Many new subscribers behind one address are not paused');
    for ($i = 0; $i < 40; $i++) {
        phoneLogin($phoneOnly->client(), sprintf('019385%05d', $i));
    }
    $suite->check('the next new number on a fresh device still goes to payment', phoneLogin($phoneOnly->client(), '01938599999')->location() === '/subscribe');
} finally {
    $phoneOnly->stop();
}

$unknown = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'AUTH_METHODS' => 'sms']);
try {
    $suite->section('An unknown AUTH_METHODS value falls back to phone sign-in');
    $u = $unknown->client();
    $suite->check('number sign-in on /login', $u->get('/login')->has('data-bl-login'));
    $suite->check('password pages stay hidden', $u->get('/login/password')->status === 404 && $u->get('/forgot-password')->status === 404);
} finally {
    $unknown->stop();
}

$portal = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'AUTH_METHODS' => 'phone,password']);
try {
    $admin = $portal->client();

    $suite->section('Accounts from the API');
    $suite->check('source bl refuses a Grameenphone number', blUser($admin, '01738472615', $future)->status === 400);
    $suite->check('unknown source refused', $admin->api('POST', '/api/users', TOKEN, ['email' => 'z@example.test', 'password' => 'secret123', 'source' => 'x'])->status === 400);
    $created = blUser($admin, '01938472615', $future);
    $suite->check('subscriber created from local format', $created->status === 201, $created->body);
    $row = $admin->api('GET', '/api/users/' . (int) ($created->json()['id'] ?? 0), TOKEN)->json();
    $suite->check('stored as 880 international digits with source bl', ($row['phone'] ?? '') === SUBSCRIBER && ($row['source'] ?? '') === 'bl');
    $suite->check('same number in another spelling is a duplicate', blUser($admin, '+880 1938-472615', $future)->status === 409);
    blUser($admin, EXPIRED, $past);
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'partner@example.test', 'password' => 'secret123', 'phone' => PARTNER_PHONE, 'subscription_until' => $future]);

    $suite->section('Login page');
    $g = $portal->client();
    $page = $g->get('/login');
    $suite->check('number only, no password', $page->has('data-bl-login') && $page->has('name="phone"') && !$page->has('name="password"'));
    $suite->check('number field is focused by script, not by autofocus', preg_match('/<input[^>]*id="phone"[^>]*>/', $page->body, $field) === 1
        && preg_match('/\sautofocus[\s>]/', $field[0]) !== 1 && str_contains($field[0], 'data-bl-autofocus') && $page->has('/assets/js/bl.js'));
    $suite->check('label asks for the Banglalink number, hint under the field, no subtitle',
        $page->has('<label for="phone">Enter your Banglalink number</label>')
        && $page->has('<p id="phone-hint" class="bl-field-hint">Starts with 014 or 019</p>')
        && $page->has('aria-describedby="phone-hint"') && !$page->has('class="auth-subtitle"'));
    $suite->check('BL stylesheet linked', $page->has('/assets/css/bl.css'));
    $suite->check('only English and Bengali offered', $page->has('lang=bn') && !$page->has('lang=ar')
        && !$page->has('lang=fr') && !$page->has('lang=th'));
    $lang = $portal->client();
    $lang->get('/login?lang=ar');
    $suite->check('?lang=ar is ignored on the BL host', $lang->get('/login')->has('<html lang="en"'));
    $suite->check('?lang=bn switches to Bengali', $lang->get('/login?lang=bn')->location() === '/login'
        && $lang->get('/login')->has('<html lang="bn"') && $lang->get('/login')->has('আপনার মোবাইল নম্বর দিয়ে লগ ইন করুন'));
    $suite->check('number page links to password sign-in', $page->has('<a href="/login/password" class="link-accent" data-bl-switch="password">Sign in with a password instead</a>'));
    $suite->check('the link keeps the episode to return to',
        $g->get('/login?next=' . rawurlencode(PAID_EPISODE))->has('href="/login/password?next=' . rawurlencode(PAID_EPISODE) . '"'));
    $nextUrl = '/login/password?next=' . rawurlencode(PAID_EPISODE);
    $suite->check('password sign-in still opens by its address', $g->get($nextUrl)->status === 200);
    $pwPage = $g->get($nextUrl);
    $suite->check('password page links back to number sign-in with next',
        $pwPage->has('href="/login?next=' . rawurlencode(PAID_EPISODE) . '"') && $pwPage->has('name="password"'));
    $r = $g->post('/login', ['phone' => SUBSCRIBER]);
    $suite->check('POST without csrf refused under the field', $r->location() === '/login' && fieldError($g->get('/login')) === 'Invalid form submission');

    $suite->section('Numbers that are not Banglalink are refused and not counted');
    $v = $portal->client();
    foreach (['01738472615', '12345', '+971501234567', '0193847261'] as $bad) {
        $r = phoneLogin($v, $bad);
        $suite->check("'$bad' refused", $r->location() === '/login'
            && fieldError($v->get('/login')) === 'Please enter a valid Banglalink mobile number (014 or 019).', $r->location());
    }
    $suite->check('device not blocked after four foreign numbers', $v->get('/login')->has('data-bl-login'));
    phoneLogin($v, '01738472615');
    $page = $v->get('/login');
    $suite->check('error sits under the field, not in the top banner', fieldError($page) !== '' && flashText($page) === ''
        && $page->has('aria-invalid="true"') && $page->has('aria-describedby="phone-error"'));
    $suite->check('the typed number stays in the field', $page->has('value="01738472615"'));
    $suite->check('the error takes the place of the hint', !$page->has('id="phone-hint"'));
    $suite->check('error is gone on the next visit', fieldError($v->get('/login')) === '' && !$v->get('/login')->has('aria-invalid'));

    $suite->section('Subscriber signs in by number, any spelling');
    foreach (['01938472615', '+880 1938-472615', '1938472615', '০১৯৩৮৪৭২৬১৫', '+88 01938472615', '008801938472615',
        '(019) 3847-2615', '٠١٩٣٨٤٧٢٦١٥', '０１９３８４７２６１５'] as $spelling) {
        $c = $portal->client();
        $r = phoneLogin($c, $spelling);
        $home = $c->get('/');
        $suite->check("'$spelling' signs in with Login Successful", $r->location() === '/'
            && signedIn($home) && $home->has('data-bl-popup="login_success"'), $r->location());
    }
    $pasted = ["0193\u{200C}8472615" => 'zero-width non-joiner', "019\u{202F}3847\u{202F}2615" => 'narrow no-break space',
        "019\u{2009}3847\u{2007}2615" => 'thin and figure space', "0193847\n2615" => 'line break', "\u{2066}+880 1938-472615\u{2069}" => 'bidi isolates'];
    foreach ($pasted as $spelling => $what) {
        $c = $portal->client();
        $suite->check("pasted with $what signs in", phoneLogin($c, $spelling)->location() === '/' && signedIn($c->get('/')));
    }
    $suite->check('two pasted numbers are refused', phoneLogin($portal->client(), '01938472615, 01738472615')->location() === '/login');

    $c = $portal->client();
    phoneLogin($c, SUBSCRIBER);
    $home = $c->get('/');
    $suite->check('header shows the number and Premium', $home->has('>' . SUBSCRIBER . '<') && $home->has('class="access-chip"'));
    $suite->check('Login Successful is a self-closing toast with a progress bar, no OK button',
        preg_match('/<div class="bl-toast" role="status"[^>]*data-bl-popup="login_success"[\s\S]*?bl-toast__progress[\s\S]*?<\/div>/', $home->body) === 1
        && !$home->has('<dialog class="bl-popup" open data-bl-popup="login_success"'));
    $suite->check('popup shown once', !$c->get('/')->has('data-bl-popup'));
    $suite->check('paid episode plays', $c->get(PAID_EPISODE)->status === 200);
    $n = $portal->client();
    $suite->check('next returns to the episode', phoneLogin($n, SUBSCRIBER, PAID_EPISODE)->location() === PAID_EPISODE);

    $suite->section('Number without subscription goes to payment');
    $u = $portal->client();
    $r = phoneLogin($u, UNKNOWN[0]);
    $suite->check('redirect to /subscribe', $r->location() === '/subscribe', $r->location());
    $sub = $u->get('/subscribe');
    $suite->check('Not subscribed popup as on the BL screen', preg_match('/<dialog class="bl-popup bl-popup--auto" open data-bl-popup="not_subscribed"[^>]*>\s*'
        . '<span class="bl-popup__icon bl-popup__icon--info"[^>]*>[\s\S]*?<\/span>\s*<p class="bl-popup__text" id="[a-z-]+">Not Subscribed<\/p>\s*'
        . '<p>You are not a subscribed user\. Redirecting to landing page\.\.\.<\/p>\s*<span class="bl-popup__progress" aria-hidden="true"><\/span>\s*<\/dialog>/', $sub->body) === 1);
    $notSubscribed = preg_match('/<dialog[^>]*data-bl-popup="not_subscribed"[^>]*>([\s\S]*?)<\/dialog>/', $sub->body, $dialog) === 1 ? $dialog[1] : '<button';
    $suite->check('it closes by itself onto the payment page', $sub->has('data-bl-msisdn=') && !str_contains($notSubscribed, '<button'));
    $suite->check('number prefilled, no input for it', $sub->has('data-bl-msisdn="8801938155204"') && !$sub->has('name="phone"'));
    $suite->check('not signed in', !signedIn($sub));
    phoneLogin($u, UNKNOWN[0]);
    phoneLogin($u, UNKNOWN[0]);
    $suite->check('the same number three times does not block', $u->get('/login')->has('data-bl-login'));
    $suite->check('/subscribe without a number goes to login', $portal->client()->get('/subscribe')->location() === '/login');

    $suite->section('Expired subscriber and password account');
    $e = $portal->client();
    $suite->check('expired subscriber is sent to payment', phoneLogin($e, EXPIRED)->location() === '/subscribe');
    $suite->check('expired subscriber not signed in', !signedIn($e->get('/')));
    $p = $portal->client();
    $suite->check('partner number is sent to the password page, not into the account',
        phoneLogin($p, PARTNER_PHONE)->location() === '/login/password' && !signedIn($p->get('/')));
    phoneLogin($p, PARTNER_PHONE);
    phoneLogin($p, PARTNER_PHONE);
    $suite->check('a number with a password account is not a miss', !$p->get('/login')->has('data-bl-popup="blocked"'));
    $pw = $portal->client();
    $suite->check('password page uses the BL card text styles', $pw->get('/login/password')->has('/assets/css/bl.css'));
    $bad = $portal->client();
    $r = $bad->submit('/login/password', '/login/password', ['phone' => '01938000000', 'password' => 'wrong-one']);
    $page = $bad->get('/login/password');
    $suite->check('wrong password: error under the field, number kept, no top message', $r->location() === '/login/password'
        && $page->has('<p id="form-error" class="bl-field-error" role="alert">Invalid mobile number or password</p>')
        && $page->has('value="01938000000"') && $page->has('aria-invalid="true"') && !$page->has('flash--error'));
    $suite->check('the error is shown once', !$bad->get('/login/password')->has('id="form-error"'));
    $r = $bad->submit('/reset-password?token=x', '/reset-password', ['token' => 'x', 'password' => 'abc']);
    $page = $bad->get('/reset-password?token=x');
    $suite->check('short new password: error under the field', $page->has('<p id="form-error" class="bl-field-error" role="alert">Password must be at least 6 characters</p>')
        && !$page->has('flash--error'), $r->location());
    $r = $bad->submit('/reset-password?token=x', '/reset-password', ['token' => 'x', 'password' => 'long-enough-1']);
    $page = $bad->get('/forgot-password');
    $suite->check('bad reset link: error under the email field', $r->location() === '/forgot-password'
        && $page->has('<p id="form-error" class="bl-field-error" role="alert">Invalid or expired reset link</p>') && !$page->has('flash--error'));
    foreach (['/forgot-password', '/register'] as $passwordPage) {
        $other = $pw->get($passwordPage);
        $card = strstr(strstr($other->body, '<div class="auth-card">') ?: '', '</main>', true) ?: '';
        $suite->check("$passwordPage uses the BL card and signs in at /login/password", $card !== ''
            && str_contains($card, 'href="/login/password"') && !str_contains($card, 'href="/login"'));
    }
    $suite->check('/reset-password uses the BL card', $pw->get('/reset-password?token=x')->has('/assets/css/bl.css'));
    $suite->check('reset request returns to /login/password',
        $pw->submit('/forgot-password', '/forgot-password', ['email' => 'nobody@example.test'])->location() === '/login/password');
    foreach (['+8801938604417', '01938604417', '+880 1938-604417'] as $spelling) {
        $any = $portal->client();
        $suite->check("password sign-in accepts the number as $spelling",
            $any->submit('/login/password', '/login/password', ['phone' => $spelling, 'password' => 'secret123'])->location() === '/');
    }
    $r = $pw->submit('/login/password', '/login/password', ['phone' => PARTNER_PHONE, 'password' => 'secret123']);
    $suite->check('partner signs in at /login/password', $r->location() === '/' && $pw->get('/')->has('partner@example.test'), $r->location());

    $suite->section('Array parameters do not break pages');
    $arr = $portal->client();
    $suite->check('next as an array', $arr->get('/?next[]=x')->status === 200 && $arr->get('/world/robot-family?next[]=x')->status === 200);
    $suite->check('clickid as an array', $arr->get('/?clickid[]=x&pid=1&offer_id=2')->status === 200);
    $suite->check('phone as an array', $arr->submit('/login', '/login', ['phone[]' => 'x'])->location() === '/login');
    $suite->check('password sign-in with phone as an array', $arr->submit('/login/password', '/login/password',
        ['phone[]' => 'x', 'password' => 'y'])->status < 500);
    $suite->check('only the exact login-blocks route answers', $admin->api('GET', '/api/login-blocksXYZ', TOKEN)->status === 404);

    $suite->section('Twelve hours of grace after the renewal date');
    blUser($admin, '8801938472010', date('Y-m-d H:i:s', time() - 3600), ['subscription_status' => 'active']);
    blUser($admin, '8801938472011', date('Y-m-d H:i:s', time() - 13 * 3600), ['subscription_status' => 'active']);
    $g = $portal->client();
    $suite->check('an hour after the renewal date the subscriber still signs in', phoneLogin($g, '01938472010')->location() === '/');
    $suite->check('and the paid episode plays', $g->get(PAID_EPISODE)->status === 200);
    $suite->check('thirteen hours after it the number goes to payment', phoneLogin($portal->client(), '01938472011')->location() === '/subscribe');

    $suite->section('Three different numbers without subscription block the device');
    $b = $portal->client();
    phoneLogin($b, UNKNOWN[1]);
    phoneLogin($b, UNKNOWN[2]);
    $r = phoneLogin($b, UNKNOWN[3]);
    $blocked = $b->get('/login');
    $suite->check('third number blocks', $r->location() === '/login'
        && preg_match('/<dialog class="bl-popup" open data-bl-popup="blocked"[^>]*>\s*<span class="bl-popup__icon"[^>]*>[\s\S]*?<\/span>\s*<p class="bl-popup__text" id="[a-z-]+">/', $blocked->body) === 1
        && !str_contains($blocked->body, '<h2 id="bl-blocked-title"'), $r->location());
    $suite->check('block popup names the support email', $blocked->has('main@helptoclients.com'));
    $suite->check('no form while blocked', !$blocked->has('data-bl-login'));
    $suite->check('no password link while blocked', !$blocked->has('href="/login/password'));
    $suite->check('subscriber number refused on the blocked device', phoneLogin($b, SUBSCRIBER)->location() === '/login' && !signedIn($b->get('/')));
    $suite->check('another device still signs in', phoneLogin($portal->client(), SUBSCRIBER)->location() === '/');
    preg_match('/Reference: ([A-F0-9]{8})/', $blocked->body, $m);
    $ref = $m[1] ?? '';
    $list = $admin->api('GET', '/api/login-blocks', TOKEN)->json() ?? [];
    $suite->check('block listed for support', in_array($ref, array_column($list, 'ref'), true), $ref);
    $suite->check('unblock needs the token', $admin->api('DELETE', "/api/login-blocks/$ref", null)->status === 401);
    $suite->check('unknown ref 404', $admin->api('DELETE', '/api/login-blocks/00000000', TOKEN)->status === 404);
    $suite->check('support unblocks', $admin->api('DELETE', "/api/login-blocks/$ref", TOKEN)->status === 200);
    $suite->check('device signs in after unblock', phoneLogin($b, SUBSCRIBER)->location() === '/' && signedIn($b->get('/')));

    $suite->section('Subscription ends while signed in');
    $s = $portal->client();
    phoneLogin($s, SUBSCRIBER);
    $admin->api('PUT', '/api/users/' . (int) ($created->json()['id'] ?? 0), TOKEN, ['subscription_until' => $past]);
    $r = $s->get(PAID_EPISODE);
    $suite->check('paid episode goes to payment, not a login loop', $r->location() === '/subscribe?next=' . rawurlencode(PAID_EPISODE), $r->location());
    $suite->check('payment page shows the number', $s->get('/subscribe?next=' . rawurlencode(PAID_EPISODE))->has('data-bl-msisdn="' . SUBSCRIBER . '"'));
    $suite->check('free episode still plays', $s->get(FREE_EPISODE)->status === 200);
    $world = $s->get('/world/robot-family');
    $suite->check('cards say Subscribe to watch, not Log in to watch', $world->has('Subscribe to watch')
        && $world->has('Included with a subscription.') && !$world->has('Log in to watch'));
    $guestWorld = $portal->client()->get('/world/robot-family');
    $suite->check('a guest still sees Log in to watch', $guestWorld->has('Log in to watch') && !$guestWorld->has('Subscribe to watch'));
    $suite->check('episode card link (login with next) goes to payment, not the login form',
        $s->get('/login?next=' . rawurlencode(PAID_EPISODE))->location() === '/subscribe?next=' . rawurlencode(PAID_EPISODE));
    $suite->check('plain /login goes to payment too', $s->get('/login')->location() === '/subscribe');
} finally {
    $portal->stop();
}

$fix = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'AUTH_METHODS' => 'phone,password']);
try {
    $admin = $fix->client();
    $created = blUser($admin, SUBSCRIBER, $future);
    $subscriberId = (int) ($created->json()['id'] ?? 0);
    $db = new PDO('sqlite:' . $fix->dbPath());

    $suite->section('A device pushed out by the device cap signs in again');
    $first = $fix->client();
    phoneLogin($first, SUBSCRIBER);
    $first->get('/');
    for ($i = 0; $i < 3; $i++) {
        $later = $fix->client();
        phoneLogin($later, SUBSCRIBER);
        $later->get('/');
    }
    $suite->check('the oldest device is signed out by the cap', !signedIn($first->get('/')));
    $r = phoneLogin($first, SUBSCRIBER);
    $suite->check('the same device signs in again by number', $r->location() === '/' && signedIn($first->get('/')), $r->location());

    $suite->section('Misses older than 24 hours do not count');
    $old = $fix->client();
    phoneLogin($old, UNKNOWN[0]);
    phoneLogin($old, UNKNOWN[1]);
    $db->exec("UPDATE bl_login_misses SET created_at = datetime('now', '-25 hours')");
    $r = phoneLogin($old, UNKNOWN[2]);
    $suite->check('two old misses and one new one do not block', $r->location() === '/subscribe' && !$old->get('/login')->has('data-bl-popup="blocked"'), $r->location());
    phoneLogin($old, UNKNOWN[3]);
    $r = phoneLogin($old, UNKNOWN[4]);
    $suite->check('three misses within 24 hours still block', $r->location() === '/login' && $old->get('/login')->has('data-bl-popup="blocked"'), $r->location());

    $suite->section('A device block lasts 24 hours');
    $db->exec("UPDATE bl_login_blocks SET created_at = datetime('now', '-25 hours')");
    $db->exec("UPDATE bl_login_misses SET created_at = datetime('now', '-25 hours')");
    $suite->check('the block is gone after a day', !$old->get('/login')->has('data-bl-popup="blocked"')
        && phoneLogin($old, SUBSCRIBER)->location() === '/');
    $suite->check('an expired block is not listed', ($admin->api('GET', '/api/login-blocks', TOKEN)->json() ?? []) === []);
    phoneLogin($fix->client(), UNKNOWN[5]);
    $suite->check('rows older than a day are purged',
        (int) $db->query("SELECT COUNT(*) FROM bl_login_misses WHERE created_at < datetime('now', '-1 day')")->fetchColumn() === 0);
    $again = $fix->client();
    $before = (int) $db->query("SELECT COUNT(*) FROM bl_login_misses")->fetchColumn();
    phoneLogin($again, UNKNOWN[6]);
    phoneLogin($again, UNKNOWN[6]);
    $suite->check('the same number twice is one row', (int) $db->query("SELECT COUNT(*) FROM bl_login_misses")->fetchColumn() === $before + 1);

    $suite->section('Password accounts');
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'local@example.test', 'password' => 'secret123', 'phone' => '01938604418']);
    foreach (['01938604418', '+8801938604418', '8801938604418'] as $spelling) {
        $c = $fix->client();
        $suite->check("number stored in local format signs in as $spelling",
            $c->submit('/login/password', '/login/password', ['phone' => $spelling, 'password' => 'secret123'])->location() === '/');
    }
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'partner2024@example.test', 'password' => 'secret123']);
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'other2024@example.test', 'password' => 'secret123']);
    $wrong = $fix->client();
    for ($i = 0; $i < 6; $i++) {
        $wrong->submit('/login/password', '/login/password', ['phone' => 'partner2024@example.test', 'password' => 'wrong-one']);
    }
    $c = $fix->client();
    $suite->check('wrong passwords for one email do not lock another email with the same digits',
        $c->submit('/login/password', '/login/password', ['phone' => 'other2024@example.test', 'password' => 'secret123'])->location() === '/');
    $pwUser = $fix->client();
    $pwUser->submit('/login/password', '/login/password', ['phone' => 'other2024@example.test', 'password' => 'secret123']);
    $r = $pwUser->get('/account');
    $suite->check('/account for a password account goes home, not round in circles', $r->location() === '/', $r->location());
    $suite->check('the home page after it opens', $pwUser->get('/')->status === 200);

    $suite->section('Unsafe next targets are dropped');
    foreach (['/%09/evil.example', '/%0A/evil.example', '/%20/evil.example', '/%5Cevil.example'] as $target) {
        $signed = $fix->client();
        phoneLogin($signed, SUBSCRIBER);
        $page = $signed->get('/subscribed?next=' . $target);
        preg_match('/<a href="([^"]*)"[^>]*data-bl-play-now/', $page->body, $m);
        $suite->check("Play now ignores next=$target", ($m[1] ?? '') === '/', $m[1] ?? 'no link');
        $r = $signed->get('/login?next=' . $target);
        $suite->check("signed-in login ignores next=$target", !str_contains($r->location(), 'evil.example'), $r->location());
    }

    $suite->section('Admin API keeps subscriber numbers in BL form');
    $r = $admin->api('PUT', "/api/users/$subscriberId", TOKEN, ['phone' => '+880 1938-472616']);
    $row = $admin->api('GET', "/api/users/$subscriberId", TOKEN)->json();
    $suite->check('a new number for a subscriber is stored as 880 digits', $r->status === 200 && ($row['phone'] ?? '') === '8801938472616', (string) ($row['phone'] ?? ''));
    $suite->check('the subscriber signs in with the new number', phoneLogin($fix->client(), '01938472616')->location() === '/');
    $suite->check('a non-Banglalink number is refused for a subscriber',
        $admin->api('PUT', "/api/users/$subscriberId", TOKEN, ['phone' => '01738472615'])->status === 400);
} finally {
    $fix->stop();
}

exit($suite->finish());
