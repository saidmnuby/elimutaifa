<?php
declare(strict_types=1);
// Offline release builder: never connects to the database or reads private configuration.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$base = rtrim($argv[1] ?? 'https://elimutaifa.co.tz', '/');
if (!preg_match('#^https://[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$#iD', $base)
    || !str_contains((string)parse_url($base, PHP_URL_HOST), '.')) throw new RuntimeException('Provide a public HTTPS origin without a path.');
if (!class_exists(ZipArchive::class) || !is_file($root.'/vendor/autoload.php')) throw new RuntimeException('ZIP extension and Composer dependencies required.');
$output = $root.'/deployment';
if (!is_dir($output) && !mkdir($output, 0700, true)) throw new RuntimeException('Cannot create release directory.');
file_put_contents($output.'/.htaccess', "Require all denied\n");
$release = 'elimutaifa-routeafrica-'.(new DateTimeImmutable('now',new DateTimeZone('Africa/Dar_es_Salaam')))->format('Ymd-His').'-'.bin2hex(random_bytes(3));
$path = $output.'/'.$release.'.zip';
$zip = new ZipArchive();
if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Cannot create release ZIP.');
$manifest = [];
$add = static function(string $name, string $contents) use ($zip, &$manifest): void {
    if (!$zip->addFromString($name, $contents)) throw new RuntimeException('Cannot package '.$name);
    $manifest[$name] = hash('sha256', $contents);
};
$files = ['.htaccess','index.html','robots.txt','sitemap.xml'];
foreach (['about','ad-frames','admin','announcements','api','assets','contact','contribution','errors','includes','privacy','results','selection','vendor'] as $directory) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory,FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isLink()) throw new RuntimeException('Symlink not allowed.');
        if ($file->isFile()) $files[] = str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
    }
}
foreach (['.htaccess','index.html','database.example.php','public-alerts.example.php'] as $name) $files[]='storage/'.$name;
$files[]='uploads/content/.htaccess';
foreach (['create_admin.php','send_admin_emails.php','healthcheck.php','mysql-schema.sql','setup_two_factor.php','setup_placements.php','setup_performance_indexes.php','initialize_production.php','production_preflight.php'] as $name) $files[]='scripts/'.$name;
sort($files);
foreach ($files as $relative) {
    $contents=file_get_contents($root.'/'.$relative);
    if ($contents === false) throw new RuntimeException('Cannot read '.$relative);
    if (!str_starts_with($relative,'vendor/') && preg_match('/\.(php|html|xml|txt|css|js)$/D',$relative)) {
        $contents=str_replace('https://saidmnuby.github.io/elimutaifa',$base,$contents);
        // Bust every shipped query-versioned local asset for this release.
        $contents=preg_replace('/(\.(?:css|js)\?v=)[A-Za-z0-9._-]+/', '$1'.$release, $contents);
    }
    if ($relative === '.htaccess') {
        $contents=preg_replace('/^php_flag\s+.*\R/m','',$contents);
        // Insert before legacy routes: preserve methods and query strings through HTTPS/host canonicalization.
        $canonical="RewriteEngine On\n    RewriteCond %{HTTPS} !=on [OR]\n    RewriteCond %{HTTP_HOST} !^".preg_quote((string)parse_url($base,PHP_URL_HOST),'#')."$ [NC]\n    RewriteRule ^ ".$base."%{REQUEST_URI} [R=307,L,NE]\n    RewriteRule ^(?:scripts|includes)(?:/|$) - [F,L]";
        $contents=preg_replace('/RewriteEngine On/',str_replace('\\','\\\\',$canonical),$contents,1);
        $contents.="\n<FilesMatch \"^\\.(?:user\\.ini|htaccess)$\">\nRequire all denied\n</FilesMatch>\n";
    }
    $add($relative,$contents);
}
$add('scripts/.htaccess',"Require all denied\n");
$add('includes/.htaccess',"Require all denied\n");
$add('vendor/.htaccess',"Require all denied\n");
$add('assets/.htaccess',"Options -Indexes\n<IfModule mod_headers.c>\n<FilesMatch \"\\.(?:css|js|png|jpg|jpeg|webp|gif|svg|ico|woff|woff2)$\">\nHeader set Cache-Control \"public, max-age=3600, s-maxage=604800\"\n</FilesMatch>\n</IfModule>\n");
$add('storage/content-documents/.htaccess',"Require all denied\n");
$add('storage/secondary-directories/.htaccess',"Require all denied\n");
$add('storage/development.php',"<?php\nreturn ['environment'=>'production','allow_owner_without_2fa'=>false];\n");
$add('storage/email-delivery.php',"<?php\nreturn ['mode'=>'cron'];\n");
$add('storage/public-alerts.php',"<?php\nreturn ['base_url'=>".var_export($base,true)."];\n");
$add('.user.ini',"display_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\nupload_max_filesize=10M\npost_max_size=16M\nexpose_php=Off\nsession.cookie_secure=1\nsession.cookie_httponly=1\nsession.use_strict_mode=1\n");
$add('storage/.user.ini',"display_errors=Off\nlog_errors=On\n");
$add('release-info.php',"<?php\nreturn ".var_export(['release'=>$release,'origin'=>$base,'built_at'=>(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format(DATE_ATOM)],true).";\n");
// Machine-readable manifest is protected by the root FilesMatch rule.
$zip->addFromString('release-manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
if (!$zip->close()) throw new RuntimeException('ZIP finalization failed.');
file_put_contents($path.'.sha256',hash_file('sha256',$path).'  '.basename($path)."\n");
echo "Created: $path\nSHA256: $path.sha256\nNo database, private keys, credentials or uploaded user files included.\n";
