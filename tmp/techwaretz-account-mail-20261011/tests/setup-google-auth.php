<?php
declare(strict_types=1);
require __DIR__.'/../setup-google-auth.php';

$checks = 0;
function oauth_setup_check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
    echo 'PASS: '.$label."\n";
}
function oauth_setup_reject(callable $action, string $label): void {
    try { $action(); }
    catch (TwGoogleSetupException $e) {
        oauth_setup_check(!str_contains($e->getMessage(), 'GOCSPX-') && !str_contains($e->getMessage(), 'synthetic-preserved'), $label);
        return;
    }
    throw new RuntimeException($label);
}

// Keep the isolated fixture on the workspace volume: managed Windows Temp can
// deny rename-over-existing even when ordinary reads/writes are permitted.
$fixture = __DIR__.DIRECTORY_SEPARATOR.'.oauth-setup-fixture-'.bin2hex(random_bytes(10));
$storage = $fixture.DIRECTORY_SEPARATOR.'storage';
if (!mkdir($storage, 0700, true)) throw new RuntimeException('Could not create isolated fixture');
$configPath = $storage.DIRECTORY_SEPARATOR.'config.php';
$keyPath = $storage.DIRECTORY_SEPARATOR.'synthetic-oauth.json';
$badPath = $storage.DIRECTORY_SEPARATOR.'bad.json';
$client = [
    'web' => [
        'client_id' => '12345-fixture.apps.googleusercontent.com',
        'client_secret' => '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d-tests',
        'redirect_uris' => [TW_GOOGLE_SETUP_LOCAL_REDIRECT, 'https://example.test/techwaretz/google-auth.php'],
    ],
];
$original = [
    'smtp_password' => "synthetic-preserved-'quoted'\\path\nvalue",
    'google_sheet_id' => 'synthetic-preserved-sheet',
    'nested' => ['enabled' => true, 'nil' => null, 10 => ['float' => 1.25]],
    'google_oauth_client_id' => '', 'google_oauth_client_secret' => '',
    'google_oauth_redirect_uri' => TW_GOOGLE_SETUP_LOCAL_REDIRECT,
];
$writeConfig = static function(array $config) use ($configPath): void {
    file_put_contents($configPath, '<?php return '.var_export($config, true).';');
};
$writeBad = static function(mixed $document) use ($badPath): void {
    file_put_contents($badPath, json_encode($document, JSON_THROW_ON_ERROR));
};
$envKeys = ['TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID', 'TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET', 'TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI'];
$priorEnv = [];
foreach ($envKeys as $key) { $priorEnv[$key] = getenv($key); putenv($key); }
try {
    file_put_contents($storage.DIRECTORY_SEPARATOR.'.htaccess', "Require all denied\n");
    file_put_contents($keyPath, json_encode($client, JSON_THROW_ON_ERROR));
    $writeConfig($original);
    oauth_setup_check(tw_google_setup_absolute_path('C:\\xampp\\htdocs\\fixture.json'), 'absolute Windows backslash path accepted');
    oauth_setup_check(tw_google_setup_absolute_path('C:/xampp/htdocs/fixture.json'), 'absolute Windows slash path accepted');
    foreach (['fixture.json', 'C:fixture.json', 'file:///fixture.json', "C:/fixture\0.json"] as $path) {
        oauth_setup_check(!tw_google_setup_absolute_path($path), 'relative or wrapper credential path rejected');
    }
    foreach (['https://example.test/techwaretz/google-auth.php', TW_GOOGLE_SETUP_LOCAL_REDIRECT, 'http://127.0.0.1:8094/google-auth.php', 'http://[::1]/google-auth.php'] as $uri) {
        oauth_setup_check(tw_google_setup_valid_redirect($uri), 'valid HTTPS or local loopback callback accepted');
    }
    foreach (['http://example.test/google-auth.php', 'https://example.test/other.php', 'https://user:pass@example.test/google-auth.php', 'https://example.test/google-auth.php?next=bad', 'https://example.test/google-auth.php#bad', "https://example.test/\ngoogle-auth.php", 'https:///google-auth.php'] as $uri) {
        oauth_setup_check(!tw_google_setup_valid_redirect($uri), 'unsafe or wrong callback rejected');
    }
    $imported = tw_google_setup_web_client($keyPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT);
    oauth_setup_check($imported['google_oauth_client_id'] === $client['web']['client_id'] && $imported['google_oauth_client_secret'] === $client['web']['client_secret'], 'Web OAuth credentials imported in memory');
    oauth_setup_reject(fn() => tw_google_setup_web_client('relative.json', TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'relative OAuth JSON rejected without diagnostic data');
    oauth_setup_reject(fn() => tw_google_setup_web_client($fixture.DIRECTORY_SEPARATOR.'missing.json', TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'missing OAuth JSON rejected');
    oauth_setup_reject(fn() => tw_google_setup_web_client($keyPath, 'https://unregistered.test/google-auth.php'), 'callback requires exact registration in JSON');
    file_put_contents($badPath, '{invalid-json');
    oauth_setup_reject(fn() => tw_google_setup_web_client($badPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'malformed OAuth JSON rejected safely');
    foreach ([['type' => 'service_account'], ['installed' => $client['web']], ['web' => ['client_id' => 'invalid']]] as $document) {
        $writeBad($document);
        oauth_setup_reject(fn() => tw_google_setup_web_client($badPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'wrong credential schema rejected');
    }
    foreach (['short', "GOCSPX-synthetic-secret\nunsafe", str_repeat('a', 2049)] as $secret) {
        $document = $client; $document['web']['client_secret'] = $secret; $writeBad($document);
        oauth_setup_reject(fn() => tw_google_setup_web_client($badPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'invalid secret rejected without echoing it');
    }
    $document = $client; $document['web']['client_id'] = 'fixture.evil.test'; $writeBad($document);
    oauth_setup_reject(fn() => tw_google_setup_web_client($badPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'non-Google client ID rejected');
    $document = $client; $document['web']['redirect_uris'] = ['named' => TW_GOOGLE_SETUP_LOCAL_REDIRECT]; $writeBad($document);
    oauth_setup_reject(fn() => tw_google_setup_web_client($badPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'non-list callback registration rejected');
    file_put_contents($badPath, str_repeat('x', 65537));
    oauth_setup_reject(fn() => tw_google_setup_web_client($badPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT), 'oversized OAuth JSON rejected');

    $inputHash = hash_file('sha256', $keyPath);
    ob_start(); tw_google_setup_configure($configPath, $keyPath); $output = ob_get_clean();
    oauth_setup_check($output === '', 'configure emits no credentials or other output');
    oauth_setup_check(tw_google_setup_read_config($configPath) === array_replace($original, $imported), 'atomic import preserves every unrelated configuration value');
    oauth_setup_check(hash_file('sha256', $keyPath) === $inputHash, 'source OAuth JSON is retained unmodified');
    oauth_setup_check(count(glob($storage.DIRECTORY_SEPARATOR.'.google-oauth-config-*') ?: []) === 0, 'temporary credential file removed after successful replacement');
    $before = hash_file('sha256', $configPath);
    $status = tw_google_setup_status(tw_google_setup_settings(tw_google_setup_read_config($configPath)));
    oauth_setup_check($status === ['client_id_valid' => true, 'client_secret_valid' => true, 'redirect_uri_valid' => true, 'oauth_environment_override' => false], 'status exposes only readiness booleans');
    oauth_setup_check(hash_file('sha256', $configPath) === $before, 'status never changes configuration');
    putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET=');
    $overrideStatus = tw_google_setup_status(tw_google_setup_settings(tw_google_setup_read_config($configPath)));
    oauth_setup_check(!$overrideStatus['client_secret_valid'] && $overrideStatus['oauth_environment_override'], 'empty environment override takes precedence and is reported');
    putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET');

    $writeConfig(['smtp_password' => 'synthetic-preserved', 'google_oauth_redirect_uri' => 'https://unregistered.test/google-auth.php']);
    $before = hash_file('sha256', $configPath);
    oauth_setup_reject(fn() => tw_google_setup_configure($configPath, $keyPath), 'wrong configured callback prevents import');
    oauth_setup_check(hash_file('sha256', $configPath) === $before, 'failed validation retains original configuration');
    tw_google_setup_configure($configPath, $keyPath, TW_GOOGLE_SETUP_LOCAL_REDIRECT);
    oauth_setup_check(tw_google_setup_read_config($configPath)['google_oauth_redirect_uri'] === TW_GOOGLE_SETUP_LOCAL_REDIRECT, 'explicit registered callback supports app relocation');
    oauth_setup_reject(fn() => tw_google_setup_configure($configPath, $keyPath, 'https://unregistered.test/google-auth.php'), 'explicit callback still requires exact JSON registration');
    $writeConfig(['smtp_password' => 'synthetic-preserved']);
    tw_google_setup_configure($configPath, $keyPath);
    oauth_setup_check(tw_google_setup_read_config($configPath)['google_oauth_redirect_uri'] === TW_GOOGLE_SETUP_LOCAL_REDIRECT, 'missing callback uses this app exact local callback');
    $writeConfig($original);
    $lock = fopen($storage.DIRECTORY_SEPARATOR.'.google-oauth-setup.lock', 'c+b');
    if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Could not create lock fixture');
    try { oauth_setup_reject(fn() => tw_google_setup_configure($configPath, $keyPath), 'concurrent helper lock prevents overwrite'); }
    finally { flock($lock, LOCK_UN); fclose($lock); }
    file_put_contents($storage.DIRECTORY_SEPARATOR.'.htaccess', '# protection removed');
    oauth_setup_reject(fn() => tw_google_setup_configure($configPath, $keyPath), 'unprotected storage prevents secret import');
    file_put_contents($storage.DIRECTORY_SEPARATOR.'.htaccess', "Require all denied\n");
    file_put_contents($configPath, '<?php return ["unsupported" => new stdClass()];');
    oauth_setup_reject(fn() => tw_google_setup_configure($configPath, $keyPath), 'unsupported config values prevent lossy export');
    file_put_contents($configPath, '<?php echo "synthetic-preserved-output"; return [];');
    ob_start(); tw_google_setup_read_config($configPath); $readOutput = ob_get_clean();
    oauth_setup_check($readOutput === '', 'incidental trusted config output is suppressed');
    file_put_contents($configPath, '<?php throw new RuntimeException("GOCSPX-synthetic-error");');
    oauth_setup_reject(fn() => tw_google_setup_read_config($configPath), 'trusted config exceptions are sanitized');
    $changed = '<?php return ["changed" => true];';
    file_put_contents($configPath, '<?php file_put_contents(__FILE__, '.var_export($changed, true).'); return [];');
    oauth_setup_reject(fn() => tw_google_setup_configure($configPath, $keyPath), 'config changed during read is not overwritten');
    oauth_setup_check(file_get_contents($configPath) === $changed, 'concurrent config update is retained');
    oauth_setup_check(count(glob($storage.DIRECTORY_SEPARATOR.'.google-oauth-config-*') ?: []) === 0, 'failed import removes protected temporary credential file');
    oauth_setup_reject(fn() => tw_google_setup_main(['setup-google-auth.php', '--configure']), 'invalid command arguments fail before config access');
    ob_start(); $helpResult = tw_google_setup_main(['setup-google-auth.php', '--help']); $help = ob_get_clean();
    oauth_setup_check($helpResult === 0 && !str_contains($help, 'GOCSPX-'), 'help is safe and needs no configuration');
    oauth_setup_check(!function_exists('tw_db') && !function_exists('tw_google_login_http') && !class_exists('PHPMailer\\PHPMailer\\PHPMailer', false), 'isolated utility never loads database, email or network bootstrap');
    echo 'Completed '.$checks." isolated OAuth setup checks.\n";
} finally {
    foreach ($priorEnv as $key => $value) putenv($value === false ? $key : $key.'='.$value);
    foreach (glob($storage.DIRECTORY_SEPARATOR.'*') ?: [] as $path) if (is_file($path)) unlink($path);
    foreach (glob($storage.DIRECTORY_SEPARATOR.'.*') ?: [] as $path) if (is_file($path)) unlink($path);
    rmdir($storage); rmdir($fixture);
}
