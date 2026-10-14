<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require 'C:/xampp/htdocs/techwaretz/setup-sheets.php';
$config=tw_setup_read_config('C:/xampp/htdocs/techwaretz/storage/config.php');
$dsn=getenv('TECHWARETZ_DB_DSN');
$dsn=$dsn!==false?$dsn:($config['db_dsn']??'sqlite:C:/xampp/htdocs/techwaretz/storage/techwaretz.sqlite');
echo 'sqlite_file_configured: '.(is_string($dsn)&&str_starts_with($dsn,'sqlite:')?'yes':'no')."\n";
if (is_string($dsn)&&str_starts_with($dsn,'sqlite:')) {
    echo 'configured_database_file_exists: '.(is_file(substr($dsn,7))?'yes':'no')."\n";
    echo 'database_file_at_current_root: '.(is_file('C:/xampp/htdocs/techwaretz/storage/techwaretz.sqlite')?'yes':'no')."\n";
}
