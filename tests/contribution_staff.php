<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/contribution_email.php';
function staff_check(bool $ok,string $message): void { if(!$ok) throw new RuntimeException($message); }
$db=et_open_database(':memory:');
foreach([1=>'owner',2=>'owner',3=>'admin',4=>'admin'] as $id=>$role) {
 $db->prepare('INSERT INTO admin_users(id,username,display_name,password_hash,role,is_active,created_at,updated_at) VALUES(?,?,?,?,?,1,?,?)')->execute([$id,'fixture'.$id,'Fixture','fixture',$role,et_utc_now(),et_utc_now()]);
 et_email_save($db,'admin_email_address_'.$id,'fixture'.$id.'@example.com');
 if($id!==4) et_email_save($db,'admin_email_verified_'.$id,json_encode(['email'=>'fixture'.$id.'@example.com','at'=>et_utc_now()]));
}
et_email_save($db,'admin_email_main_owner_id','1');
et_email_save($db,'admin_email_enabled','1');
et_email_save($db,'admin_email_system_access_2','0');
staff_check(et_contribution_access($db,2),'Owner contribution access depends on unrelated report permission');
$insert=static function()use($db):int { $db->prepare("INSERT INTO submissions(topic,sender_role,contact,message,status,admin_note,ip_hash,created_at,updated_at) VALUES('contribution','Parent','visitor@example.com','PRIVATE MESSAGE','new','','',?,?)")->execute([et_utc_now(),et_utc_now()]);return (int)$db->lastInsertId(); };
$first=$insert();staff_check(et_contribution_notify_staff($db,$first)===3,'Verified owners/admin not queued');
staff_check(et_contribution_notify_staff($db,$first)===0,'Duplicate alert queued');
staff_check(et_contribution_notify_staff($db,$insert())===3,'Second same-day contribution suppressed');
foreach([[2,3,'0'],[1,2,'0'],[1,3,'bad']] as [$actor,$target,$access]) { $rejected=false;try{et_contribution_set_access($db,$actor,$target,$access);}catch(RuntimeException|InvalidArgumentException){$rejected=true;}staff_check($rejected,'Unauthorised permission change accepted'); }
et_contribution_set_access($db,1,3,'0');staff_check(!et_contribution_access($db,3),'Blocked admin still has access');
staff_check(et_contribution_notify_staff($db,$insert())===2,'Blocked admin queued');
$sent=[];et_email_process($db,static function($item)use(&$sent){$sent[]=$item;});
staff_check(count($sent)===6,'Revocation did not cancel pending admin alerts or owners blocked');
foreach($sent as $item) staff_check(!str_contains($item['body'],'PRIVATE MESSAGE') && !str_contains($item['body'],'visitor@example.com') && $item['recipient_id']!==3,'Sensitive content or blocked recipient delivered');
et_contribution_set_access($db,1,3,'1');staff_check(et_contribution_access($db,3),'Re-enable failed');
staff_check(!et_email_system_access($db,3),'Admin gained system report access');
$db->exec('UPDATE admin_users SET is_active=0 WHERE id=3');staff_check(!et_contribution_access($db,3),'Inactive admin allowed');
echo "PASS: per-contribution staff alerts, verified recipients, deduplication, owner protection, permission enforcement and cancellation. No live email sent.\n";
