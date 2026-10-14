<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$zip=new ZipArchive();
if ($zip->open($argv[1]??'')!==true) throw new RuntimeException('Cannot open release.');
$base=rtrim($argv[2]??'https://elimutaifa.co.tz','/');
$manifest=json_decode((string)$zip->getFromName('release-manifest.json'),true,512,JSON_THROW_ON_ERROR);
foreach ($manifest as $name=>$digest) if (!hash_equals($digest,hash('sha256',(string)$zip->getFromName($name)))) throw new RuntimeException('Integrity failure: '.$name);
$allowedStorage=['storage/.htaccess','storage/index.html','storage/database.example.php','storage/public-alerts.example.php','storage/development.php','storage/email-delivery.php','storage/public-alerts.php','storage/.user.ini','storage/content-documents/.htaccess','storage/secondary-directories/.htaccess'];
for ($i=0;$i<$zip->numFiles;$i++) {
    $name=$zip->getNameIndex($i);
    if (str_starts_with($name,'storage/') && !in_array($name,$allowedStorage,true)) throw new RuntimeException('Unexpected private data: '.$name);
    if (str_starts_with($name,'uploads/') && $name!=='uploads/content/.htaccess') throw new RuntimeException('User upload included');
    if (preg_match('#(?:^|/)(?:\.git|tests|docs|tmp|output|deployment)(?:/|$)|\.(?:sqlite|db|log|bak|zip|phar)$#',$name)) throw new RuntimeException('Unexpected artifact: '.$name);
    if (!str_starts_with($name,'vendor/') && preg_match('/\.(?:php|html|xml|txt|css|js)$/D',$name) && str_contains((string)$zip->getFromIndex($i),'https://saidmnuby.github.io/elimutaifa')) throw new RuntimeException('Old origin: '.$name);
}
foreach (['scripts/send_admin_emails.php','scripts/production_preflight.php','scripts/initialize_production.php','vendor/autoload.php','includes/.htaccess','scripts/.htaccess','vendor/.htaccess','.user.ini'] as $name) if ($zip->locateName($name)===false) throw new RuntimeException('Missing '.$name);
foreach (['index.html','sitemap.xml','robots.txt','includes/content.php','storage/public-alerts.php'] as $name) if (!str_contains((string)$zip->getFromName($name),$base)) throw new RuntimeException('Missing production domain in '.$name);
$htaccess=(string)$zip->getFromName('.htaccess');
if (str_contains($htaccess,'php_flag') || !str_contains($htaccess,'R=307') || !str_contains($htaccess,'%{HTTPS}')) throw new RuntimeException('Invalid production redirects');
$prod=(string)$zip->getFromName('storage/development.php');
if (!str_contains($prod,"'environment'=>'production'") || !str_contains($prod,"'allow_owner_without_2fa'=>false")) throw new RuntimeException('Development exception enabled');
echo 'PASS: domain, manifest hashes, secret/data exclusions, production mode, CLI worker and directory protections ('.$zip->numFiles." entries).\n";
$zip->close();
