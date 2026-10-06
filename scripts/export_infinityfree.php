<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/admin_db.php';
$root = dirname(__DIR__);
$config = et_database_config();
if ($config['driver'] !== 'mysql') { throw new RuntimeException('Export requires the current MySQL database.'); }
$database = et_db();
$tables = $database->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$output = $root . '/deployment';
if (!is_dir($output)) { mkdir($output, 0700, true); }
$name = $output . '/elimutaifa-full-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
$defaults = tempnam($output, 'mysql-private-');
$quote = static fn ($value): string => '"' . str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', '\\r'], (string) $value) . '"';
try {
    $settings = "[client]\n";
    foreach (['host', 'port', 'user', 'password'] as $key) { $settings .= $key . '=' . $quote($config[$key]) . "\n"; }
    if (file_put_contents($defaults, $settings, LOCK_EX) === false) { throw new RuntimeException('Cannot write private connection settings.'); }
    $binary = $argv[1] ?? 'C:/xampp/mysql/bin/mysqldump.exe';
    $process = proc_open([$binary, '--defaults-extra-file=' . $defaults, '--single-transaction', '--quick', '--skip-lock-tables', '--no-tablespaces', '--hex-blob', '--default-character-set=utf8mb4', '--result-file=' . $name, $config['name']], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) { throw new RuntimeException('Cannot start mysqldump.'); }
    fclose($pipes[0]);
    stream_get_contents($pipes[1]); fclose($pipes[1]);
    $errors = stream_get_contents($pipes[2]); fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        if (is_file($name)) { unlink($name); }
        throw new RuntimeException('Database export failed. Check local database access and mysqldump compatibility.');
    }
    $contents = file_get_contents($name);
    foreach ($tables as $table) {
        if (!str_contains($contents, 'CREATE TABLE `' . $table . '`')) { throw new RuntimeException('Export missing a table.'); }
    }
    if (!str_contains($contents, '-- Dump completed')) { throw new RuntimeException('Export completion marker missing.'); }
    if (preg_match('/^(CREATE DATABASE|USE )/m', $contents)) { throw new RuntimeException('Unexpected database selection in export.'); }
    $key = $root . '/storage/two-factor-key.php';
    if (!is_file($key)) { throw new RuntimeException('Matching 2FA key is missing.'); }
    $privateStorage = $output . '/private-config/storage';
    if (!is_dir($privateStorage)) { mkdir($privateStorage, 0700, true); }
    if (!copy($key, $privateStorage . '/two-factor-key.php')) { throw new RuntimeException('Cannot copy matching 2FA key.'); }
    echo 'PASS: complete schema/data export, ' . count($tables) . ' tables, ' . filesize($name) . " bytes.\n";
    echo "SQL: {$name}\nMatching 2FA key copied to deployment/private-config/storage/two-factor-key.php\n";
    echo "Import SQL into the selected hosting database using phpMyAdmin; never upload SQL into htdocs.\n";
} finally {
    if (is_file($defaults)) { unlink($defaults); }
}
