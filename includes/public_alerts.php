<?php
declare(strict_types=1);
require_once __DIR__.'/admin_email.php';
require_once __DIR__.'/exam_cycles.php';
require_once __DIR__.'/form_five_cycles.php';

function et_public_alerts_base(): string {
    $file=dirname(__DIR__).'/storage/public-alerts.php';
    $config=is_file($file)?require $file:[];
    $base=rtrim((string)(getenv('ELIMUTAIFA_PUBLIC_BASE_URL')?:($config['base_url']??'')),'/');
    $p=parse_url($base);
    $local=is_array($p) && ($p['scheme']??'')==='http' && in_array($p['host']??'',['localhost','127.0.0.1'],true);
    if(!is_array($p) || (!$local && ($p['scheme']??'')!=='https') || empty($p['host']) || isset($p['user'],$p['pass']) || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment']) || preg_match('/[\s<>"\x00-\x1f]/',$base)) throw new RuntimeException('Public alert URL is not configured.');
    return $base;
}
function et_public_subscriber_key(string $email): string {return 'public_subscriber_'.hash('sha256',strtolower($email));}
/** A contribution with an email activates updates without a confirmation link. */
function et_public_subscribe_contributor(PDO $db,string $email,?callable $releases=null): string {
    $email=et_email_address($email);if($email==='')throw new InvalidArgumentException('Weka email sahihi.');
    $key=et_public_subscriber_key($email);$raw=et_email_setting($db,$key);$old=json_decode($raw??'{}',true)?:[];
    if(($old['status']??'')==='active')return 'active';
    // Keep an earlier stop request; another contribution must not undo it.
    if(($old['status']??'')==='unsubscribed')return 'unsubscribed';
    $record=['email'=>$email,'status'=>'active','enrolled_at'=>et_utc_now(),'enrollment'=>'contribution','unsubscribe_token'=>$old['unsubscribe_token']??bin2hex(random_bytes(32)),'baseline'=>array_keys(($releases??'et_public_releases')($db))];
    if($raw===null){$q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));$q->execute([$key,json_encode($record,JSON_THROW_ON_ERROR),et_utc_now()]);}
    else {$q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');$q->execute([json_encode($record,JSON_THROW_ON_ERROR),et_utc_now(),$key,$raw]);}
    $saved=json_decode(et_email_setting($db,$key)??'{}',true)?:[];return (string)($saved['status']??'unavailable');
}
function et_public_releases(PDO $db): array {
    $releases=[];
    foreach(et_exam_cycles(null,$db) as $cycle) {
        if(empty($cycle['verified_at'])) continue;
        $id='results-'.$cycle['level'].'-'.$cycle['year'];
        $releases[$id]=['label'=>'Matokeo ya '.strtoupper($cycle['level']).' '.$cycle['year'],'path'=>'results/'.$cycle['level'].'/','source'=>$cycle['base_url']];
    }
    foreach(['form-one'=>'fo_cycles','form-five'=>'f5_cycles'] as $level=>$load) foreach($load($db) as $cycle) {
        $id='selection-'.$level.'-'.$cycle['cycle_key'];
        $releases[$id]=['label'=>'Selection '.($level==='form-one'?'Form One':'Form Five').' '.$cycle['intake_year'].' - '.$cycle['round_label'],'path'=>'selection/'.$level.'/','source'=>$cycle['source_url']];
    }
    return $releases;
}
/** Explicit opt-in and inbox confirmation; existing contributors are never silently enrolled. */
function et_public_subscribe(PDO $db,string $email,?callable $ready=null,?callable $releases=null): string {
    $email=et_email_address($email);if($email==='') throw new InvalidArgumentException('Weka email sahihi ili kupata taarifa.');
    if(et_email_setting($db,'admin_email_enabled')!=='1' || !($ready??'et_email_ready')()) throw new RuntimeException('Taarifa za email hazipatikani kwa sasa.');
    $base=et_public_alerts_base();$key=et_public_subscriber_key($email);
    $old=json_decode(et_email_setting($db,$key)??'{}',true)?:[];
    if(($old['status']??'')==='active') return 'active';
    if(($old['status']??'')==='pending' && ($old['requested_at']??0)>time()-86400) return 'pending';
    // Bound historical eligibility at opt-in as well as at confirmation.
    $baseline=array_keys(($releases??'et_public_releases')($db));
    $token=bin2hex(random_bytes(32));
    $record=['email'=>$email,'status'=>'pending','requested_at'=>time(),'expires_at'=>time()+86400,'confirmation_hash'=>hash('sha256',$token),'unsubscribe_token'=>bin2hex(random_bytes(32)),'baseline'=>$baseline];
    et_email_save($db,$key,json_encode($record,JSON_THROW_ON_ERROR));
    $mailKey='admin_email_outbox_'.substr(hash('sha256','public-confirm|'.$key.'|'.$token),0,32);
    $link=$base.'/contribution/alerts.php?action=confirm&subscriber='.rawurlencode($key).'&token='.$token;
    $mail=['status'=>'pending','event'=>'public_subscription_confirm','subscriber_key'=>$key,'confirmation_hash'=>$record['confirmation_hash'],'to'=>$email,'subject'=>'ElimuTaifa: Thibitisha taarifa za matokeo na selection','body'=>"Umeomba kupata taarifa za matokeo na selection za levels zote kupitia ElimuTaifa.\n\nFungua link hii na uchague Thibitisha ili kuanza:\n$link\n\nLink inaisha baada ya saa 24. Kama hukuomba taarifa hizi, puuza email hii. Hautaanza kupokea taarifa bila kuthibitisha.",'action_url'=>$link,'created_at'=>et_utc_now(),'attempts'=>0];
    et_email_save($db,$mailKey,json_encode($mail,JSON_THROW_ON_ERROR));et_email_schedule_request($db,$mailKey);
    return 'pending';
}
function et_public_subscription_action(PDO $db,string $key,string $token,string $action,?callable $releases=null): void {
    if(!preg_match('/^public_subscriber_[a-f0-9]{64}$/D',$key) || !preg_match('/^[a-f0-9]{64}$/D',$token)) throw new InvalidArgumentException('Link si sahihi.');
    $raw=et_email_setting($db,$key);$record=json_decode($raw??'{}',true)?:[];
    if($action==='confirm') {
        if(($record['status']??'')!=='pending' || ($record['expires_at']??0)<time() || !hash_equals($record['confirmation_hash']??'',hash('sha256',$token))) throw new InvalidArgumentException('Link imeisha muda au si sahihi.');
        $record['baseline']=array_values(array_unique(array_merge($record['baseline']??[],array_keys(($releases??'et_public_releases')($db)))));
        $record['status']='active';$record['confirmed_at']=et_utc_now();unset($record['confirmation_hash'],$record['expires_at']);
    } elseif($action==='unsubscribe') {
        if(empty($record['unsubscribe_token']) || !hash_equals($record['unsubscribe_token'],$token)) throw new InvalidArgumentException('Link si sahihi.');
        if(($record['status']??'')==='unsubscribed') return;
        $record=['status'=>'unsubscribed','unsubscribe_token'=>$record['unsubscribe_token'],'unsubscribed_at'=>et_utc_now()];
    } else throw new InvalidArgumentException('Ombi si sahihi.');
    $q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');
    $q->execute([json_encode($record,JSON_THROW_ON_ERROR),et_utc_now(),$key,$raw]);
    if($q->rowCount()!==1) throw new RuntimeException('Taarifa zimebadilika. Fungua link tena.');
}
function et_public_alert_recipient(PDO $db,array $item): bool {
    $key=(string)($item['subscriber_key']??'');if(!preg_match('/^public_subscriber_[a-f0-9]{64}$/D',$key)) return false;
    $record=json_decode(et_email_setting($db,$key)??'{}',true)?:[];
    if(($record['email']??'')!==($item['to']??'')) return false;
    if(($item['event']??'')==='public_subscription_confirm') return ($record['status']??'')==='pending' && ($record['expires_at']??0)>=time() && hash_equals($record['confirmation_hash']??'',(string)($item['confirmation_hash']??''));
    if(($record['status']??'')!=='active') return false;
    $release=($item['release_id']??'');
    // Re-check publication at delivery; suspended or archived cycles are not advertised.
    return isset(et_public_releases($db)[$release]);
}
function et_public_alert_run(PDO $db,?callable $releases=null): int {
    if(et_email_setting($db,'admin_email_enabled')!=='1') return 0;
    $rows=$db->query("SELECT setting_key,setting_value FROM app_settings WHERE setting_key LIKE 'public_subscriber_%'")->fetchAll();
    if(!$rows) return 0;
    $current=($releases??'et_public_releases')($db);$count=0;
    $base=et_public_alerts_base();
    foreach($rows as $row) {
        $subscriber=json_decode($row['setting_value'],true)?:[];if(($subscriber['status']??'')!=='active') continue;
        foreach($current as $id=>$release) {
            if(in_array($id,$subscriber['baseline']??[],true)) continue;
            $key='admin_email_outbox_'.substr(hash('sha256','public-release|'.$id.'|'.$row['setting_key']),0,32);
            $unsubscribe=$base.'/contribution/alerts.php?action=unsubscribe&subscriber='.rawurlencode($row['setting_key']).'&token='.$subscriber['unsubscribe_token'];
            $body="Taarifa mpya imechapishwa kwenye ElimuTaifa:\n".$release['label']."\n\nAngalia hapa: ".$base.'/'.$release['path']."\nSource ya kuthibitisha: ".$release['source']."\n\nElimuTaifa ni jukwaa huru. Hakiki taarifa kwa taasisi husika.\n\nUnapokea email hii kwa sababu uliweka email wakati wa contribution au kuomba taarifa za matokeo na selection.\nAcha kupata taarifa: $unsubscribe";
            $item=['status'=>'pending','event'=>'public_release','subscriber_key'=>$row['setting_key'],'release_id'=>$id,'to'=>$subscriber['email'],'subject'=>'ElimuTaifa: '.$release['label'],'body'=>$body,'action_url'=>$base.'/'.$release['path'],'unsubscribe_url'=>$unsubscribe,'created_at'=>et_utc_now(),'attempts'=>0];
            $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));
            $q->execute([$key,json_encode($item,JSON_THROW_ON_ERROR),et_utc_now()]);$inserted=$q->rowCount();$count+=$inserted;
            if($inserted) et_email_schedule_request($db,$key);
            // Keep a durable per-subscriber release marker even after the outbox's 14-day cleanup.
            $subscriber['baseline'][]=$id;
        }
        $q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');
        $q->execute([json_encode($subscriber,JSON_THROW_ON_ERROR),et_utc_now(),$row['setting_key'],$row['setting_value']]);
    }
    return $count;
}
function et_public_alert_try_run(PDO $db): void {
    try {et_public_alert_run($db);} catch(Throwable $e) {error_log('ElimuTaifa publication alerts could not be queued: '.get_class($e));}
}
