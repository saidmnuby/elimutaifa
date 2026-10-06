<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/includes/admin_db.php';
function et_setup_performance_indexes(PDO $db): array {
    $indexes = [
        'app_settings'=>['idx_settings_updated'=>['updated_at']],
        'traffic_recent'=>['idx_traffic_recent_recorded'=>['last_recorded_at']],
    ];
    $created=[];
    foreach ($indexes as $table=>$definitions) {
        $existing=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? array_column($db->query('SHOW INDEX FROM '.$table)->fetchAll(),'Key_name')
            : array_column($db->query('PRAGMA index_list('.$table.')')->fetchAll(),'name');
        foreach ($definitions as $name=>$columns) {
            if (in_array($name,$existing,true)) continue;
            $db->exec('CREATE INDEX '.$name.' ON '.$table.'('.implode(',',$columns).')');
            $created[]=$name;
        }
    }
    return $created;
}
if (realpath((string)($_SERVER['SCRIPT_FILENAME']??''))===__FILE__) {
    echo 'Created indexes: '.implode(', ',et_setup_performance_indexes(et_db()))."\n";
}
