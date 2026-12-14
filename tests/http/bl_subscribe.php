<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

const TOKEN = 'test-admin-token';
const PAID_EPISODE = '/story/swapped-memory-sticks';
const NEW_NUMBER = '01938471200';
const LOW_BALANCE = '01938470001';
const BLACKLISTED = '01938470002';
const ALREADY = '01938470003';
const IN_PROGRESS = '01938470004';
const TOO_MANY = '01938470005';

$root = dirname(__DIR__, 2);
$suite = new Suite();
$future = date('Y-m-d', time() + 30 * 86400) . ' 06:17:00';
$futureText = date('j M Y', strtotime($future)) . ', 12:17 PM (GMT+6)';

function continueToOtp(HttpClient $c): Response
{
    return $c->submit('/subscribe', '/subscribe', []);
}

function enterOtp(HttpClient $c, string $otp): Response
{
    return $c->submit('/subscribe/otp', '/subscribe/otp', ['otp' => $otp]);
}

function popup(Response $page): string
{
    if (preg_match('/<dialog class="bl-popup"[^>]*data-bl-popup="([a-z_]+)"[^>]*>([\s\S]*?)<\/dialog>/', $page->body, $m) === 1) {
        $errors = ['invalid_otp', 'otp_expired', 'low_balance', 'blacklisted', 'in_progress', 'already_subscribed', 'too_many_cancellations', 'sp_error'];
        $icon = preg_match('/^\s*<span class="bl-popup__icon"[^>]*>[\s\S]*?<\/span>/', $m[2]) === 1;
        $text = preg_match('/^\s*(<span class="bl-popup__icon"[^>]*>[\s\S]*?<\/span>\s*)?<p class="bl-popup__text" id="[a-z-]+">/', $m[2]) === 1;
        $standard = $text && !str_contains($m[2], '<h2') && $icon === in_array($m[1], [...$errors, 'not_subscribed'], true);

        return $standard ? $m[1] : 'unstandard:' . $m[1];
    }

    return preg_match('/data-bl-popup="([a-z_]+)"/', $page->body, $m) === 1 ? $m[1] : '';
}

$plain = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'SP_BASE_URL' => 'http://127.0.0.1:9', 'BL_SP_SERVICE' => 'cloud7_univeome']);
try {
    $suite->section('Without full SP settings the payment page only shows the number');
    $c = $plain->client();
    phoneLogin($c, NEW_NUMBER);
    $page = $c->get('/subscribe');
    $suite->check('number shown, no Continue', $page->has('data-bl-msisdn="8801938471200"') && !$page->has('data-bl-continue'));
    $suite->check('POST does not reach any SP', continueToOtp($c)->location() === '/subscribe');
} finally {
    $plain->stop();
}

