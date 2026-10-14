<?php
declare(strict_types=1);
require_once __DIR__.'/admin_email.php';
require_once __DIR__.'/message_audit.php';

function et_message_require_access(PDO $db,int $id): void {
    if (!et_contribution_access($db,$id)) throw new RuntimeException('Message access is unavailable for this account.');
}
function et_message_require_owner(PDO $db,int $id): void {
    et_message_require_access($db,$id);$q=$db->prepare("SELECT role FROM admin_users WHERE id=? AND is_active=1 AND deleted_at IS NULL");$q->execute([$id]);
    if($q->fetchColumn()!=='owner')throw new RuntimeException('Only an owner can delete messages.');
}
function et_message_delete_contribution(PDO $db,int $owner,int $id): void {
    et_message_require_owner($db,$owner);
    $q=$db->prepare("UPDATE submissions SET status='deleted',updated_at=? WHERE id=?");$q->execute([et_utc_now(),$id]);
}
function et_message_delete_team(PDO $db,int $owner,int $peer,string $nonce): void {
    et_message_require_owner($db,$owner);et_message_nonce($nonce);
    foreach(et_team_chat_read($db,$owner,$peer) as $item)if(($item['nonce']??'')===$nonce){$item['deleted']=true;$key='team_chat_'.et_team_chat_pair($owner,$peer).'_'.hash('sha256',$item['sender_id'].'|'.$nonce);et_email_save($db,$key,json_encode($item,JSON_THROW_ON_ERROR));return;}
    throw new InvalidArgumentException('Message unavailable.');
}
function et_message_text(string $text,int $max): string {
    $text=trim($text);
    if ($text==='' || mb_strlen($text)>$max || str_contains($text,"\0")) throw new InvalidArgumentException('Enter a message within the allowed length.');
    return $text;
}
function et_message_nonce(string $nonce): void {
    if (!preg_match('/^[a-f0-9]{32}$/D',$nonce)) throw new InvalidArgumentException('Reload the page and try again.');
}
function et_message_email_queue(PDO $db,int $sender,string $to,string $subject,string $body,string $nonce,?callable $ready=null,array $card=[]): string {
    et_message_require_access($db,$sender); et_message_nonce($nonce);
    $to=et_email_address($to); if($to==='') throw new InvalidArgumentException('Enter a recipient email.');
    $subject=et_message_text($subject,160); $body=et_message_text($body,5000);
    if(preg_match('/[\r\n]/',$subject)) throw new InvalidArgumentException('Use a single-line subject.');
    if(et_email_setting($db,'admin_email_enabled')!=='1' || !($ready??'et_email_ready')()) throw new RuntimeException('The main owner must connect and enable the email sender first.');
    $key='admin_email_outbox_'.substr(hash('sha256','manual-email|'.$sender.'|'.$nonce),0,32);
    if(et_email_setting($db,$key)!==null) {et_message_audit($db,$key,$sender,'email',$to,$subject,'queued');return $key;}
    $q=$db->prepare("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%' AND updated_at>=? AND setting_value LIKE ?");
    $q->execute([gmdate('Y-m-d H:i:s',time()-3600),'%"event":"staff_email","sender_id":'.$sender.',%']);
    if((int)$q->fetchColumn()>=20) throw new RuntimeException('Email limit reached. Try again in an hour.');
    $item=['status'=>'pending','event'=>'staff_email','sender_id'=>$sender,'to'=>$to,'subject'=>$subject,'body'=>$body,'created_at'=>et_utc_now(),'attempts'=>0];
    foreach(['guide','action_url','action_label'] as $field)if(isset($card[$field]))$item[$field]=$card[$field];
    $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));
    $q->execute([$key,json_encode($item,JSON_THROW_ON_ERROR),et_utc_now()]);
    et_message_audit($db,$key,$sender,'email',$to,$subject,'queued');
    et_email_schedule_request($db,$key);
    return $key;
}
function et_team_chat_pair(int $a,int $b): string { return min($a,$b).'_'.max($a,$b); }
/** One broadcast creates private deliveries; retry uses a durable batch marker. */
function et_message_broadcast(PDO $db,int $sender,string $kind,string $subject,string $body,string $nonce,?callable $ready=null,array $card=[]): int {
    et_message_require_access($db,$sender);et_message_nonce($nonce);
    if(!in_array($kind,['team','community'],true)) throw new InvalidArgumentException('Choose Team or Community.');
    $body=et_message_text($body,$kind==='team'?2000:5000);
    if($kind==='community') {$subject=et_message_text($subject,160);if(preg_match('/[\r\n]/',$subject))throw new InvalidArgumentException('Use a single-line subject.');if(et_email_setting($db,'admin_email_enabled')!=='1' || !($ready??'et_email_ready')())throw new RuntimeException('Connect and enable the system email sender first.');}
    $key='message_broadcast_'.$sender.'_'.hash('sha256',$kind.'|'.$nonce);
    $saved=et_email_setting($db,$key);if($saved!==null)return (int)json_decode($saved,true)['count'];
    $targets=[];
    if($kind==='team') {foreach($db->query("SELECT id FROM admin_users WHERE is_active=1 AND deleted_at IS NULL AND role IN ('owner','admin')")->fetchAll(PDO::FETCH_COLUMN) as $id)if((int)$id!==$sender && et_contribution_access($db,(int)$id))$targets[]=(int)$id;}
    else {foreach($db->query("SELECT DISTINCT contact FROM submissions WHERE status NOT IN ('spam','archived','deleted')")->fetchAll(PDO::FETCH_COLUMN) as $email)if(filter_var(trim($email),FILTER_VALIDATE_EMAIL))$targets[strtolower(trim($email))]=trim($email);$targets=array_values($targets);}
    if(!$targets)throw new RuntimeException('No eligible recipients.');
    $q=$db->prepare("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE ? AND updated_at>=?");$q->execute(['message_broadcast_'.$sender.'_%',gmdate('Y-m-d H:i:s',time()-3600)]);if((int)$q->fetchColumn()>=5)throw new RuntimeException('All-message limit reached. Try again in an hour.');
    $keys=[];$db->beginTransaction();
    try {
        $claim=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));$claim->execute([$key,json_encode(['count'=>count($targets)],JSON_THROW_ON_ERROR),et_utc_now()]);
        if(!$claim->rowCount()){$db->commit();return (int)json_decode(et_email_setting($db,$key),true)['count'];}
        foreach($targets as $target) {
            $deliveryNonce=substr(hash('sha256',$nonce.'|'.$target),0,32);
            if($kind==='team') {$delivery='team_chat_'.et_team_chat_pair($sender,$target).'_'.hash('sha256',$sender.'|'.$deliveryNonce);$item=['sender_id'=>$sender,'recipient_id'=>$target,'body'=>$body,'created_at'=>et_utc_now(),'order'=>microtime(true),'nonce'=>$deliveryNonce];}
            else {$delivery='admin_email_outbox_'.substr(hash('sha256','broadcast|'.$key.'|'.$target),0,32);$item=['status'=>'pending','event'=>'staff_email','sender_id'=>$sender,'to'=>$target,'subject'=>$subject,'body'=>$body,'created_at'=>et_utc_now(),'attempts'=>0];$keys[]=$delivery;}
            if($kind==='community')foreach(['guide','action_url','action_label'] as $field)if(isset($card[$field]))$item[$field]=$card[$field];
            $claim->execute([$delivery,json_encode($item,JSON_THROW_ON_ERROR),et_utc_now()]);
            et_message_audit($db,$delivery,$sender,$kind==='team'?'team':'email',(string)$target,$kind==='team'?'':$subject,$kind==='team'?'sent':'queued');
        }$db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    foreach($keys as $delivery)et_email_schedule_request($db,$delivery);
    return count($targets);
}
function et_team_chat_send(PDO $db,int $sender,int $recipient,string $body,string $nonce): void {
    et_message_require_access($db,$sender); et_message_require_access($db,$recipient);
    if($sender===$recipient) throw new InvalidArgumentException('Choose another team member.');
    et_message_nonce($nonce);$body=et_message_text($body,2000);
    $key='team_chat_'.et_team_chat_pair($sender,$recipient).'_'.hash('sha256',$sender.'|'.$nonce);
    if(et_email_setting($db,$key)!==null) {et_message_audit($db,$key,$sender,'team',(string)$recipient,'','sent');return;}
    $q=$db->prepare("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE 'team_chat_%' AND updated_at>=? AND setting_value LIKE ?");
    $q->execute([gmdate('Y-m-d H:i:s',time()-60),'%"sender_id":'.$sender.',%']);
    if((int)$q->fetchColumn()>=30) throw new RuntimeException('Please wait a minute before sending more messages.');
    $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));
    $q->execute([$key,json_encode(['sender_id'=>$sender,'recipient_id'=>$recipient,'body'=>$body,'created_at'=>et_utc_now(),'order'=>microtime(true),'nonce'=>$nonce],JSON_THROW_ON_ERROR),et_utc_now()]);
    et_message_audit($db,$key,$sender,'team',(string)$recipient,'','sent');
}
function et_team_chat_read(PDO $db,int $viewer,int $peer): array {
    et_message_require_access($db,$viewer);et_message_require_access($db,$peer);
    if($viewer===$peer) throw new InvalidArgumentException('Choose another team member.');
    $prefix='team_chat_'.et_team_chat_pair($viewer,$peer).'_';
    // Escape underscores: SQL LIKE must not broaden the conversation boundary.
    $pattern=str_replace(['!','_','%'],['!!','!_','!%'],$prefix).'%';
    $q=$db->prepare("SELECT setting_value FROM app_settings WHERE setting_key LIKE ? ESCAPE '!' AND COALESCE(JSON_EXTRACT(setting_value,'$.deleted') + 0,0)=0 ORDER BY (JSON_EXTRACT(setting_value, '$.order') + 0) DESC,updated_at DESC,setting_key DESC LIMIT 100");$q->execute([$pattern]);
    $items=[];foreach($q->fetchAll(PDO::FETCH_COLUMN) as $raw){$item=json_decode($raw,true);if(is_array($item) && empty($item['deleted']) && in_array((int)$item['sender_id'],[$viewer,$peer],true) && in_array((int)$item['recipient_id'],[$viewer,$peer],true)) $items[]=$item;}
    usort($items,static fn($a,$b)=>($a['order']??strtotime($a['created_at'].' UTC'))<=>($b['order']??strtotime($b['created_at'].' UTC')));
    return $items;
}

