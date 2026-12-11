<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

const TOKEN = 'test-admin-token';
const FREE_EPISODE = '/story/lost-smartphone';
const PAID_EPISODE = '/story/swapped-memory-sticks';
const PHONE_SUBSCRIBED = '8801938472615';
const PHONE_FREE = '8801738264150';

$root = dirname(__DIR__, 2);
$suite = new Suite();
$future = date('Y-m-d H:i:s', time() + 30 * 86400);

$portal = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'AUTH_METHODS' => 'password']);
try {
    $admin = $portal->client();

    $suite->section('Public pages');
    $guest = $portal->client();
    $home = $guest->get('/');
    $suite->check('home 200, brand from the language file', $home->status === 200 && $home->has('— UNIVEOME</title>'), (string) $home->status);
    $suite->check('home shows no signed-in header', !signedIn($home));
    $login = $guest->get('/login');
    $suite->check('login form has phone, password and csrf', $login->status === 200
        && $login->has('name="phone"') && $login->has('name="password"') && $login->has('name="csrf_token"'));
    $suite->check('/my-account is 404', $guest->get('/my-account')->status === 404);
    $suite->check('privacy policy 200', $guest->get('/privacy-policy')->status === 200);
    $suite->check('terms of service 200', $guest->get('/terms-of-service')->status === 200);
    $suite->check('free episode open to a guest', $guest->get(FREE_EPISODE)->status === 200);
    $paid = $guest->get(PAID_EPISODE);
    $suite->check('paid episode sends a guest to login with next', $paid->status === 302
        && $paid->location() === '/login?next=' . rawurlencode(PAID_EPISODE), $paid->status . ' ' . $paid->location());
    $suite->check('the login page then explains why', str_contains(flashText($guest->get('/login')), 'Episode 1 of every series is free'));
    $lang = $guest->get('/?lang=ar');
    $suite->check('?lang=ar redirects', $lang->status === 302, (string) $lang->status);
    $suite->check('arabic page is rtl', $guest->get('/')->has('dir="rtl"'));

    $suite->section('Registration is closed');
    $reg = $portal->client();
    $suite->check('register page 200', $reg->get('/register')->status === 200);
    $post = $reg->submit('/register', '/register', ['email' => 'new@example.test', 'password' => 'secret123', 'password_confirm' => 'secret123']);
    $suite->check('register POST is refused', $post->status === 302 && $post->location() === '/register', $post->location());
    $suite->check('refusal message', flashText($reg->get('/register')) === 'Registration is temporarily turned off.');

    $suite->section('Admin API');
    $suite->check('no token 401', $admin->api('GET', '/api/users', null)->status === 401);
    $suite->check('wrong token 401', $admin->api('GET', '/api/users', 'wrong')->status === 401);
    $suite->check('email and password required', $admin->api('POST', '/api/users', TOKEN, ['email' => 'x@example.test'])->status === 400);
    $suite->check('invalid phone 400', $admin->api('POST', '/api/users', TOKEN, ['email' => 'p@example.test', 'password' => 'secret123', 'phone' => '12'])->status === 400);
    $a = $admin->api('POST', '/api/users', TOKEN, ['email' => 'a@example.test', 'password' => 'secret123', 'phone' => PHONE_SUBSCRIBED, 'subscription_until' => $future]);
    $suite->check('create subscribed user 201', $a->status === 201, $a->body);
    $b = $admin->api('POST', '/api/users', TOKEN, ['email' => 'b@example.test', 'password' => 'secret123', 'phone' => PHONE_FREE]);
    $suite->check('create user without subscription 201', $b->status === 201, $b->body);
    $idA = (int) ($a->json()['id'] ?? 0);
    $idB = (int) ($b->json()['id'] ?? 0);
    $suite->check('duplicate email 409', $admin->api('POST', '/api/users', TOKEN, ['email' => 'a@example.test', 'password' => 'secret123'])->status === 409);
    $suite->check('duplicate phone 409', $admin->api('POST', '/api/users', TOKEN, ['email' => 'c@example.test', 'password' => 'secret123', 'phone' => PHONE_SUBSCRIBED])->status === 409);
    $one = $admin->api('GET', "/api/users/$idA", TOKEN)->json();
    $suite->check('get user: subscribed, phone stored as digits, no hash', ($one['is_subscribed'] ?? null) === true
        && ($one['phone'] ?? '') === PHONE_SUBSCRIBED && !array_key_exists('password_hash', $one));
    $suite->check('search by phone', count($admin->api('GET', '/api/users?search=' . PHONE_FREE, TOKEN)->json() ?? []) === 1);
    $put = $admin->api('PUT', "/api/users/$idB", TOKEN, ['is_verified' => 1]);
    $suite->check('update user', ($put->json()['affected'] ?? 0) === 1, $put->body);
    $suite->check('update without fields 400', $admin->api('PUT', "/api/users/$idB", TOKEN, [])->status === 400);
    $suite->check('missing user 404', $admin->api('GET', '/api/users/999999', TOKEN)->status === 404);
    $tmp = $admin->api('POST', '/api/users', TOKEN, ['email' => 'd@example.test', 'password' => 'secret123']);
    $del = $admin->api('DELETE', '/api/users/' . (int) ($tmp->json()['id'] ?? 0), TOKEN);
    $suite->check('delete user', ($del->json()['affected'] ?? 0) === 1, $del->body);
    $suite->check('unknown api path 404', $admin->api('GET', '/api/nothing', TOKEN)->status === 404);

    $suite->section('Password login');
    $c = $portal->client();
    $suite->check('POST without csrf is refused', ($r = $c->post('/login', ['phone' => PHONE_SUBSCRIBED, 'password' => 'secret123']))->status === 302
        && $r->location() === '/login' && flashText($c->get('/login')) === 'Invalid form submission');
    $r = $c->submit('/login', '/login', ['phone' => PHONE_SUBSCRIBED, 'password' => 'wrong-pass']);
    $suite->check('wrong password', $r->location() === '/login' && flashText($c->get('/login')) === 'Invalid mobile number or password');
    $r = $c->submit('/login', '/login', ['phone' => PHONE_SUBSCRIBED, 'password' => 'secret123']);
    $suite->check('phone + password signs in and goes home', $r->status === 302 && $r->location() === '/', $r->location());
    $page = $c->get('/');
    $suite->check('header: log out link and Premium chip', signedIn($page) && $page->has('class="access-chip"'));
    $suite->check('header shows the email', $page->has('a@example.test'));
    $suite->check('/login when signed in goes home', $c->get('/login')->location() === '/');
    $suite->check('subscribed user plays paid episode', $c->get(PAID_EPISODE)->status === 200);
    $out = $c->get('/logout');
    $suite->check('logout goes to login', $out->status === 302 && $out->location() === '/login');
    $suite->check('signed out afterwards', !signedIn($c->get('/')));

    $e = $portal->client();
    $e->submit('/login', '/login', ['email' => 'b@example.test', 'password' => 'secret123']);
    $page = $e->get('/');
    $suite->check('legacy email field signs in, no Premium chip without subscription', signedIn($page) && !$page->has('class="access-chip"'));
    $suite->check('without ENFORCE_SUBSCRIPTION any account plays paid episodes', $e->get(PAID_EPISODE)->status === 200);

    $n = $portal->client();
    $r = $n->submit('/login?next=' . rawurlencode(PAID_EPISODE), '/login', ['phone' => PHONE_FREE, 'password' => 'secret123', 'next' => PAID_EPISODE]);
    $suite->check('next returns to the episode', $r->location() === PAID_EPISODE, $r->location());
    $x = $portal->client();
    $r = $x->submit('/login', '/login', ['phone' => PHONE_FREE, 'password' => 'secret123', 'next' => '//evil.test/x']);
    $suite->check('foreign next is ignored', $r->location() === '/', $r->location());

    $suite->section('Phone matching ignores how the number is written');
    foreach (['+' . PHONE_SUBSCRIBED, '0' . substr(PHONE_SUBSCRIBED, 3)] as $variant) {
        $v = $portal->client();
        $r = $v->submit('/login', '/login', ['phone' => $variant, 'password' => 'secret123']);
        $suite->check("'$variant' matches the stored number", $r->location() === '/', $r->location());
    }
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'lock@example.test', 'password' => 'secret123', 'phone' => '8801938000777']);
    foreach (['8801938000777', '+8801938000777', '01938000777', '+880 1938-000777', '880-1938-000777'] as $spelling) {
        $portal->client()->submit('/login', '/login', ['phone' => $spelling, 'password' => 'wrong-pass']);
    }
    $suite->check('five misses in different spellings lock the number',
        $portal->client()->submit('/login', '/login', ['phone' => '8801938000777', 'password' => 'secret123'])->location() === '/login');

    $suite->section('Lockout after 5 wrong passwords per identifier');
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'lock@example.test', 'password' => 'secret123', 'phone' => '8801438112907']);
    $l = $portal->client();
    for ($i = 0; $i < 5; $i++) {
        $l->submit('/login', '/login', ['phone' => '8801438112907', 'password' => 'bad']);
    }
    $r = $l->submit('/login', '/login', ['phone' => '8801438112907', 'password' => 'secret123']);
    $suite->check('right password refused while locked', $r->location() === '/login', $r->location());
    $other = $portal->client();
    $r = $other->submit('/login', '/login', ['phone' => '8801438112907', 'password' => 'secret123']);
    $suite->check('lock follows the identifier, not the browser', $r->location() === '/login', $r->location());

    $suite->section('Device cap (3 per account)');
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'dev@example.test', 'password' => 'secret123', 'phone' => '8801938604417']);
    $devices = [];
    for ($i = 0; $i < 4; $i++) {
        $devices[$i] = $portal->client();
        $devices[$i]->submit('/login', '/login', ['phone' => '8801938604417', 'password' => 'secret123']);
        $devices[$i]->get('/');
    }
    $suite->check('fourth device signs out the oldest', !signedIn($devices[0]->get('/')));
    $suite->check('newest device stays signed in', signedIn($devices[3]->get('/')));
    $devices[0]->submit('/login', '/login', ['phone' => '8801938604417', 'password' => 'secret123']);
    $suite->check('the signed-out device signs in again', signedIn($devices[0]->get('/')));

    $suite->section('Password reset');
    $f = $portal->client();
    $suite->check('forgot-password page 200', $f->get('/forgot-password')->status === 200);
    $r = $f->submit('/forgot-password', '/forgot-password', ['email' => 'nobody@example.test']);
    $suite->check('unknown email gets the neutral answer', $r->location() === '/login'
        && flashText($f->get('/login')) === 'If the email exists, a reset link has been sent.');
    $r = $f->submit('/reset-password?token=bad', '/reset-password', ['token' => 'bad', 'password' => 'secret456']);
    $suite->check('bad reset token is refused', $r->location() === '/forgot-password', $r->location());
    $suite->check('bad verify token goes to login', $f->get('/verify?token=bad')->location() === '/login');
} finally {
    $portal->stop();
}