$sp = new FakeSp(TOKEN);
$portal = new PortalInstance($root, [
    'API_ADMIN_TOKEN' => TOKEN,
    'AUTH_METHODS' => 'phone,password',
    'SP_BASE_URL' => $sp->baseUrl,
    'SP_API_URL' => $sp->apiUrl,
    'BL_SP_SERVICE' => 'cloud7_univeome',
    'BL_DEFAULT_PID' => '1',
    'BL_DEFAULT_OFFER_ID' => '99',
    'PHP_CLI_SERVER_WORKERS' => '4',
]);
$sp->attach($portal);
try {
    $admin = $portal->client();

    $suite->section('Payment page');
    $c = $portal->client();
    phoneLogin($c, NEW_NUMBER);
    $pay = $c->get('/subscribe');
    $suite->check('plan, number and Continue', $pay->has('BDT 3 (Tax Included, Auto Renewable)')
        && $pay->has('data-bl-msisdn="8801938471200">01938471200<') && $pay->has('data-bl-continue') && !$pay->has('name="phone"'));
    $suite->check('number label says it is the Banglalink number', $pay->has('<label for="bl-msisdn">Your Banglalink number</label>'));
    $suite->check('Cloud 7 support details', $pay->has('support@cloud7bd.com') && $pay->has('+8801957931782') && $pay->has('10 AM - 6 PM'));

    $suite->section('OTP is sent through SP');
    $r = $c->submit('/subscribe', '/subscribe', ['phone' => '01938476600', 'msisdn' => '8801938476600']);
    $suite->check('Continue opens the OTP page', $r->location() === '/subscribe/otp', $r->location());
    $send = $sp->calls('sendOtp');
    $last = end($send) ?: [];
    $suite->check('a number sent with the form is ignored', count($send) === 1 && ($last['msisdn'] ?? '') === '8801938471200', json_encode($send));
    $suite->check('sendOtp carries number, operator and the organic click', ($last['msisdn'] ?? '') === '8801938471200'
        && ($last['operator'] ?? '') === 'banglalink' && ($last['pid'] ?? '') === '1' && ($last['offer_id'] ?? '') === '99'
        && str_starts_with($last['clickid'] ?? '', 'organic-') && ($last['path'] ?? '') === '/papi/Univeomebd_bl', json_encode($last));
    $otpPage = $c->get('/subscribe/otp');
    $suite->check('OTP page has input, 5 minute timer, plan', $otpPage->has('name="otp"') && $otpPage->has('data-bl-otp-seconds="300"')
        && $otpPage->has('BDT 3 (Tax Included, Auto Renewable)'));
    $suite->check('the code field lets the browser send Bengali digits', preg_match('/<input[^>]*name="otp"[^>]*>/', $otpPage->body, $field) === 1
        && !str_contains($field[0], 'pattern='), $field[0] ?? '');

    $suite->section('Wrong OTP');
    $r = enterOtp($c, '99999');
    $wrong = $c->get('/subscribe/otp');
    $suite->check('back to OTP page with Invalid OTP popup', $r->location() === '/subscribe/otp'
        && popup($wrong) === 'invalid_otp' && $wrong->has('Invalid OTP, Please input valid OTP.'));
    $suite->check('still not signed in', !signedIn($c->get('/')));

    $r = enterOtp($c, '88888');
    $live = $c->get('/subscribe/otp');
    $suite->check('the live Cloud 7 text Wrong OTP shows the same Invalid OTP popup', $r->location() === '/subscribe/otp'
        && popup($live) === 'invalid_otp');

    $suite->section('Right OTP subscribes and signs in');
    $r = enterOtp($c, '12345');
    $verify = $sp->calls('verifyOtp');
    $lastVerify = end($verify) ?: [];
    $suite->check('verifyOtp carries the reqid from sendOtp', ($lastVerify['reqid'] ?? '') !== '' && ($lastVerify['otp'] ?? '') === '12345'
        && ($lastVerify['clickid'] ?? '') === ($last['clickid'] ?? 'x'));
    $done = $c->get('/subscribed');
    $suite->check("You've been subscribed with Play now", $r->location() === '/subscribed'
        && $done->has('You&#039;ve been subscribed') && $done->has('data-bl-play-now'));
    $suite->check('signed in and paid episode plays', signedIn($c->get('/')) && $c->get(PAID_EPISODE)->status === 200);
    $suite->check('an active subscriber is not shown the payment pages again', $c->get('/subscribe')->location() === '/subscribed'
        && $c->get('/subscribe/otp')->location() === '/subscribed' && $c->post('/subscribe/otp', ['otp' => '12345'])->location() === '/subscribed');
    $users = $admin->api('GET', '/api/users', TOKEN)->json() ?? [];
    $row = array_values(array_filter($users, static fn (array $u): bool => ($u['phone'] ?? '') === '8801938471200'))[0] ?? [];
    $suite->check('portal account active with plan', ($row['source'] ?? '') === 'bl' && ($row['subscription_status'] ?? '') === 'active'
        && ($row['subscription_plan'] ?? '') === 'Univeome Daily' && !empty($row['is_subscribed']), json_encode($row));

    $suite->section('Paid episode: guest pays and lands on that episode');
    $ep = rawurlencode(PAID_EPISODE);
    $g = $portal->client();
    $r = $g->get(PAID_EPISODE);
    $suite->check('guest is sent to login with the episode', $r->location() === "/login?next=$ep", $r->location());
    $r = $g->submit("/login?next=$ep", '/login', ['phone' => '01938471210', 'next' => PAID_EPISODE]);
    $suite->check('no subscription -> payment keeps the episode', $r->location() === "/subscribe?next=$ep", $r->location());
    $r = $g->submit("/subscribe?next=$ep", "/subscribe?next=$ep", []);
    $suite->check('Continue -> OTP keeps the episode', $r->location() === "/subscribe/otp?next=$ep", $r->location());
    $r = $g->submit("/subscribe/otp?next=$ep", "/subscribe/otp?next=$ep", ['otp' => '12345']);
    $suite->check('OTP -> subscribed keeps the episode', $r->location() === "/subscribed?next=$ep", $r->location());
    $done = $g->get("/subscribed?next=$ep");
    $suite->check('Play now opens the episode', $done->has('href="' . PAID_EPISODE . '" class="btn btn-primary btn-block" data-bl-play-now'));
    $suite->check('the episode plays', $g->get(PAID_EPISODE)->status === 200);

    $suite->section('Paid episode: subscriber logs in and lands on that episode');
    $w = $portal->client();
    $w->get(PAID_EPISODE);
    $r = $w->submit("/login?next=$ep", '/login', ['phone' => '01938471210', 'next' => PAID_EPISODE]);
    $suite->check('login goes straight to the episode', $r->location() === PAID_EPISODE, $r->location());
    $page = $w->get(PAID_EPISODE);
    $suite->check('episode plays with Login Successful', $page->status === 200 && $page->has('data-bl-popup="login_success"'));

    $suite->section('Paid episode: Subscription Already Exists returns to that episode');
    $x = $portal->client();
    $x->get(PAID_EPISODE);
    $x->submit("/login?next=$ep", '/login', ['phone' => ALREADY, 'next' => PAID_EPISODE]);
    $r = $x->submit("/subscribe?next=$ep", "/subscribe?next=$ep", []);
    $suite->check('already subscribed -> straight to the episode', $r->location() === PAID_EPISODE, $r->location());

    $suite->section('Click from the offer link is passed on');
    $k = $portal->client();
    $k->get('/?clickid=pubclick42&pid=77&offer_id=21000');
    phoneLogin($k, '01938471201');
    continueToOtp($k);
    $send = $sp->calls('sendOtp');
    $last = end($send) ?: [];
    $suite->check('sendOtp uses clickid, pid and offer_id from the link', ($last['clickid'] ?? '') === 'pubclick42'
        && ($last['pid'] ?? '') === '77' && ($last['offer_id'] ?? '') === '21000', json_encode($last));

    $suite->section('Cloud 7 refusals show the BL texts');
    $b = $portal->client();
    phoneLogin($b, BLACKLISTED);
    $r = continueToOtp($b);
    $page = $b->get('/subscribe/otp');
    $suite->check('blacklisted', $r->location() === '/subscribe/otp' && popup($page) === 'blacklisted'
        && $page->has('Dear User, you are blacklisted from this service. Please SMS START to 6888 and try again.'), $r->location());
    $suite->check('blacklisted OTP page has the plan but no code field or timer', $page->has('BDT 3 (Tax Included, Auto Renewable)')
        && !$page->has('name="otp"') && !$page->has('data-bl-otp-seconds') && $page->has('support@cloud7bd.com'));
    $suite->check('blacklisted OTP page stays after the popup', $b->get('/subscribe/otp')->status === 200
        && !$b->get('/subscribe/otp')->has('name="otp"'));
    $l = $portal->client();
    phoneLogin($l, LOW_BALANCE);
    continueToOtp($l);
    enterOtp($l, '12345');
    $page = $l->get('/subscribe/otp');
    $suite->check('insufficient balance', popup($page) === 'low_balance'
        && $page->has('Dear User, your transaction cannot be processed due to insufficient balance.'));
    $p = $portal->client();
    phoneLogin($p, IN_PROGRESS);
    continueToOtp($p);
    enterOtp($p, '12345');
    $suite->check('request in progress', popup($p->get('/subscribe/otp')) === 'in_progress');
    blUser($admin, '8801938470004', date('Y-m-d H:i:s', time() + 86400), ['subscription_status' => 'active']);
    $r = $p->get('/subscribe/otp');
    $suite->check('ACT after "in progress" finishes the payment', $r->location() === '/subscribed' && signedIn($p->get('/')), $r->location());
    $suite->check('a guest is not told they are subscribed', $portal->client()->get('/subscribed')->location() === '/login');

    $suite->section('Refusals only use the texts of their own step');
    $q = $portal->client();
    phoneLogin($q, '01938470009');
    continueToOtp($q);
    $suite->check('429 on sending a code is not the cancellation text', popup($q->get('/subscribe')) === 'sp_error');
    $q = $portal->client();
    phoneLogin($q, '01938470008');
    continueToOtp($q);
    enterOtp($q, '12345');
    $suite->check('"does not exist" on verify shows the general error', popup($q->get('/subscribe/otp')) === 'sp_error');
    $q = $portal->client();
    phoneLogin($q, '01938470011');
    continueToOtp($q);
    enterOtp($q, '12345');
    $suite->check('a pending verify is shown as in progress', popup($q->get('/subscribe/otp')) === 'in_progress');
    $q = $portal->client();
    phoneLogin($q, '01938470012');
    continueToOtp($q);
    enterOtp($q, '12345');
    $suite->check('"already exists" on verify is not the subscription popup', popup($q->get('/subscribe/otp')) === 'sp_error');

    $suite->section('Subscription Already Exists signs the subscriber in');
    $a = $portal->client();
    phoneLogin($a, '01938410003');
    $r = continueToOtp($a);
    $home = $a->get('/');
    $suite->check('signed in with Login Successful', $r->location() === '/' && signedIn($home)
        && popup($home) === 'login_success', $r->location());

    $suite->section('Resend');
    $s = $portal->client();
    phoneLogin($s, '01938471202');
    continueToOtp($s);
    $before = count($sp->calls('sendOtp'));
    $r = $s->submit('/subscribe/otp', '/subscribe', []);
    $suite->check('Resend before the timer ends sends nothing', $r->location() === '/subscribe/otp' && count($sp->calls('sendOtp')) === $before);
    $r = continueToOtp($s);
    $suite->check('Continue again while the code is alive sends nothing', $r->location() === '/subscribe/otp'
        && count($sp->calls('sendOtp')) === $before);
    $suite->check('the code still works', enterOtp($s, '12345')->location() === '/subscribed');

    $suite->section('One code per number for 5 minutes');
    $first = $portal->client();
    phoneLogin($first, '01938471203');
    continueToOtp($first);
    $sent = count($sp->calls('sendOtp'));
    $fresh = $portal->client();
    phoneLogin($fresh, '01938471203');
    $r = continueToOtp($fresh);
    $suite->check('a fresh session gets the code already sent', $r->location() === '/subscribe/otp' && count($sp->calls('sendOtp')) === $sent);
    $suite->check('that code works in the fresh session', enterOtp($fresh, '12345')->location() === '/subscribed');
    $swap = $portal->client();
    phoneLogin($swap, '01938471204');
    continueToOtp($swap);
    phoneLogin($swap, '01938471205');
    continueToOtp($swap);
    $sent = count($sp->calls('sendOtp'));
    phoneLogin($swap, '01938471204');
    $r = continueToOtp($swap);
    $suite->check('switching numbers does not send again', $r->location() === '/subscribe/otp' && count($sp->calls('sendOtp')) === $sent);
    $pub = $portal->client();
    $pub->get('/?clickid=PUB-A&pid=77&offer_id=21000');
    phoneLogin($pub, '01938471206');
    continueToOtp($pub);
    $organic = $portal->client();
    phoneLogin($organic, '01938471206');
    continueToOtp($organic);
    enterOtp($organic, '12345');
    $verify = $sp->calls('verifyOtp');
    $lastVerify = end($verify) ?: [];
    $suite->check('verify carries the click the code was sent with', ($lastVerify['clickid'] ?? '') === 'PUB-A'
        && ($lastVerify['pid'] ?? '') === '77' && ($lastVerify['offer_id'] ?? '') === '21000', json_encode($lastVerify));
    $db = new PDO('sqlite:' . $portal->dbPath());
    $db->exec("INSERT INTO bl_otp_sends (msisdn, reqid, sent_at, click) VALUES ('8801938471207', '', " . time() . ", '')");
    $busy = $portal->client();
    phoneLogin($busy, '01938471207');
    $sent = count($sp->calls('sendOtp'));
    continueToOtp($busy);
    $suite->check('a code being sent right now is not sent twice', count($sp->calls('sendOtp')) === $sent
        && popup($busy->get('/subscribe')) === 'in_progress');

    $suite->section('My profile');
    $id = blUser($admin, '8801938471300', $future, [
        'subscription_status' => 'active',
        'subscription_plan' => 'Univeome Daily',
        'subscription_started_at' => '2026-04-02 06:17:00',
    ])->json()['id'] ?? 0;
    $m = $portal->client();
    phoneLogin($m, '01938471300');
    $home = $m->get('/');
    $suite->check('header has a My Subscription button', $home->has('href="/account" class="button') && $home->has('My Subscription'));
    $acc = $m->get('/account');
    $suite->check('status, number, plan', $acc->has('data-bl-status="active"') && $acc->has('8801938471300') && $acc->has('Univeome Daily'));
    $suite->check('dates in GMT+6', $acc->has('2 Apr 2026, 12:17 PM (GMT+6)') && $acc->has($futureText)
        && $acc->has('<dt>Next Renewal Date</dt>'));
    $suite->check('auto-renewal note while active', $acc->has('This is an auto-renewal service.'));
    $suite->check('Unsubscribe, Logout, support', $acc->has('href="/account/unsubscribe"') && $acc->has('href="/account?confirm=logout"')
        && $acc->has('support@cloud7bd.com'));
    $suite->check('guest is sent to login', $portal->client()->get('/account')->location() === '/login?next=%2Faccount');
    $m->get('/account?lang=bn');
    $bn = $m->get('/account');
    $suite->check('Bengali profile: title, plan and date', $bn->has('আমার সাবস্ক্রিপশন') && $bn->has('BDT 3 (ভ্যাটসহ, অটো রিনিউয়াল)')
        && $bn->has('2 এপ্রিল 2026, অপরাহ্ণ 12:17 (GMT+6)'));
    $m->get('/account?lang=en');

    $suite->section('Unsubscribe from the portal');
    $confirm = $m->get('/account/unsubscribe');
    $suite->check('double confirmation', popup($confirm) === 'confirm_unsubscribe' && $confirm->has('Do you want to unsubscribe the plan?')
        && $confirm->has('Yes, cancel') && $confirm->has('href="/account"'));
    $r = $m->submit('/account/unsubscribe', '/account/unsubscribe', []);
    $unsub = $sp->calls('/cloud7/unsubscribe');
    $lastUnsub = end($unsub) ?: [];
    $suite->check('SP unsubscribe called with number and service', ($lastUnsub['msisdn'] ?? '') === '8801938471300'
        && ($lastUnsub['service'] ?? '') === 'cloud7_univeome');
    $after = $m->get('/account');
    $suite->check('success popup with Back to Home and OK', $r->location() === '/account' && popup($after) === 'unsubscribed'
        && $after->has('You have successfully unsubscribe from the service.') && $after->has('Back to Home'));
    $acc = $m->get('/account');
    $suite->check('Inactive with Expiration Date, no Unsubscribe', $acc->has('data-bl-status="inactive"')
        && $acc->has('<dt>Expiration Date</dt>')
        && !$acc->has('href="/account/unsubscribe"'));
    $suite->check('no auto-renewal note once inactive', !$acc->has('This is an auto-renewal service.'));
    $suite->check('paid time already bought still plays', $m->get(PAID_EPISODE)->status === 200);
    $suite->check('Inactive profile offers Subscribe', $acc->has('href="/subscribe"'));
    $cancels = count($sp->calls('/cloud7/unsubscribe'));
    $m->submit('/account/unsubscribe', '/account/unsubscribe', []);
    $suite->check('a second cancellation does not reach SP', count($sp->calls('/cloud7/unsubscribe')) === $cancels);
    $suite->check('the payment page is open again after cancelling', $m->get('/subscribe')->has('data-bl-continue'));
    $suite->check('subscribing again sends a code', continueToOtp($m)->location() === '/subscribe/otp');
    $r = enterOtp($m, '12345');
    $again = $m->get('/account');
    $suite->check('subscribing again makes the profile active with a new activation date', $r->location() === '/subscribed'
        && $again->has('data-bl-status="active"') && !$again->has('2 Apr 2026'), $r->location());

    $t = $portal->client();
    blUser($admin, '8801938470005', $future, ['subscription_status' => 'active']);
    phoneLogin($t, TOO_MANY);
    $t->submit('/account/unsubscribe', '/account/unsubscribe', []);
    $page = $t->get('/account');
    $suite->check('third cancellation of the day', popup($page) === 'too_many_cancellations'
        && $page->has('Dear User, you have made too many cancellation requests for today. Please try again tomorrow.'));
    $suite->check('status stays active', $t->get('/account')->has('data-bl-status="active"'));
    foreach (['01938470006', '01938470007'] as $number) {
        $u = $portal->client();
        blUser($admin, '880' . substr($number, 1), $future, ['subscription_status' => 'active']);
        phoneLogin($u, $number);
        $u->submit('/account/unsubscribe', '/account/unsubscribe', []);
        $page = $u->get('/account');
        $suite->check("already cancelled at Cloud 7 counts as done ($number)", popup($page) === 'unsubscribed'
            && $u->get('/account')->has('data-bl-status="inactive"'));
    }

    $suite->section('Logout asks first');
    $o = $portal->client();
    phoneLogin($o, '01938471300');
    $o->get('/');
    $ask = $o->get('/account?confirm=logout');
    $suite->check('profile Logout opens the question over the profile', popup($ask) === 'confirm_logout' && $ask->has('data-bl-status=')
        && $ask->has('Do you want to logout?') && $ask->has('<a href="/account" class="btn btn-outline">No</a>')
        && $ask->has('<form method="POST" action="/logout">') && signedIn($o->get('/')));
    $world = $o->get('/world/robot-family');
    $suite->check('header Log out asks on the page it was pressed on', $world->has('href="/world/robot-family?confirm=logout"')
        && popup($o->get('/world/robot-family?confirm=logout')) === 'confirm_logout'
        && $o->get('/world/robot-family?confirm=logout')->has('<a href="/world/robot-family" class="btn btn-outline">No</a>'));
    $direct = $o->get('/logout');
    $suite->check('opening /logout directly asks on the home page', $direct->location() === '/?confirm=logout' && signedIn($o->get('/')));
    $suite->check('no question for a guest', popup($portal->client()->get('/?confirm=logout')) === '');
    $suite->check('Log out on the cancel page asks on the profile only',
        $o->get('/account/unsubscribe?confirm=logout')->location() === '/account?confirm=logout');
    $o->post('/logout', []);
    $suite->check('logout without the form token does nothing', signedIn($o->get('/')));
    $r = $o->submit('/account?confirm=logout', '/logout', []);
    $suite->check('Yes signs out', $r->location() === '/login' && !signedIn($o->get('/')));

    $suite->section('Sync API from SP');
    $suite->check('unknown status refused', $admin->api('PUT', "/api/users/$id", TOKEN, ['subscription_status' => 'paused'])->status === 400);
    $suite->check('status update accepted', $admin->api('PUT', "/api/users/$id", TOKEN, ['subscription_status' => 'active'])->status === 200);
    $dup = $admin->api('POST', '/api/users', TOKEN, ['email' => '8801938471300@msisdn.com', 'password' => 'x1y2z3w4',
        'phone' => '8801938471300', 'source' => 'bl']);
    $suite->check('a duplicate answers 409 with the existing id', $dup->status === 409 && ($dup->json()['id'] ?? 0) === $id, $dup->body);
    $r = $admin->api('PUT', "/api/users/$id", TOKEN, ['subscription_until' => '2026-12-12T00:00:01+06:00']);
    $row = $admin->api('GET', "/api/users/$id", TOKEN)->json() ?? [];
    $suite->check('a date with a zone is stored in site time', $r->status === 200 && ($row['subscription_until'] ?? '') === '2026-12-11 18:00:01',
        (string) ($row['subscription_until'] ?? ''));
    $suite->check('a date that is not a date is refused',
        $admin->api('PUT', "/api/users/$id", TOKEN, ['subscription_started_at' => 'next week please'])->status === 400);
    $suite->check('a new account with a bad date is refused', $admin->api('POST', '/api/users', TOKEN, ['email' => '8801938471999@msisdn.com',
        'password' => 'x1y2z3w4', 'phone' => '8801938471999', 'source' => 'bl', 'subscription_until' => 'soon'])->status === 400);
    $admin->api('PUT', "/api/users/$id", TOKEN, ['subscription_until' => $future]);
    $suite->check('a subscriber cannot lose the number', $admin->api('PUT', "/api/users/$id", TOKEN, ['phone' => ''])->status === 400
        && $admin->api('PUT', "/api/users/$id", TOKEN, ['phone' => null])->status === 400);

    $suite->section('OTP typed in Bengali digits');
    $bn = $portal->client();
    phoneLogin($bn, '01938471320');
    continueToOtp($bn);
    $r = enterOtp($bn, '১২৩৪৫');
    $verify = $sp->calls('verifyOtp');
    $lastVerify = end($verify) ?: [];
    $suite->check('Bengali digits reach SP as 12345', $r->location() === '/subscribed' && ($lastVerify['otp'] ?? '') === '12345'
        && ($lastVerify['msisdn'] ?? '') === '8801938471320', $r->location());

    $suite->section('Forms without the CSRF token do nothing');
    $x = $portal->client();
    phoneLogin($x, '01938471330');
    $sent = count($sp->calls('sendOtp'));
    $x->post('/subscribe', []);
    $suite->check('Continue', count($sp->calls('sendOtp')) === $sent);
    continueToOtp($x);
    $sent = count($sp->calls('sendOtp'));
    $checked = count($sp->calls('verifyOtp'));
    $x->post('/subscribe/otp', ['otp' => '12345']);
    $x->post('/subscribe', []);
    $suite->check('OTP and Resend', count($sp->calls('verifyOtp')) === $checked && count($sp->calls('sendOtp')) === $sent
        && !signedIn($x->get('/')));
    $y = $portal->client();
    blUser($admin, '8801938471331', $future, ['subscription_status' => 'active']);
    phoneLogin($y, '01938471331');
    $cancels = count($sp->calls('/cloud7/unsubscribe'));
    $y->post('/account/unsubscribe', []);
    $suite->check('Unsubscribe', count($sp->calls('/cloud7/unsubscribe')) === $cancels
        && $y->get('/account')->has('data-bl-status="active"'));

    $suite->section('A subscriber who changed number does not get the old number paid');
    $moved = blUser($admin, '8801938471610', $future, ['subscription_status' => 'active'])->json()['id'] ?? 0;
    $admin->api('PUT', "/api/users/$moved", TOKEN, ['phone' => '8801938471611']);
    $nw = $portal->client();
    phoneLogin($nw, '01938471610');
    continueToOtp($nw);
    $r = enterOtp($nw, '12345');
    $acc = $nw->get('/account');
    $suite->check('the payment opens an account for the old number', $r->location() === '/subscribed'
        && $acc->has('8801938471610') && !$acc->has('8801938471611'), $r->location());
    $payer = array_values(array_filter($admin->api('GET', '/api/users?search=8801938471610', TOKEN)->json() ?? [],
        static fn (array $u): bool => ($u['phone'] ?? '') === '8801938471610'))[0]['id'] ?? -1;
    $act = $admin->api('POST', '/api/users', TOKEN, ['email' => '8801938471610@msisdn.com', 'password' => 'x1y2z3w4',
        'phone' => '8801938471610', 'source' => 'bl']);
    $suite->check('SP gets the id of the account that holds the number', $act->status === 409
        && ($act->json()['id'] ?? 0) === $payer && $payer !== $moved, $act->body);

    $suite->section('Resend right when the timer ends');
    $edge = $portal->client();
    phoneLogin($edge, '01938471620');
    continueToOtp($edge);
    $db = new PDO('sqlite:' . $portal->dbPath());
    $db->prepare('UPDATE bl_otp_sends SET sent_at = :t WHERE msisdn = :m')->execute([':t' => time() - 300, ':m' => '8801938471620']);
    $sent = count($sp->calls('sendOtp'));
    $r = $edge->submit('/subscribe/otp', '/subscribe', []);
    $suite->check('Resend at 0:00 sends a new code', $r->location() === '/subscribe/otp' && count($sp->calls('sendOtp')) === $sent + 1,
        $r->location());

    $suite->section('Sync API keeps one account per number');
    $created = $admin->api('POST', '/api/users', TOKEN, ['email' => 'plus@example.test', 'password' => 'secret123', 'phone' => '+8801938471630']);
    $dup = $admin->api('POST', '/api/users', TOKEN, ['email' => '8801938471630@msisdn.com', 'password' => 'x1y2z3w4',
        'phone' => '8801938471630', 'source' => 'bl']);
    $suite->check('a BL number already stored as +880 answers 409 with that id', $dup->status === 409
        && ($dup->json()['id'] ?? 0) === ($created->json()['id'] ?? -1), $dup->body);
    $taken = $admin->api('PUT', '/api/users/' . (int) ($created->json()['id'] ?? 0), TOKEN, ['phone' => '8801938471300']);
    $suite->check('changing to a number that is taken answers 409 in JSON', $taken->status === 409 && is_array($taken->json()), $taken->body);
    $plan = $admin->api('POST', '/api/users', TOKEN, ['email' => 'arr@example.test', 'password' => 'secret123', 'subscription_plan' => ['x']]);
    $suite->check('an array as the plan is refused', $plan->status === 400, $plan->body);

    $suite->section('A number with a password account is sent to the password page');
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'owner@example.test', 'password' => 'secret123', 'phone' => '8801938471400']);
    $twin = $portal->client();
    $r = phoneLogin($twin, '01938471400');
    $page = $twin->get('/login/password');
    $suite->check('number sign-in opens the password page with the number', $r->location() === '/login/password'
        && $page->has('value="01938471400"') && $page->has('This number has an account with a password. Please log in with your password.'),
        $r->location());

    $suite->section('Password sign-in with the number in two accounts');
    blUser($admin, '8801938471888', date('Y-m-d H:i:s', time() + 86400), ['subscription_status' => 'active']);
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'partner2@example.test', 'password' => 'secret789', 'phone' => '+8801938471888']);
    $r = $portal->client()->submit('/login/password', '/login/password', ['phone' => '01938471888', 'password' => 'secret789']);
    $suite->check('the right password signs in to its account', $r->location() === '/', $r->location());
    $suite->check('the password still works', $portal->client()->submit('/login/password', '/login/password',
        ['phone' => '01938471400', 'password' => 'secret123'])->location() === '/');

    $suite->section('Payment clears the misses of the device');
    $family = $portal->client();
    phoneLogin($family, '01938471501');
    continueToOtp($family);
    enterOtp($family, '12345');
    $family->submit('/?confirm=logout', '/logout', []);
    phoneLogin($family, '01938471502');
    continueToOtp($family);
    enterOtp($family, '12345');
    $family->submit('/?confirm=logout', '/logout', []);
    $r = phoneLogin($family, '01938471503');
    $suite->check('a third family member still reaches payment', $r->location() === '/subscribe' && !$family->get('/login')->has('data-bl-popup="blocked"'), $r->location());
} finally {
    $portal->stop();
    $sp->stop();
}