function et_message_seen(PDO $db,int $viewer,string $kind,int $id,float $position): void {
    et_message_require_access($db,$viewer);
    if(!in_array($kind,['team','contribution'],true) || $id<1 || !is_finite($position) || $position<0) throw new InvalidArgumentException('Invalid conversation.');
    if($kind==='team') et_message_require_access($db,$id);
    $key='message_seen_'.$viewer.'_'.$kind.'_'.$id;
    // Keep the maximum position when two tabs mark the same conversation.
    $sql=et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO UPDATE SET setting_value=MAX(CAST(app_settings.setting_value AS DECIMAL(20,0)),CAST(excluded.setting_value AS DECIMAL(20,0))),updated_at=excluded.updated_at');
    // MySQL uses GREATEST rather than SQLite's scalar MAX.
    if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') $sql=str_replace('MAX(','GREATEST(',$sql);
    $db->prepare($sql)->execute([$key,(string)(int)ceil($position*1000000),et_utc_now()]);
}
function et_message_contacts(PDO $db,int $viewer): array {
    et_message_require_access($db,$viewer);$contacts=[];
    foreach($db->query("SELECT id,display_name,role FROM admin_users WHERE is_active=1 AND deleted_at IS NULL AND role IN ('owner','admin') ORDER BY display_name,id")->fetchAll() as $member) {
        $id=(int)$member['id'];if($id===$viewer || !et_contribution_access($db,$id)) continue;
        $messages=et_team_chat_read($db,$viewer,$id);$last=$messages?end($messages):null;
        $seen=(float)(et_email_setting($db,'message_seen_'.$viewer.'_team_'.$id)??0);$unread=0;
        $pattern=str_replace(['!','_','%'],['!!','!_','!%'],'team_chat_'.et_team_chat_pair($viewer,$id).'_').'%';
        $countQuery=$db->prepare("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE ? ESCAPE '!' AND COALESCE(JSON_EXTRACT(setting_value,'$.deleted') + 0,0)=0 AND (JSON_EXTRACT(setting_value,'$.recipient_id') + 0)=CAST(? AS DECIMAL(20,0)) AND (JSON_EXTRACT(setting_value,'$.order') + 0)>CAST(? AS DECIMAL(20,6))");
        $countQuery->execute([$pattern,$viewer,sprintf('%.6f',$seen/1000000)]);$unread=(int)$countQuery->fetchColumn();
        $contacts[]=['kind'=>'team','id'=>$id,'name'=>$member['display_name'],'detail'=>ucfirst($member['role']).' #'.$id,'preview'=>$last['body']??'Start a conversation','position'=>(float)($last['order']??0),'unread'=>$unread];
    }
    foreach($db->query("SELECT id,sender_role,contact,message,status,created_at FROM submissions WHERE status NOT IN ('spam','archived','deleted') ORDER BY created_at DESC,id DESC")->fetchAll() as $item) {
        $id=(int)$item['id'];$seen=(float)(et_email_setting($db,'message_seen_'.$viewer.'_contribution_'.$id)??0);
        $contacts[]=['kind'=>'contribution','id'=>$id,'name'=>$item['sender_role'],'detail'=>$item['contact']?:'No contact supplied','preview'=>$item['message'],'position'=>(float)$id,'unread'=>$seen<$id*1000000?1:0,'status'=>$item['status']];
    }
    return $contacts;
}
function et_message_summary(array $contacts): array {
    $summary=['team_messages'=>0,'community_messages'=>0,'team_conversations'=>0,'community_conversations'=>0,'total'=>0];
    foreach($contacts as $contact){$kind=$contact['kind']==='team'?'team':'community';$count=max(0,(int)$contact['unread']);$summary[$kind.'_messages']+=$count;if($count)$summary[$kind.'_conversations']++;$summary['total']+=$count;}
    return $summary;
}
/** Same visibility and read marker as the global Community counter. */
function et_contribution_unread_sql(PDO $db,int $viewer): string {
    $prefix="'message_seen_".$viewer."_contribution_'";
    $key=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?"CONCAT($prefix,submissions.id)":"($prefix || submissions.id)";
    return "(submissions.status NOT IN ('spam','archived','deleted') AND NOT EXISTS (SELECT 1 FROM app_settings seen WHERE seen.setting_key=$key AND CAST(seen.setting_value AS DECIMAL(20,0))>=submissions.id*1000000))";
}

