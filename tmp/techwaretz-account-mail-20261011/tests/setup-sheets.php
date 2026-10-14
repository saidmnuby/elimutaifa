<?php
declare(strict_types=1);
require __DIR__.'/../setup-sheets.php';

function setup_check(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException($label);
    echo 'PASS: '.$label."\n";
}
function setup_reject(callable $operation, string $label): void {
    try { $operation(); }
    catch (TwSheetsSetupException $e) { setup_check(!str_contains($e->getMessage(), 'BEGIN PRIVATE KEY'), $label); return; }
    throw new RuntimeException($label);
}

setup_check(tw_setup_absolute_path('C:\\xampp\\htdocs\\fixture.json'), 'Windows drive path with backslashes accepted');
setup_check(tw_setup_absolute_path('C:/xampp/htdocs/fixture.json'), 'Windows drive path with slashes accepted');
setup_check(!tw_setup_absolute_path('C:fixture.json'), 'Windows drive-relative path rejected');

$fixture = sys_get_temp_dir().DIRECTORY_SEPARATOR.'techwaretz-sheets-'.bin2hex(random_bytes(10));
if (!mkdir($fixture, 0700)) throw new RuntimeException('Could not create isolated fixture');
try {
    $opensslOptions = [];
    $bundledConfig = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
    if (is_file($bundledConfig)) $opensslOptions['config'] = $bundledConfig;
    $private = openssl_pkey_new($opensslOptions + ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    if ($private === false || !openssl_pkey_export($private, $pem, null, $opensslOptions)) throw new RuntimeException('Could not generate synthetic key');
    $key = ['type' => 'service_account', 'client_email' => 'fixture@example.iam.gserviceaccount.com', 'private_key' => $pem];
    $keyPath = $fixture.DIRECTORY_SEPARATOR.'fixture.json';
    file_put_contents($keyPath, json_encode($key, JSON_THROW_ON_ERROR));
    setup_check(tw_setup_service_account($keyPath) === realpath($keyPath), 'valid synthetic RSA service-account key accepted');
    setup_reject(fn() => tw_setup_service_account('fixture.json'), 'relative credential path rejected');
    setup_reject(fn() => tw_setup_service_account('file://'.$keyPath), 'PHP stream wrapper rejected');
    setup_reject(fn() => tw_setup_service_account($fixture.DIRECTORY_SEPARATOR.'missing.json'), 'missing credential file rejected');
    $badPath = $fixture.DIRECTORY_SEPARATOR.'bad.json';
    file_put_contents($badPath, '{invalid');
    setup_reject(fn() => tw_setup_service_account($badPath), 'malformed JSON rejected without secret output');
    file_put_contents($badPath, json_encode(['type' => 'authorized_user', 'client_email' => $key['client_email'], 'private_key' => $pem]));
    setup_reject(fn() => tw_setup_service_account($badPath), 'non-service-account credential rejected');
    file_put_contents($badPath, json_encode(array_replace($key, ['private_key' => 'invalid'])));
    setup_reject(fn() => tw_setup_service_account($badPath), 'invalid private key rejected');
    $ec = openssl_pkey_new($opensslOptions + ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    if ($ec === false || !openssl_pkey_export($ec, $ecPem, null, $opensslOptions)) throw new RuntimeException('Could not generate EC fixture');
    file_put_contents($badPath, json_encode(array_replace($key, ['private_key' => $ecPem])));
    setup_reject(fn() => tw_setup_service_account($badPath), 'non-RSA private key rejected');
    file_put_contents($badPath, str_repeat('x', 65537));
    setup_reject(fn() => tw_setup_service_account($badPath), 'oversized credential file rejected');

    $configPath = $fixture.DIRECTORY_SEPARATOR.'config.php';
    $original = ['smtp_password' => 'synthetic-preserved-value', 'google_sheet_id' => 'fixture_sheet', 'google_sheet_tab' => 'Orders', 'nested' => ['enabled' => true]];
    file_put_contents($configPath, '<?php return '.var_export($original, true).';');
    $keyHash = hash_file('sha256', $keyPath);
    tw_setup_configure_sheets($configPath, $keyPath);
    $saved = tw_setup_read_config($configPath);
    setup_check($saved === $original + ['google_service_account_file' => realpath($keyPath)], 'configure preserves all existing settings and saves only key path');
    setup_check(hash_file('sha256', $keyPath) === $keyHash, 'configure never overwrites or copies key');
    setup_check(count(glob($fixture.DIRECTORY_SEPARATOR.'.sheets-config-*') ?: []) === 0, 'protected recovery backup removed after success');
    $before = hash_file('sha256', $configPath);
    $settings = ['google_service_account_file' => $keyPath, 'google_sheet_id' => 'fixture_sheet', 'google_sheet_tab' => 'Orders'];
    $status = tw_setup_sheets_status($settings);
    setup_check($status['credential_file_valid'] && $status['spreadsheet_id_valid'] && $status['sheet_tab_configured'], 'status validates local credentials without transport or database');
    setup_check(hash_file('sha256', $configPath) === $before, 'status leaves fixture configuration unchanged');
    $missing = tw_setup_sheets_status(array_replace($settings, ['google_service_account_file' => '']));
    setup_check(!$missing['credential_file_valid'] && !$missing['credential_file_configured'], 'missing credentials reported without failure or mutation');

    $calls = [];
    $http = function(string $url, ?array $body, string $token, bool $form, string $method) use (&$calls): array {
        $calls[] = [$url, $body, $token, $form, $method];
        return ['sheets' => [['properties' => ['title' => 'Orders']]]];
    };
    setup_check(tw_setup_check_sheets_access($settings, 'synthetic-token', $http), 'access check identifies configured tab using mocked metadata');
    setup_check(count($calls) === 1 && $calls[0][1] === null && $calls[0][4] === 'GET' && !str_contains($calls[0][0], '/values/'), 'access check only GETs metadata and never customer rows');
    setup_check(!tw_setup_check_sheets_access(array_replace($settings, ['google_sheet_tab' => 'Absent']), 'synthetic-token', $http), 'missing tab detected');
    setup_reject(fn() => tw_setup_check_sheets_access($settings, 'synthetic-token', static function() { throw new RuntimeException('provider response containing synthetic-token'); }), 'provider errors sanitized');
    setup_check(!function_exists('tw_db'), 'isolated tests never load database helpers');
} finally {
    foreach (glob($fixture.DIRECTORY_SEPARATOR.'*') ?: [] as $path) if (is_file($path)) unlink($path);
    foreach (glob($fixture.DIRECTORY_SEPARATOR.'.sheets-config-*') ?: [] as $path) if (is_file($path)) unlink($path);
    rmdir($fixture);
}