$expired = new FakeSp(TOKEN);
$short = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'SP_BASE_URL' => $expired->baseUrl, 'BL_SP_SERVICE' => 'cloud7_univeome',
    'BL_DEFAULT_PID' => '1', 'BL_DEFAULT_OFFER_ID' => '99', 'BL_OTP_SECONDS' => '1']);
$expired->attach($short);
try {
    $suite->section('Expired OTP');
    $e = $short->client();
    phoneLogin($e, NEW_NUMBER);
    continueToOtp($e);
    sleep(2);
    $page = $e->get('/subscribe/otp');
    $suite->check('Resend offered once the timer is over', $page->has('data-bl-resend') && $page->has('data-bl-otp-seconds="0"'));
    $sent = count($expired->calls('sendOtp'));
    $r = $e->submit('/subscribe/otp', '/subscribe', []);
    $suite->check('Resend after the timer sends a new code', $r->location() === '/subscribe/otp' && count($expired->calls('sendOtp')) === $sent + 1);
    sleep(2);
    $r = enterOtp($e, '12345');
    $suite->check('expired code is not sent to SP', $r->location() === '/subscribe/otp' && $expired->calls('verifyOtp') === []
        && popup($e->get('/subscribe/otp')) === 'otp_expired');
} finally {
    $short->stop();
    $expired->stop();
}

