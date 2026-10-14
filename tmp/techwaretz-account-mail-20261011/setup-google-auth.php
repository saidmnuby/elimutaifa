<?php
declare(strict_types=1);

// Local operator utility. Never expose credentials or readiness through HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class TwGoogleSetupException extends RuntimeException {}

const TW_GOOGLE_SETUP_LOCAL_REDIRECT = 'http://localhost/techwaretz/google-auth.php';

function tw_google_setup_absolute_path(string $path): bool {
    return $path !== '' && !str_contains($path, "\0") && !str_contains($path, '://') &&
        (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/D', $path) === 1 || str_starts_with($path, '\\\\'));
}

function tw_google_setup_valid_client_id(mixed $value): bool {
    return is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,255}\.apps\.googleusercontent\.com$/D', $value) === 1;
}

function tw_google_setup_valid_secret(mixed $value): bool {
    return is_string($value) && preg_match('/^[A-Za-z0-9_-]{16,2048}$/D', $value) === 1;
}

/** Match runtime restrictions; HTTP is allowed only for a direct loopback callback. */
function tw_google_setup_valid_redirect(mixed $value): bool {
    if (!is_string($value) || strlen($value) > 2048 || preg_match('/[\x00-\x20\x7f]/', $value)) return false;
    $uri = parse_url($value);
    if (!is_array($uri) || isset($uri['user']) || isset($uri['pass']) || isset($uri['query']) || isset($uri['fragment']) ||
        !str_ends_with($uri['path'] ?? '', '/google-auth.php')) return false;
    $host = strtolower($uri['host'] ?? '');
    return $host !== '' && (($uri['scheme'] ?? '') === 'https' ||
        (($uri['scheme'] ?? '') === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)));
}

/** No bootstrap, database helper, network transport or provider diagnostic is loaded. */
function tw_google_setup_read_config(string $path): array {
    if (!tw_google_setup_absolute_path($path) || !is_file($path) || is_link($path)) {
        throw new TwGoogleSetupException('Protected local configuration is unavailable.');
    }
    ob_start();
    try { $config = @require $path; }
    catch (Throwable $e) { throw new TwGoogleSetupException('Protected local configuration is invalid.'); }
    finally { ob_end_clean(); }
    if (!is_array($config)) throw new TwGoogleSetupException('Protected configuration must return an array.');
    return $config;
}

/** Accept exported Google Web application JSON, never a Sheets service-account key. */
function tw_google_setup_web_client(string $path, string $redirect): array {
    if (!tw_google_setup_absolute_path($path)) throw new TwGoogleSetupException('Provide an existing absolute OAuth JSON file path.');
    $resolved = realpath($path);
    if ($resolved === false || !is_file($resolved)) throw new TwGoogleSetupException('OAuth JSON file is unavailable.');
    $size = @filesize($resolved);
    if ($size === false || $size < 1 || $size > 65536) throw new TwGoogleSetupException('OAuth JSON file size is invalid.');
    // A bounded read is authoritative: Windows ACLs can give is_readable false negatives.
    $source = @file_get_contents($resolved, false, null, 0, 65537);
    if ($source === false || strlen($source) > 65536) throw new TwGoogleSetupException('OAuth JSON file could not be read.');
    try { $document = json_decode($source, true, 32, JSON_THROW_ON_ERROR); }
    catch (Throwable $e) { throw new TwGoogleSetupException('OAuth JSON is invalid.'); }
    $web = is_array($document) ? ($document['web'] ?? null) : null;
    if (!is_array($web) || !tw_google_setup_valid_client_id($web['client_id'] ?? null) ||
        !tw_google_setup_valid_secret($web['client_secret'] ?? null) || !is_array($web['redirect_uris'] ?? null) ||
        !array_is_list($web['redirect_uris']) || count($web['redirect_uris']) > 100) {
        throw new TwGoogleSetupException('A valid Google Web application OAuth JSON is required.');
    }
    if (!tw_google_setup_valid_redirect($redirect) || !in_array($redirect, $web['redirect_uris'], true)) {
        throw new TwGoogleSetupException('OAuth JSON must contain the exact configured Google callback URI.');
    }
    return [
        'google_oauth_client_id' => $web['client_id'],
        'google_oauth_client_secret' => $web['client_secret'],
        'google_oauth_redirect_uri' => $redirect,
    ];
}

function tw_google_setup_supported_value(mixed $value, int $depth = 0): bool {
    if ($depth > 32) return false;
    if (is_array($value)) {
        foreach ($value as $item) if (!tw_google_setup_supported_value($item, $depth + 1)) return false;
        return true;
    }
    return is_scalar($value) || $value === null;
}

function tw_google_setup_settings(array $config): array {
    $settings = [];
    foreach (['google_oauth_client_id', 'google_oauth_client_secret', 'google_oauth_redirect_uri'] as $key) {
        $override = getenv('TECHWARETZ_'.strtoupper($key));
        $value = $override !== false ? $override : ($config[$key] ?? '');
        if (!is_string($value)) throw new TwGoogleSetupException('Google OAuth settings must be strings.');
        $settings[$key] = $value;
    }
    return $settings;
}

/** Only booleans are returned; this does not prove that Google accepts the credentials. */
function tw_google_setup_status(array $settings): array {
    return [
        'client_id_valid' => tw_google_setup_valid_client_id($settings['google_oauth_client_id'] ?? null),
        'client_secret_valid' => tw_google_setup_valid_secret($settings['google_oauth_client_secret'] ?? null),
        'redirect_uri_valid' => tw_google_setup_valid_redirect($settings['google_oauth_redirect_uri'] ?? null),
        'oauth_environment_override' => getenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID') !== false ||
            getenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET') !== false || getenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI') !== false,
    ];
}

