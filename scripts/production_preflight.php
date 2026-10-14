<?php
declare(strict_types=1);
// Read-only: no database connection, no email, no configuration values printed.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=dirname(__DIR__); $failed=[];
if (PHP_VERSION_ID<80200) $failed[]='PHP 8.2+ required';
foreach (['curl','dom','fileinfo','libxml','mbstring','openssl','pdo','pdo_mysql','session'] as $extension) if (!extension_loaded($extension)) $failed[]='Missing extension: '.$extension;
foreach (['vendor/autoload.php','storage/database.php','storage/two-factor-key.php','storage/.htaccess','uploads/content/.htaccess'] as $name) if (!is_file($root.'/'.$name)) $failed[]='Missing: '.$name;
foreach (['storage','storage/content-documents','uploads/content'] as $directory) if (!is_writable($root.'/'.$directory)) $failed[]='Not writable: '.$directory;
$config=is_file($root.'/storage/development.php') ? require $root.'/storage/development.php' : [];
if (($config['environment']??'')!=='production' || ($config['allow_owner_without_2fa']??true)!==false) $failed[]='Production mode required';
if (getenv('ELIMUTAIFA_APP_ENV')==='local') $failed[]='Remove local environment override';
if (is_file($root.'/storage/database.php')) {
    $dbConfig=require $root.'/storage/database.php';
    if (($dbConfig['driver']??'')!=='mysql' || empty($dbConfig['password'])) $failed[]='Configure dedicated MySQL credentials';
}
foreach ($failed as $failure) echo 'FAIL: '.$failure."\n";
echo $failed ? "Resolve failures before launch.\n" : "PASS: offline production prerequisites. Database connectivity, HTTPS, cron, DNS and delivery still require server acceptance checks.\n";
exit($failed?1:0);
