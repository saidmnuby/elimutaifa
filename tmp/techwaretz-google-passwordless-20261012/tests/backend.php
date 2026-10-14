<?php
declare(strict_types=1);
// Isolated in-memory DB. No SMTP, Google calls, real accounts or production writes.
putenv('TECHWARETZ_DB_DSN=sqlite::memory:');
require __DIR__.'/../includes/notifications.php';
function check(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
$db=tw_db();$hash=password_hash('synthetic-test-password',PASSWORD_DEFAULT);
$db->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)')->execute(['Fixture','fixture@example.invalid',$hash,gmdate('c')]);$user=(int)$db->lastInsertId();
check(password_verify('synthetic-test-password',$hash),'Password verification');check(!password_verify('wrong-password',$hash),'Wrong password');
$data=['name'=>'Fixture','email'=>'fixture@example.invalid','phone'=>'','plan'=>'Free','type'=>'Portfolio','style'=>'Forma','siteName'=>'=NOT_A_FORMULA','colours'=>'Blue','readiness'=>'Ready','budget'=>'','reference'=>'','details'=>'Synthetic integration test only.'];
$requirements=['audience'=>'Wanafunzi na wateja wa kazi za ubunifu.','goals'=>'Show selected work and receive useful project enquiries.','pages'=>'Home, Selected work, About, Contact','features'=>'Gallery, Enquiry form','integrations'=>'Google Sheets — synthetic fixture only','domain'=>'Need a subdomain','timeline'=>'After reviewing the first draft','contentNeeds'=>'Nina picha; nahitaji msaada wa maandishi.'];
$data=array_merge($data,$requirements);
$saved=tw_save_order($data,$user);
$q=$db->prepare('SELECT * FROM tw_orders WHERE user_id=?');$q->execute([$user]);$row=$q->fetch();check((bool)$row,'Order associated');check($row['token_hash']===hash('sha256',$saved['token']),'Tracking hash');check(!str_contains($row['details_json'],$saved['token']),'No raw tracking token');
$stored=tw_order_record($row)['data'];foreach($requirements as $field=>$value)check(($stored[$field]??null)===$value,'Wizard requirement retained: '.$field);
check((int)$db->query('SELECT COUNT(*) FROM tw_jobs')->fetchColumn()===2,'Transactional outbox');
$q=$db->prepare('SELECT COUNT(*) FROM tw_orders WHERE user_id=?');$q->execute([$user+1]);check((int)$q->fetchColumn()===0,'Other customer isolation');
$calls=[];$result=tw_dispatch_jobs(10,function($channel,$order)use(&$calls,$requirements){$calls[]=$channel;check($order['reference']!=='','Reference available');foreach($requirements as $field=>$value)check(($order['data'][$field]??null)===$value,'Delivery requirement retained: '.$field);});check($result['sent']===2,'Both channels dispatched');check(count($calls)===2,'Two transports');
check(tw_dispatch_jobs(10,fn()=>throw new RuntimeException('Unexpected resend'))['sent']===0,'No completed-job resend');
tw_update_status($saved['id'],'building');$result=tw_dispatch_jobs(10,function($channel,$order){check($channel==='sheets','Only Sheet status requeued');check($order['status']==='building','Latest status exported');});check($result['sent']===1,'Status synchronized');
$another=tw_save_order($data,$user);$result=tw_dispatch_jobs(10,fn()=>throw new RuntimeException('Secret diagnostic fixture'));check($result['failed']===2,'Failures retained');
check((int)$db->query("SELECT COUNT(*) FROM tw_jobs WHERE state='pending' AND retry_at>0")->fetchColumn()===2,'Retry scheduled');check(!str_contains(implode(' ', $db->query('SELECT last_error FROM tw_jobs')->fetchAll(PDO::FETCH_COLUMN)),'Secret'),'No diagnostic leaks');
check(tw_sheet_row(tw_order_record($row))[9]==='=NOT_A_FORMULA','Literal content retained for RAW Sheets writes');
check(tw_limit('unit',1,900),'First attempt permitted');check(!tw_limit('unit',1,900),'Rate limiting enforced');
echo "PASS: passwords, order ownership, wizard requirement roundtrip and delivery data, token hashing, outbox, status updates, retry, redaction, row mapping and rate limits.\n";