/** Preserve configuration values; replace atomically in the same protected directory. */
function tw_google_setup_configure(string $configPath, string $jsonPath, ?string $redirectOverride = null): void {
    if (!tw_google_setup_absolute_path($configPath) || !is_file($configPath) || is_link($configPath)) {
        throw new TwGoogleSetupException('Protected local configuration is unavailable.');
    }
    $storage = realpath(dirname($configPath));
    $protection = $storage === false ? false : @file_get_contents($storage.DIRECTORY_SEPARATOR.'.htaccess', false, null, 0, 8193);
    if ($storage === false || basename($configPath) !== 'config.php' || strtolower(basename($storage)) !== 'storage' ||
        !is_string($protection) || preg_match('/^\s*Require\s+all\s+denied\s*$/mi', $protection) !== 1) {
        throw new TwGoogleSetupException('Use config.php inside protected Apache storage with Require all denied.');
    }
    $lockPath = $storage.DIRECTORY_SEPARATOR.'.google-oauth-setup.lock';
    if (is_link($lockPath)) throw new TwGoogleSetupException('Protected configuration lock is unavailable.');
    $lock = @fopen($lockPath, 'c+b');
    if ($lock === false) throw new TwGoogleSetupException('Protected configuration lock is unavailable.');
    @chmod($lockPath, 0600);
    $temporary = null;
    $locked = false;
    try {
        if (!flock($lock, LOCK_EX | LOCK_NB)) throw new TwGoogleSetupException('Protected configuration is busy; try again.');
        $locked = true;
        $original = @file_get_contents($configPath);
        if ($original === false) throw new TwGoogleSetupException('Protected configuration could not be read.');
        $config = tw_google_setup_read_config($configPath);
        if (!tw_google_setup_supported_value($config)) throw new TwGoogleSetupException('Configuration contains unsupported values; update OAuth settings manually.');
        $redirect = $redirectOverride ?? ($config['google_oauth_redirect_uri'] ?? TW_GOOGLE_SETUP_LOCAL_REDIRECT);
        if ($redirect === '') $redirect = TW_GOOGLE_SETUP_LOCAL_REDIRECT;
        if (!is_string($redirect)) throw new TwGoogleSetupException('Configured Google callback URI is invalid.');
        $credentials = tw_google_setup_web_client($jsonPath, $redirect);
        foreach ($credentials as $key => $value) $config[$key] = $value;
        $source = "<?php\ndeclare(strict_types=1);\nreturn ".var_export($config, true).";\n";
        // .json and .lock are ignored by Git and denied by the existing storage policy.
        $temporary = $storage.DIRECTORY_SEPARATOR.'.google-oauth-config-'.bin2hex(random_bytes(12)).'.json';
        $handle = @fopen($temporary, 'x+b');
        if ($handle === false) throw new TwGoogleSetupException('Protected temporary configuration could not be created.');
        @chmod($temporary, 0600);
        try {
            $offset = 0;
            while ($offset < strlen($source)) {
                $written = @fwrite($handle, substr($source, $offset));
                if ($written === false || $written === 0) throw new TwGoogleSetupException('Protected temporary configuration could not be written.');
                $offset += $written;
            }
            if (!@fflush($handle) || (function_exists('fsync') && !@fsync($handle))) {
                throw new TwGoogleSetupException('Protected temporary configuration could not be flushed.');
            }
        } finally { fclose($handle); }
        if (@file_get_contents($configPath) !== $original) throw new TwGoogleSetupException('Protected configuration changed; run setup again.');
        if (!@rename($temporary, $configPath)) throw new TwGoogleSetupException('Atomic configuration update failed; existing configuration was retained.');
        $temporary = null;
        @chmod($configPath, 0600);
    } finally {
        if ($temporary !== null) @unlink($temporary);
        if ($locked) flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function tw_google_setup_main(array $arguments): int {
    $command = $arguments[1] ?? '--help';
    if ($command === '--help' && count($arguments) <= 2) {
        echo "TechwareTz Google sign-in setup (CLI only)\n";
        echo "  --status                          Local booleans; no network or database\n";
        echo "  --configure <absolute JSON path>  Import Google Web OAuth credentials\n";
        echo "    [--redirect-uri <exact URI>]   Explicit callback after moving the app\n";
        return 0;
    }
    $configureArguments = count($arguments) === 3 || (count($arguments) === 5 && ($arguments[3] ?? '') === '--redirect-uri');
    if (!in_array($command, ['--status', '--configure'], true) ||
        ($command === '--configure' ? !$configureArguments : count($arguments) !== 2)) {
        throw new TwGoogleSetupException('Invalid arguments; run --help.');
    }
    $path = __DIR__.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'config.php';
    if ($command === '--configure') {
        tw_google_setup_configure($path, $arguments[2], $arguments[4] ?? null);
        echo "Google OAuth settings saved; other configuration values preserved.\n";
        echo "Local validation only; real Google sign-in remains untested.\n";
    }
    $status = tw_google_setup_status(tw_google_setup_settings(tw_google_setup_read_config($path)));
    foreach ($status as $name => $value) echo $name.': '.($value ? 'yes' : 'no')."\n";
    if ($status['oauth_environment_override']) echo "Environment overrides take priority over the saved configuration.\n";
    return $status['client_id_valid'] && $status['client_secret_valid'] && $status['redirect_uri_valid'] ? 0 : 2;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try { exit(tw_google_setup_main($argv)); }
    catch (TwGoogleSetupException $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }
    catch (Throwable $e) { fwrite(STDERR, "OAuth setup failed; check protected configuration and PHP dependencies.\n"); exit(1); }
}
