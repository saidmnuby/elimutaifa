<?php
declare(strict_types=1);

// Local operator utility. Never expose configuration checks through HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class TwSheetsSetupException extends RuntimeException {}

function tw_setup_absolute_path(string $path): bool {
    return $path !== '' && !str_contains($path, "\0") &&
        !str_contains($path, '://') &&
        (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/D', $path) === 1 || str_starts_with($path, '\\\\'));
}

/** Validate in memory; never print or copy the credential document. */
function tw_setup_service_account(string $path): string {
    if (!tw_setup_absolute_path($path)) throw new TwSheetsSetupException('Provide an existing absolute JSON file path.');
    $resolved = realpath($path);
    // Windows ACL metadata can report is_readable() false while PHP can open the file.
    // The bounded read below is the authoritative access check.
    if ($resolved === false || !is_file($resolved)) throw new TwSheetsSetupException('Credential file is unavailable.');
    $size = filesize($resolved);
    if ($size === false || $size < 1 || $size > 65536) throw new TwSheetsSetupException('Credential file size is invalid.');
    $source = @file_get_contents($resolved, false, null, 0, 65537);
    if ($source === false || strlen($source) > 65536) throw new TwSheetsSetupException('Credential file could not be read.');
    try { $key = json_decode($source, true, 32, JSON_THROW_ON_ERROR); }
    catch (Throwable $e) { throw new TwSheetsSetupException('Credential JSON is invalid.'); }
    if (!is_array($key) || ($key['type'] ?? '') !== 'service_account' ||
        !is_string($key['client_email'] ?? null) || !filter_var($key['client_email'], FILTER_VALIDATE_EMAIL) ||
        !is_string($key['private_key'] ?? null)) throw new TwSheetsSetupException('A service-account JSON key is required.');
    if (!extension_loaded('openssl')) throw new TwSheetsSetupException('PHP OpenSSL is required.');
    $private = @openssl_pkey_get_private($key['private_key']);
    $details = $private === false ? false : openssl_pkey_get_details($private);
    if (!is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA || ($details['bits'] ?? 0) < 2048) {
        throw new TwSheetsSetupException('Credential RSA private key is invalid.');
    }
    return $resolved;
}

/** Configuration is trusted local PHP; suppress incidental output and errors. */
function tw_setup_read_config(string $path): array {
    // Let require perform the access check: is_readable() has false negatives for Windows ACLs.
    if (!tw_setup_absolute_path($path) || !is_file($path)) throw new TwSheetsSetupException('Local configuration is unavailable.');
    ob_start();
    try { $config = @require $path; }
    catch (Throwable $e) { throw new TwSheetsSetupException('Local configuration is invalid.'); }
    finally { ob_end_clean(); }
    if (!is_array($config)) throw new TwSheetsSetupException('Local configuration must return an array.');
    return $config;
}

function tw_setup_sheets_settings(array $config): array {
    $settings = [];
    foreach (['google_service_account_file', 'google_sheet_id', 'google_sheet_tab'] as $name) {
        $value = getenv('TECHWARETZ_'.strtoupper($name));
        $value = $value !== false ? $value : ($config[$name] ?? ($name === 'google_sheet_tab' ? 'Orders' : ''));
        if (!is_string($value)) throw new TwSheetsSetupException('Google Sheets settings must be strings.');
        $settings[$name] = $value;
    }
    return $settings;
}

/** No database connection, key output, or network access. */
function tw_setup_sheets_status(array $settings): array {
    $keyConfigured = $settings['google_service_account_file'] !== '';
    $keyValid = false;
    if ($keyConfigured) {
        try { tw_setup_service_account($settings['google_service_account_file']); $keyValid = true; }
        catch (TwSheetsSetupException $e) {}
    }
    return [
        'spreadsheet_id_valid' => preg_match('/^[A-Za-z0-9_-]+$/D', $settings['google_sheet_id']) === 1,
        'sheet_tab_configured' => trim($settings['google_sheet_tab']) !== '',
        'credential_file_configured' => $keyConfigured,
        'credential_file_valid' => $keyValid,
        'credential_environment_override' => getenv('TECHWARETZ_GOOGLE_SERVICE_ACCOUNT_FILE') !== false,
    ];
}

function tw_setup_config_value_supported(mixed $value): bool {
    if (is_array($value)) {
        foreach ($value as $item) if (!tw_setup_config_value_supported($item)) return false;
        return true;
    }
    return is_scalar($value) || $value === null;
}

/** Only an explicit --configure invocation updates the protected configuration. */
function tw_setup_configure_sheets(string $configPath, string $keyPath): void {
    $resolved = tw_setup_service_account($keyPath);
    if (!tw_setup_absolute_path($configPath) || !is_file($configPath)) throw new TwSheetsSetupException('Local configuration is unavailable.');
    $original = @file_get_contents($configPath);
    if ($original === false) throw new TwSheetsSetupException('Protected configuration could not be read.');
    $config = tw_setup_read_config($configPath);
    if (!tw_setup_config_value_supported($config)) throw new TwSheetsSetupException('Configuration contains unsupported values; update its path manually.');
    $config['google_service_account_file'] = $resolved;
    $source = "<?php\ndeclare(strict_types=1);\nreturn ".var_export($config, true).";\n";
    $handle = @fopen($configPath, 'r+b');
    if ($handle === false) throw new TwSheetsSetupException('Protected configuration could not be updated.');
    $locked = false;
    $backup = null;
    try {
        if (!flock($handle, LOCK_EX | LOCK_NB)) throw new TwSheetsSetupException('Protected configuration is busy; try again.');
        $locked = true;
        if (stream_get_contents($handle) !== $original) throw new TwSheetsSetupException('Protected configuration changed; run setup again.');
        // Protected, ignored backup is removed on success and retained for recovery on failure.
        $backup = dirname($configPath).DIRECTORY_SEPARATOR.'.sheets-config-backup-'.bin2hex(random_bytes(12)).'.json';
        if (@file_put_contents($backup, $original, LOCK_EX) !== strlen($original)) throw new TwSheetsSetupException('Protected configuration backup could not be created.');
        @chmod($backup, 0600);
        rewind($handle);
        if (@fwrite($handle, $source) !== strlen($source) || !@ftruncate($handle, strlen($source)) || !@fflush($handle)) {
            rewind($handle);
            @fwrite($handle, $original); @ftruncate($handle, strlen($original)); @fflush($handle);
            throw new TwSheetsSetupException('Configuration update failed; a protected backup was preserved.');
        }
        @unlink($backup); $backup = null;
    } finally {
        if ($locked) flock($handle, LOCK_UN);
        fclose($handle);
    }
}

/** Only Sheets metadata is read. Does not fetch customer rows or prove write access. */
function tw_setup_check_sheets_access(array $settings, string $token, callable $http): bool {
    if (preg_match('/^[A-Za-z0-9_-]+$/D', $settings['google_sheet_id']) !== 1 || trim($settings['google_sheet_tab']) === '' || $token === '') {
        throw new TwSheetsSetupException('Google Sheets configuration is incomplete.');
    }
    $url = 'https://sheets.googleapis.com/v4/spreadsheets/'.rawurlencode($settings['google_sheet_id']).'?fields=spreadsheetId,sheets.properties.title';
    try { $response = $http($url, null, $token, false, 'GET'); }
    catch (Throwable $e) { throw new TwSheetsSetupException('Google Sheets access failed; check API enablement, key and sharing permissions.'); }
    foreach ($response['sheets'] ?? [] as $sheet) {
        if (($sheet['properties']['title'] ?? null) === $settings['google_sheet_tab']) return true;
    }
    return false;
}

function tw_setup_sheets_main(array $arguments): int {
    $command = $arguments[1] ?? '--help';
    if ($command === '--help') {
        echo "TechwareTz Google Sheets setup (CLI only)\n";
        echo "  --status                  Local checks; no database or network\n";
        echo "  --configure <absolute JSON path>   Validate key and save its path\n";
        echo "  --check-access            Obtain OAuth token, GET Sheets metadata only\n";
        return 0;
    }
    if (!in_array($command, ['--status', '--configure', '--check-access'], true) ||
        count($arguments) !== ($command === '--configure' ? 3 : 2)) throw new TwSheetsSetupException('Invalid arguments; run --help.');
    $configPath = __DIR__.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'config.php';
    if ($command === '--configure') {
        tw_setup_configure_sheets($configPath, $arguments[2]);
        echo "Credential path saved; other configuration values preserved.\n";
        if (getenv('TECHWARETZ_GOOGLE_SERVICE_ACCOUNT_FILE') !== false) echo "An environment override is active; it takes priority over this file.\n";
        return 0;
    }
    $settings = tw_setup_sheets_settings(tw_setup_read_config($configPath));
    $status = tw_setup_sheets_status($settings);
    foreach ($status as $name => $value) echo $name.': '.($value ? 'yes' : 'no')."\n";
    $ready = $status['spreadsheet_id_valid'] && $status['sheet_tab_configured'] && $status['credential_file_valid'];
    if (!$ready) return 2;
    if ($command === '--check-access') {
        require_once __DIR__.'/includes/notifications.php';
        try { $token = tw_google_token(); }
        catch (Throwable $e) { throw new TwSheetsSetupException('Google authorization failed; check the service-account key and API configuration.'); }
        if (!tw_setup_check_sheets_access($settings, $token, 'tw_google_http')) throw new TwSheetsSetupException('Spreadsheet is readable but the configured tab was not found.');
        echo "Spreadsheet readable; configured tab found. No rows read or written; write access remains untested.\n";
    }
    return 0;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try { exit(tw_setup_sheets_main($argv)); }
    catch (TwSheetsSetupException $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }
    catch (Throwable $e) { fwrite(STDERR, "Setup failed; check protected configuration and PHP dependencies.\n"); exit(1); }
}
