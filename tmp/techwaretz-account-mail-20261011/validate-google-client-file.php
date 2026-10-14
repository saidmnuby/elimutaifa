<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors', '0');
require 'C:/xampp/htdocs/techwaretz/setup-google-auth.php';
try {
    $settings = tw_google_setup_web_client(
        'C:/xampp/htdocs/techwaretz/storage/client_secret_2_1017793242148-31d658cmhs1sg0hino16qtshi38jvc7a.apps.googleusercontent.com.json',
        'http://localhost/techwaretz/google-auth.php'
    );
    if ($settings['google_oauth_client_id'] !== '1017793242148-31d658cmhs1sg0hino16qtshi38jvc7a.apps.googleusercontent.com') {
        throw new RuntimeException('Unexpected client.');
    }
    echo "OAuth Web JSON valid; expected client and registered callback matched. No credentials printed.\n";
} catch (TwGoogleSetupException $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, "OAuth validation failed. No credentials printed.\n");
    exit(1);
}
