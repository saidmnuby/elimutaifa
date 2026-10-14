<?php
// Copy to config.php locally. Never commit config.php or service-account keys.
// Defaults to the separate SQLite database in this directory.
return [
    // Alternatively create an EMPTY TechwareTz MySQL database first:
    // 'db_dsn'=>'mysql:host=127.0.0.1;dbname=techwaretz;charset=utf8mb4',
    'db_user'=>'', 'db_password'=>'',
    'admin_hash'=>'',
    'smtp_host'=>'', 'smtp_port'=>'587', 'smtp_encryption'=>'tls',
    'smtp_user'=>'', 'smtp_password'=>'',
    'mail_from'=>'', 'notify_email'=>'',
    'google_service_account_file'=>'', // Absolute protected JSON-key path, preferably outside web root
    'google_sheet_id'=>'', 'google_sheet_tab'=>'Orders',
    // Separate Web application OAuth client for customer sign-in (not the Sheets service account).
    'google_oauth_client_id'=>'', 'google_oauth_client_secret'=>'',
    'google_oauth_redirect_uri'=>'http://localhost/elimutaifa/output/techwaretz/google-auth.php',
];
