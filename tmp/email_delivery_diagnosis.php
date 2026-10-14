<?php
require dirname(__DIR__).'/includes/admin_email.php';
$config=et_database_config();
if($config['driver']!=='mysql') { echo "Unsupported diagnostic driver\n"; exit(1); }
$db=et_open_mysql_database($config);
$db->exec('START TRANSACTION READ ONLY');
foreach(['admin_email_enabled','notification_worker_started','notification_worker_completed','notification_delivery_completed'] as $key) echo $key.': '.(et_email_setting($db,$key)??'missing').PHP_EOL;
$prefs=json_decode(et_email_setting($db,'notification_preferences')??'{}',true)?:[];
echo 'Schedule: '.json_encode(array_intersect_key($prefs,array_flip(['daily','weekly','time','enabled_on']))).PHP_EOL;
$counts=[];$reports=[];
foreach($db->query("SELECT setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'") as $row){
 $item=json_decode($row['setting_value'],true)?:[]; $status=$item['status']??'unknown';$counts[$status]=($counts[$status]??0)+1;
 if(($item['event']??'')==='report' && preg_match('/(?:Daily report|Weekly system report)/',$item['subject']??'')) $reports[]=['status'=>$status,'created'=>$item['created_at']??null,'attempts'=>$item['attempts']??0,'sent'=>$item['sent_at']??null];
}
echo 'Outbox counts: '.json_encode($counts).PHP_EOL;
echo 'Report delivery records (no addresses/body): '.json_encode(array_slice($reports,-12)).PHP_EOL;
$eligible=0;
foreach($db->query("SELECT id FROM admin_users WHERE role='owner' AND is_active=1 AND deleted_at IS NULL") as $row) if(et_email_system_address($db,(int)$row['id'])!=='') $eligible++;
echo 'Eligible verified owners: '.$eligible.PHP_EOL;
$db->exec('ROLLBACK');
