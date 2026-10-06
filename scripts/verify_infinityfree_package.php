<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$zip = new ZipArchive();
if ($zip->open($argv[1] ?? '') !== true) { throw new RuntimeException('Cannot open package.'); }
$base = rtrim($argv[2] ?? '', '/');
if ($base === '') { throw new RuntimeException('Provide the expected HTTPS origin.'); }
foreach (['storage/database.php', 'storage/email.php', 'storage/two-factor-key.php'] as $secret) {
    if ($zip->locateName($secret) !== false) { throw new RuntimeException('Local secret included: ' . $secret); }
}
foreach (['.htaccess', 'storage/.htaccess', 'vendor/autoload.php', 'uploads/content/.htaccess', '.user.ini'] as $required) {
    if ($zip->locateName($required) === false) { throw new RuntimeException('Missing: ' . $required); }
}
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (preg_match('#^(scripts|tests|docs|\.git)/|\.(sql|sqlite|phar)$#', $name)) { throw new RuntimeException('Unexpected deployment file: ' . $name); }
    if (!str_starts_with($name, 'vendor/') && preg_match('/\.(php|html|xml|txt)$/D', $name)
        && str_contains((string) $zip->getFromIndex($i), 'https://saidmnuby.github.io/elimutaifa')) {
        throw new RuntimeException('Old origin remains: ' . $name);
    }
}
foreach (['index.html', 'sitemap.xml', 'robots.txt', 'includes/content.php'] as $name) {
    if (!str_contains((string) $zip->getFromName($name), $base)) { throw new RuntimeException('Expected origin missing: ' . $name); }
}
if (str_contains((string) $zip->getFromName('.htaccess'), 'php_flag')) { throw new RuntimeException('Handler-specific directives remain.'); }
if (!str_contains((string) $zip->getFromName('storage/development.php'), "'environment' => 'production'")) { throw new RuntimeException('Production setting missing.'); }
echo "PASS: package contents, secret exclusions, protected directories, production mode and domain URLs ({$zip->numFiles} entries).\n";
$zip->close();
