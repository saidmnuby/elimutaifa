<?php
declare(strict_types=1);

// Synthetic fixtures only: no live configuration, files, SMTP or Google requests.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('TECHWARETZ_DB_DSN=sqlite::memory:');
putenv('TECHWARETZ_DB_USER=');
putenv('TECHWARETZ_DB_PASSWORD=');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID=fixture.apps.googleusercontent.com');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET=synthetic-secret');
putenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI=http://localhost/elimutaifa/output/techwaretz/google-auth.php');
require __DIR__.'/../includes/google-auth.php';

$checks = 0;
function google_check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
}
function google_reject(callable $operation, string $label): TwGoogleAuthException {
    try { $operation(); }
    catch (TwGoogleAuthException $error) {
        google_check((bool)preg_match('/^[a-z][a-z0-9_]*$/D', $error->reason), $label.' has a safe reason');
        google_check(!str_contains($error->getMessage(), 'synthetic-secret') && !str_contains($error->getMessage(), 'fixture-access-token'), $label.' hides provider secrets');
        return $error;
    }
    throw new RuntimeException($label.' was accepted');
}
function google_query(string $url): array {
    $query = [];
    parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
    return $query;
}
function google_user(PDO $db, int $id): array {
    $query = $db->prepare('SELECT * FROM tw_users WHERE id=?');
    $query->execute([$id]);
    return $query->fetch() ?: [];
}
function google_profile_mock(array $profile, array &$calls): Closure {
    return static function(string $url, ?array $body, string $token) use ($profile, &$calls): array {
        $calls[] = [$url, $body, $token];
        if ($body !== null) return ['access_token' => 'fixture-access-token', 'token_type' => 'Bearer', 'expires_in' => 3600, 'id_token' => 'deliberately.not.a.valid.jwt'];
        return $profile;
    };
}

google_check(tw_google_oauth_ready(), 'synthetic OAuth configuration is available');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET=');
google_check(!tw_google_oauth_ready(), 'missing client secret disables OAuth');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET=synthetic-secret');

$redirect = (string)getenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI');
foreach (['http://public.example.invalid/google-auth.php', 'https://user:password@example.invalid/google-auth.php', 'https://example.invalid/google-auth.php?next=external', 'https://example.invalid/google-auth.php#fragment', 'https://example.invalid/another-page.php'] as $invalidRedirect) {
    putenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI='.$invalidRedirect);
    google_check(!tw_google_oauth_ready(), 'OAuth refuses an unsafe or malformed configured redirect');
}
putenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI='.$redirect);
$serverBefore = $_SERVER;
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
unset($_SERVER['HTTPS']);
google_check(tw_google_request_origin_ok(), 'configured localhost origin accepts direct loopback requests');
$_SERVER['HTTP_HOST'] = 'localhost:80';
google_check(tw_google_request_origin_ok(), 'explicit default origin port is accepted');
foreach (['attacker.invalid', 'localhost:8080', 'localhost/extra', 'localhost?query=1', "localhost\r\nInjected: value"] as $wrongHost) {
    $_SERVER['HTTP_HOST'] = $wrongHost;
    google_check(!tw_google_request_origin_ok(), 'mismatched or malformed Host cannot start Google login');
}
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '127.0.0.1';
google_check(!tw_google_request_origin_ok(), 'forwarded loopback cannot enable local HTTP OAuth');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTPS'] = 'on';
google_check(!tw_google_request_origin_ok(), 'origin scheme must match the configured redirect');
$_SERVER = $serverBefore;

