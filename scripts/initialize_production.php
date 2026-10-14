<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (($argv[1] ?? '') !== '--empty-database') { fwrite(STDERR,"Usage: php scripts/initialize_production.php --empty-database\nFor a new empty MySQL database only. Existing installations must import their full dump.\n"); exit(1); }
require_once dirname(__DIR__).'/includes/admin_db.php';
if (et_database_config()['driver'] !== 'mysql') throw new RuntimeException('Configure MySQL first.');
$db=et_db();
if ($db->query('SHOW TABLES')->fetchColumn() !== false) throw new RuntimeException('Refusing non-empty database. Import/migrate existing schema instead.');
$schema=file_get_contents(__DIR__.'/mysql-schema.sql');
if ($schema === false) throw new RuntimeException('Base schema missing.');
// Trusted checked-in DDL, no user SQL. MySQL DDL cannot be rolled back.
foreach (explode(';',$schema) as $sql) if (trim($sql)!=='') $db->exec($sql);
require __DIR__.'/setup_two_factor.php';
require_once __DIR__.'/setup_placements.php';
et_setup_placements($db);
require_once __DIR__.'/setup_performance_indexes.php';
et_setup_performance_indexes($db);
$db->exec("CREATE TABLE form_one_cycles (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, cycle_key VARCHAR(60) NOT NULL UNIQUE,
 intake_year INT NOT NULL, exam_year INT NOT NULL, round_label VARCHAR(80) NOT NULL,
 source_url VARCHAR(2048) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'draft',
 verified_at DATETIME NULL, verification_report TEXT NULL, verified_by BIGINT NULL,
 created_by BIGINT NULL, updated_by BIGINT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 INDEX idx_form_one_public(status,intake_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin");
$db->exec('CREATE TABLE form_five_cycles LIKE form_one_cycles');
echo "PASS: empty database initialized. No users, content or published cycles created. Create the owner, then configure and verify cycles before publication.\n";
