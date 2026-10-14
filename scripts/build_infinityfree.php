<?php
declare(strict_types=1);

// Build a separate upload artifact; never modify the working application.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$base = rtrim((string) ($argv[1] ?? ''), '/');
if (!preg_match('#^https://[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$#iD', $base)
    || !str_contains((string) parse_url($base, PHP_URL_HOST), '.')) {
    fwrite(STDERR, "Usage: php -d extension=zip scripts/build_infinityfree.php https://your-public-domain\n");
    exit(1);
}
if (!class_exists(ZipArchive::class) || !is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "ZIP extension and installed Composer dependencies are required.\n"); exit(1);
}
$output = $root . '/deployment';
if (!is_dir($output) && !mkdir($output, 0700)) { throw new RuntimeException('Cannot create output directory.'); }
$path = $output . '/infinityfree-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
$zip = new ZipArchive();
if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) { throw new RuntimeException('Cannot create ZIP.'); }
$directories = ['about', 'ad-frames', 'admin', 'announcements', 'api', 'assets', 'contact', 'contribution', 'errors', 'includes', 'privacy', 'results', 'selection', 'uploads', 'vendor'];
$files = ['.htaccess', 'index.html', 'robots.txt', 'sitemap.xml'];
foreach ($directories as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isLink()) { throw new RuntimeException('Symbolic links are not supported in deployment.'); }
        if ($file->isFile()) { $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1)); }
    }
}
// Only explicitly approved storage files: never copy local credentials/backups.
foreach (['.htaccess', 'index.html', 'database.example.php', 'email.example.php'] as $file) { $files[] = 'storage/' . $file; }
foreach ($files as $relative) {
    $contents = file_get_contents($root . '/' . $relative);
    if ($contents === false) { throw new RuntimeException('Cannot read ' . $relative); }
    if (!str_starts_with($relative, 'vendor/') && preg_match('/\.(php|html|xml|txt|css|js)$/D', $relative)) {
        $contents = str_replace('https://saidmnuby.github.io/elimutaifa', $base, $contents);
        $contents = preg_replace('/placements\.js\?v=[0-9.]+/', 'placements.js?v=20261006.1', $contents);
    }
    if ($relative === '.htaccess') {
        // PHP ini directives are not portable across Apache PHP handlers.
        $contents = preg_replace('/^php_flag\s+.*\R/m', '', $contents);
        $contents .= "\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteCond %{HTTPS} !=on\nRewriteRule ^ " . $base . "%{REQUEST_URI} [R=302,L,NE]\n</IfModule>\n";
    }
    $zip->addFromString($relative, $contents);
}
$zip->addFromString('storage/development.php', "<?php\nreturn ['environment' => 'production', 'allow_owner_without_2fa' => false];\n");
$zip->addFromString('storage/email-delivery.php', "<?php\nreturn ['mode' => 'request'];\n");
$zip->addFromString('storage/public-alerts.php', "<?php\nreturn ['base_url' => ".var_export($base,true)."];\n");
$zip->addFromString('storage/.user.ini', "display_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\n");
$zip->addFromString('.user.ini', "display_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\n");
$zip->addEmptyDir('uploads/content');
$zip->addEmptyDir('storage/secondary-directories');
$zip->close();
echo "Created: {$path}\n";
echo "Database credentials, email credentials, database export and 2FA key are NOT included.\n";
echo "Configure these separately before accepting visitors. Extract ZIP contents directly into htdocs.\n";