$now = 1800000000;
$session = [];
$url = tw_google_begin_flow($session, 'login', false, 'order', $now);
$flow = $session['google_oauth'];
$query = google_query($url);
google_check(parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === 'accounts.google.com', 'authorization uses the Google HTTPS origin');
google_check(($query['client_id'] ?? '') === 'fixture.apps.googleusercontent.com' && ($query['response_type'] ?? '') === 'code', 'authorization requests a code for the configured web client');
google_check(($query['redirect_uri'] ?? '') === getenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI'), 'authorization uses the configured redirect');
$scopes = preg_split('/\s+/', (string)($query['scope'] ?? ''));
google_check(in_array('openid', $scopes, true) && in_array('email', $scopes, true) && in_array('profile', $scopes, true), 'authorization requests identity scopes');
google_check(is_string($flow['state'] ?? null) && strlen($flow['state']) >= 43 && ($query['state'] ?? '') === $flow['state'], 'state has sufficient random material and is bound to the browser session');
google_check(is_string($flow['verifier'] ?? null) && strlen($flow['verifier']) >= 43 && strlen($flow['verifier']) <= 128, 'PKCE verifier has an accepted length');
$challenge = rtrim(strtr(base64_encode(hash('sha256', $flow['verifier'], true)), '+/', '-_'), '=');
google_check(($query['code_challenge_method'] ?? '') === 'S256' && ($query['code_challenge'] ?? '') === $challenge, 'authorization challenge is SHA256 of the private verifier');
google_check(!str_contains($url, 'synthetic-secret') && !str_contains($url, $flow['verifier']), 'authorization URL contains neither client secret nor PKCE verifier');
google_check(($flow['mode'] ?? '') === 'login' && ($flow['consent'] ?? null) === false && ($flow['next'] ?? '') === 'order' && ($flow['created_at'] ?? null) === $now, 'flow preserves explicit login intent, consent and creation time');
$consumed = tw_google_take_flow($session, $flow['state'], $now + 1);
google_check($consumed === $flow && !isset($session['google_oauth']), 'successful callback consumes its complete flow exactly once');
google_reject(fn() => tw_google_take_flow($session, $flow['state'], $now + 2), 'callback replay');

$session = [];
google_reject(function() use (&$session, $now) { tw_google_begin_flow($session, 'register', false, '', $now); }, 'Google signup without prior consent');
google_check(!isset($session['google_oauth']), 'signup without consent issues no Google authorization flow');
google_reject(function() use (&$session, $now) { tw_google_begin_flow($session, 'administrator', true, '', $now); }, 'unknown authorization mode');
tw_google_begin_flow($session, 'register', true, 'https://attacker.invalid/', $now);
$registerFlow = $session['google_oauth'];
google_check($registerFlow['mode'] === 'register' && $registerFlow['consent'] === true && $registerFlow['next'] === '', 'registration records consent and strips an external return destination');
$firstState = $registerFlow['state'];
$firstVerifier = $registerFlow['verifier'];
tw_google_begin_flow($session, 'login', false, '', $now);
google_check($session['google_oauth']['state'] !== $firstState && $session['google_oauth']['verifier'] !== $firstVerifier, 'a new flow has fresh state and verifier');
google_reject(function() use (&$session, $firstState, $now) { tw_google_take_flow($session, $firstState, $now); }, 'superseded authorization state');
tw_google_begin_flow($session, 'login', false, '', $now);
google_reject(function() use (&$session, $now) { tw_google_take_flow($session, 'incorrect-state', $now); }, 'wrong callback state');
tw_google_begin_flow($session, 'login', false, '', $now);
$expiredState = $session['google_oauth']['state'];
google_reject(function() use (&$session, $expiredState, $now) { tw_google_take_flow($session, $expiredState, $now + 86400); }, 'expired callback state');
google_check(!isset($session['google_oauth']), 'expired flow cannot be reused');
tw_google_begin_flow($session, 'login', false, '', $now);
$futureState = $session['google_oauth']['state'];
google_reject(function() use (&$session, $futureState, $now) { tw_google_take_flow($session, $futureState, $now - 1); }, 'future-dated callback state');
foreach (['verifier' => 'short', 'mode' => 'administrator', 'next' => 'https://attacker.invalid/', 'consent' => 'yes', 'created_at' => (string)$now] as $field => $invalidValue) {
    tw_google_begin_flow($session, 'login', false, '', $now);
    $state = $session['google_oauth']['state'];
    $session['google_oauth'][$field] = $invalidValue;
    google_reject(function() use (&$session, $state, $now) { tw_google_take_flow($session, $state, $now); }, 'malformed stored flow');
}
$signedInSession = ['user_id' => 1];
google_reject(function() use (&$signedInSession, $now) { tw_google_begin_flow($signedInSession, 'login', false, '', $now); }, 'Google login replacing an active customer session');

$profile = ['sub' => 'fixture-google-subject', 'email' => 'google-fixture@example.invalid', 'email_verified' => true, 'name' => 'Google fixture'];
$calls = [];
$verified = tw_google_profile_for_code('fixture-code', $flow, google_profile_mock($profile, $calls));
google_check(($verified['sub'] ?? '') === $profile['sub'] && ($verified['email'] ?? '') === $profile['email'], 'server userinfo supplies the trusted Google subject and email');
google_check(count($calls) === 2, 'code exchange and server userinfo are the only provider requests');
google_check($calls[0][0] === 'https://oauth2.googleapis.com/token' && $calls[0][1] !== null && $calls[0][2] === '', 'code exchange POSTs only to the Google token endpoint');
$tokenBody = $calls[0][1];
google_check(($tokenBody['grant_type'] ?? '') === 'authorization_code' && ($tokenBody['code'] ?? '') === 'fixture-code', 'code exchange carries the authorization code and expected grant');
google_check(($tokenBody['client_id'] ?? '') === 'fixture.apps.googleusercontent.com' && ($tokenBody['client_secret'] ?? '') === 'synthetic-secret' && ($tokenBody['code_verifier'] ?? '') === $flow['verifier'], 'token exchange is bound to the web client and PKCE verifier');
google_check(($tokenBody['redirect_uri'] ?? '') === getenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI'), 'token exchange uses exactly the configured redirect');
$userinfoHost = parse_url($calls[1][0], PHP_URL_HOST);
google_check(parse_url($calls[1][0], PHP_URL_SCHEME) === 'https' && in_array($userinfoHost, ['openidconnect.googleapis.com', 'www.googleapis.com'], true) && $calls[1][1] === null && $calls[1][2] === 'fixture-access-token', 'userinfo uses a Google HTTPS endpoint and the exchanged bearer token');
google_check(!array_key_exists('id_token', $verified) && !array_key_exists('access_token', $verified), 'unverified ID tokens and access tokens are not included in customer identity data');

foreach ([false, null, 'false', 'true', 1] as $notVerified) {
    $badProfile = array_replace($profile, ['email_verified' => $notVerified]);
    $calls = [];
    google_reject(fn() => tw_google_profile_for_code('fixture-code', $flow, google_profile_mock($badProfile, $calls)), 'unverified or nonboolean email claim');
}
foreach ([['sub' => ''], ['email' => 'invalid-email'], ['email' => ''], ['sub' => str_repeat('s', 256)]] as $invalid) {
    $badProfile = array_replace($profile, $invalid);
    $calls = [];
    google_reject(fn() => tw_google_profile_for_code('fixture-code', $flow, google_profile_mock($badProfile, $calls)), 'invalid userinfo identity');
}
$missingSub = $profile;
unset($missingSub['sub']);
$calls = [];
google_reject(fn() => tw_google_profile_for_code('fixture-code', $flow, google_profile_mock($missingSub, $calls)), 'missing Google subject');
google_reject(fn() => tw_google_profile_for_code('fixture-code', $flow, static fn() => ['token_type' => 'Bearer']), 'missing access token');
google_reject(fn() => tw_google_profile_for_code('fixture-code', $flow, static function() { throw new RuntimeException('synthetic-secret fixture-access-token'); }), 'provider transport failure');

$db = tw_db();
google_check($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' && (int)$db->query('SELECT COUNT(*) FROM tw_users')->fetchColumn() === 0, 'all customer tests use a fresh in-memory database');
$password = 'synthetic-local-password';
$localHash = password_hash($password, PASSWORD_DEFAULT);
$db->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)')->execute(['Local fixture', 'local-fixture@example.invalid', $localHash, gmdate('c')]);
$localId = (int)$db->lastInsertId();
$localBefore = google_user($db, $localId);
$db->prepare('INSERT INTO tw_email_verification(user_id,code_hash,expires_at,attempts,verified_at) VALUES(?,?,?,?,?)')->execute([$localId, null, 0, 0, '2026-01-01T00:00:00+00:00']);
$localOtpBefore = $db->query('SELECT * FROM tw_email_verification')->fetchAll();
$db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,?,?,?,?,?,?)')->execute(['FIXTURE-LOCAL-ORDER', str_repeat('a', 64), $localId, gmdate('c'), gmdate('c'), 'received', 'fixture', '{}']);

google_check(tw_password_matches($password, $localBefore), 'local password authentication remains valid');
google_check(!tw_password_matches('wrong-password', $localBefore) && !tw_password_matches($password, null), 'wrong passwords and missing accounts are rejected safely');
google_check(!tw_password_matches($password, ['password_hash' => '!google-only']) && !tw_password_matches($password, []), 'Google-only sentinel and missing hashes cannot authenticate with a password');
google_reject(fn() => tw_google_customer($profile, 'login', false), 'Google login for an unregistered identity');
google_reject(fn() => tw_google_customer($profile, 'register', false), 'Google account creation without consent');
google_check((int)$db->query('SELECT COUNT(*) FROM tw_users')->fetchColumn() === 1, 'rejected Google sign-ins create no customers');
$collision = array_replace($profile, ['email' => 'local-fixture@example.invalid', 'sub' => 'fixture-collision']);
google_reject(fn() => tw_google_customer($collision, 'register', true), 'Google email collision with a local account');
google_check(google_user($db, $localId) === $localBefore && $db->query('SELECT * FROM tw_email_verification')->fetchAll() === $localOtpBefore, 'email collision leaves local account and OTP state unchanged');
google_check((int)$db->query('SELECT COUNT(*) FROM tw_google_identities')->fetchColumn() === 0 && (int)$db->query('SELECT user_id FROM tw_orders')->fetchColumn() === $localId, 'email collision neither links an identity nor transfers order ownership');

$googleId = tw_google_customer($profile, 'register', true);
$googleBefore = google_user($db, $googleId);
google_check($googleId > 0 && $googleId !== $localId && $googleBefore['password_hash'] === '!google-only', 'consented registration creates a separate Google-only customer');
$identity = $db->query('SELECT google_sub,user_id FROM tw_google_identities')->fetch();
google_check($identity['google_sub'] === $profile['sub'] && (int)$identity['user_id'] === $googleId, 'Google subject is explicitly mapped to its customer ID');
$query = $db->prepare('SELECT verified_at FROM tw_email_verification WHERE user_id=?');
$query->execute([$googleId]);
google_check(!$query->fetchColumn(), 'Google registration does not bypass the existing email OTP requirement');
google_check((int)$db->query('SELECT COUNT(*) FROM tw_jobs')->fetchColumn() === 0, 'Google registration queues no order notifications');
$changedProfile = array_replace($profile, ['name' => 'Changed upstream name', 'email' => 'local-fixture@example.invalid']);
google_check(tw_google_customer($changedProfile, 'login', false) === $googleId, 'existing Google login is resolved by subject rather than changed email');
google_check(google_user($db, $googleId) === $googleBefore && google_user($db, $localId) === $localBefore, 'existing Google login silently changes neither customer profile');
google_check(tw_google_customer($profile, 'register', true) === $googleId && (int)$db->query('SELECT COUNT(*) FROM tw_users')->fetchColumn() === 2, 'repeated consented registration does not duplicate an existing subject');
google_check(tw_google_customer($profile,'register',false)===$googleId,'a linked identity signs in from the register tab without repeating consent');
$otherSubject = array_replace($profile, ['sub' => 'fixture-different-subject']);
google_reject(fn() => tw_google_customer($otherSubject, 'register', true), 'a different Google subject with the same email');

// Force an identity-write failure to prove account creation is atomic.
$db->exec("CREATE TRIGGER fixture_google_identity_failure BEFORE INSERT ON tw_google_identities BEGIN SELECT RAISE(ABORT, 'synthetic identity write failure'); END");
$rollbackProfile = array_replace($profile, ['sub' => 'fixture-rollback-subject', 'email' => 'rollback-fixture@example.invalid']);
try { tw_google_customer($rollbackProfile, 'register', true); throw new LogicException('identity write failure was accepted'); }
catch (Throwable $error) { google_check(!$error instanceof LogicException, 'identity write failure is rejected'); }
google_check(!$db->inTransaction() && (int)$db->query('SELECT COUNT(*) FROM tw_users')->fetchColumn() === 2 && (int)$db->query('SELECT COUNT(*) FROM tw_google_identities')->fetchColumn() === 1, 'failed identity write rolls back account creation and ends its transaction');
google_check(google_user($db, $localId) === $localBefore && google_user($db, $googleId) === $googleBefore && $db->query('SELECT * FROM tw_email_verification WHERE user_id='.$localId)->fetchAll() === $localOtpBefore, 'rollback preserves existing users and OTP state');
$db->exec('DROP TRIGGER fixture_google_identity_failure');

foreach ([['mode' => 'login', 'next' => 'order'], ['mode' => 'register', 'next' => ''], ['mode' => 'unknown', 'next' => '//attacker.invalid/path']] as $destinationFlow) {
    $destination = tw_google_local_destination($destinationFlow);
    $destinationQuery = google_query($destination);
    google_check(parse_url($destination, PHP_URL_SCHEME) === null && parse_url($destination, PHP_URL_HOST) === null && parse_url($destination, PHP_URL_PATH) === 'account.php', 'callback destination remains the fixed local account page');
    google_check(in_array($destinationQuery['mode'] ?? 'login', ['login', 'register'], true) && in_array($destinationQuery['next'] ?? '', ['', 'order'], true), 'callback destination includes only allowed mode and continuation values');
    if ($destinationFlow['next'] === 'order') google_check(($destinationQuery['next'] ?? '') === 'order', 'the order continuation survives callback errors');
}
$destination = tw_google_local_destination(['mode' => 'login', 'next' => 'https://attacker.invalid/'], 'https://attacker.invalid/?fixture-access-token');
google_check(!str_contains($destination, 'attacker') && !str_contains($destination, 'fixture-access-token'), 'callback errors are sanitized to safe enum values');
google_check((int)$db->query('SELECT COUNT(*) FROM tw_orders')->fetchColumn() === 1 && (int)$db->query('SELECT user_id FROM tw_orders')->fetchColumn() === $localId, 'all OAuth operations preserve existing order ownership');
google_check(count(array_filter(get_included_files(), static fn(string $file): bool => str_ends_with(str_replace('\\', '/', $file), '/storage/config.php'))) === 0, 'tests never load live private configuration');

echo 'PASS: '.$checks." isolated Google OAuth, PKCE, state, identity, password, consent, ownership and rollback checks. No network, email or live database used.\n";
