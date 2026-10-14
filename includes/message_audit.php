<?php
declare(strict_types=1);
require_once __DIR__.'/admin_db.php';
function et_message_audit(PDO $db,string $key,int $sender,string $channel,string $recipient,string $subject,string $state):void {
    if($channel==='team'){$person=$db->prepare('SELECT display_name FROM admin_users WHERE id=?');$person->execute([(int)$recipient]);$recipient=($person->fetchColumn()?:'Team member').' #'.$recipient;}
    $marker='message_audit_'.hash('sha256',$key.'|'.$state);$own=!$db->inTransaction();if($own)$db->beginTransaction();
    try{$q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));$q->execute([$marker,'1',et_utc_now()]);if($q->rowCount()){$details='Ref: '.$key.' | Recipient: '.$recipient.($subject!==''?' | Subject: '.$subject:'');$db->prepare('INSERT INTO audit_logs(admin_user_id,action,entity_type,entity_id,details,created_at) VALUES(?,?,?,?,?,?)')->execute([$sender,'message_'.$channel.'_'.$state,'message',null,mb_substr($details,0,1000),et_utc_now()]);}if($own)$db->commit();}
    catch(Throwable $e){if($own&&$db->inTransaction())$db->rollBack();throw $e;}
}