$enforced = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'ENFORCE_SUBSCRIPTION' => '1', 'AUTH_METHODS' => 'password']);
try {
    $suite->section('ENFORCE_SUBSCRIPTION=1');
    $admin = $enforced->client();
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'a@example.test', 'password' => 'secret123', 'phone' => PHONE_SUBSCRIBED, 'subscription_until' => $future]);
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'b@example.test', 'password' => 'secret123', 'phone' => PHONE_FREE]);
    $s = $enforced->client();
    $s->submit('/login', '/login', ['phone' => PHONE_SUBSCRIBED, 'password' => 'secret123']);
    $suite->check('subscriber plays paid episode', $s->get(PAID_EPISODE)->status === 200);
    $u = $enforced->client();
    $u->submit('/login', '/login', ['phone' => PHONE_FREE, 'password' => 'secret123']);
    $first = $u->get(PAID_EPISODE);
    $second = $u->get($first->location());
    $suite->check('signed-in user without subscription bounces paid episode -> login -> episode (loop)',
        $first->location() === '/login?next=' . rawurlencode(PAID_EPISODE) && $second->location() === PAID_EPISODE,
        $first->location() . ' then ' . $second->location());
    $suite->check('free episode still open', $u->get(FREE_EPISODE)->status === 200);
} finally {
    $enforced->stop();
}

$open = new PortalInstance($root, ['API_ADMIN_TOKEN' => '', 'AUTH_METHODS' => 'password']);
try {
    $suite->section('Empty API_ADMIN_TOKEN');
    $suite->check('admin API refuses everyone', $open->client()->api('GET', '/api/users', null)->status === 401
        && $open->client()->api('GET', '/api/users', '')->status === 401);
} finally {
    $open->stop();
}

exit($suite->finish());