$onlySp = new FakeSp(TOKEN);
$only = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'SP_BASE_URL' => $onlySp->baseUrl, 'SP_API_URL' => $onlySp->apiUrl, 'BL_SP_SERVICE' => 'cloud7_univeome',
    'BL_DEFAULT_PID' => '1', 'BL_DEFAULT_OFFER_ID' => '99']);
$onlySp->attach($only);
try {
    $admin = $only->client();
    $suite->section('Phone only: paying for a number that has a password account');
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'owner@example.test', 'password' => 'secret123', 'phone' => '8801938471400']);
    $twin = $only->client();
    $suite->check('the number goes to payment', phoneLogin($twin, '01938471400')->location() === '/subscribe');
    continueToOtp($twin);
    $r = enterOtp($twin, '12345');
    $suite->check('payment signs the person in', $r->location() === '/subscribed' && signedIn($twin->get('/')), $r->location());
    $owner = ($admin->api('GET', '/api/users?search=owner@example.test', TOKEN)->json() ?? [])[0] ?? [];
    $suite->check('the password account stays a password account with the paid time', ($owner['source'] ?? null) === null
        && !empty($owner['is_subscribed']) && ($owner['phone'] ?? '') === '8801938471400', json_encode($owner));
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'twin-local@example.test', 'password' => 'secret123', 'phone' => '01938471777']);
    $admin->api('POST', '/api/users', TOKEN, ['email' => 'twin-intl@example.test', 'password' => 'secret456', 'phone' => '8801938471777']);
    $tw = $only->client();
    phoneLogin($tw, '01938471777');
    continueToOtp($tw);
    $r = enterOtp($tw, '12345');
    $twins = array_column($admin->api('GET', '/api/users?search=1938471777', TOKEN)->json() ?? [], null, 'email');
    $suite->check('a number stored twice pays into the account with the exact number', $r->location() === '/subscribed'
        && !empty($twins['twin-intl@example.test']['is_subscribed']) && empty($twins['twin-local@example.test']['is_subscribed']),
        $r->location());

    $suite->section('Phone only: the paid password account signs in by number');
    $back = $only->client();
    $r = phoneLogin($back, '01938471400');
    $acc = $back->get('/account');
    $suite->check('number sign-in finds the password account', $r->location() === '/' && signedIn($back->get('/')), $r->location());
    $suite->check('it has the profile with Unsubscribe', $acc->has('data-bl-status="active"') && $acc->has('href="/account/unsubscribe"'));
    $back->submit('/account/unsubscribe', '/account/unsubscribe', []);
    $suite->check('and can cancel', popup($back->get('/account')) === 'unsubscribed');
} finally {
    $only->stop();
}

$noPay = new PortalInstance($root, ['API_ADMIN_TOKEN' => TOKEN, 'SP_BASE_URL' => $onlySp->baseUrl, 'SP_API_URL' => $onlySp->apiUrl,
    'BL_SP_SERVICE' => 'cloud7_univeome']);
$onlySp->attach($noPay);
try {
    $suite->section('Cancelling needs only the SP addresses and the service');
    $admin = $noPay->client();
    blUser($admin, '8801938471640', date('Y-m-d H:i:s', time() + 86400), ['subscription_status' => 'active']);
    $c = $noPay->client();
    phoneLogin($c, '01938471640');
    $c->submit('/account/unsubscribe', '/account/unsubscribe', []);
    $suite->check('unsubscribe works without PID and offer', popup($c->get('/account')) === 'unsubscribed');
} finally {
    $noPay->stop();
    $onlySp->stop();
}

exit($suite->finish());
