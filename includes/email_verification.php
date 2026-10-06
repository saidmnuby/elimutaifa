<?php
declare(strict_types=1);
require_once __DIR__.'/admin_email.php';

function et_email_verification_hash(int $id,string $email,string $code): string {
    return hash_hmac('sha256',$id.'|'.$email.'|'.$code,et_mfa_key());
}
function et_email_verification_request(PDO $db,int $id,?callable $send=null): void {
    $email=et_email_address(et_email_setting($db,'admin_email_address_'.$id)??'');
    if ($email==='') throw new RuntimeException('Save your notification email first.');
    if (et_email_verified_address($db,$id)!=='') throw new RuntimeException('This email is already verified.');
    if (et_email_setting($db,'admin_email_enabled')!=='1' || (!$send && !et_email_ready())) throw new RuntimeException('System email is unavailable. Ask the main owner to connect the sender.');
    $now=time(); $raw=et_email_setting($db,'admin_email_verification_'.$id);
    // Rate limits are account-bound and survive changes of recipient address.
    $rate=json_decode(et_email_setting($db,'admin_email_verify_rate_'.$id)??'{}',true)?:[];
    if ($now-(int)($rate['sent']??0)<60) throw new RuntimeException('Wait 60 seconds before requesting another code.');
    if ($now-(int)($rate['window']??0)>=3600) $rate=['window'=>$now,'count'=>0];
    if (($rate['count']??0)>=5) throw new RuntimeException('Verification email limit reached. Try again after one hour.');
    $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
    $next=json_encode(['email'=>$email,'hash'=>et_email_verification_hash($id,$email,$code),'expires'=>$now+600,'attempts'=>0],JSON_THROW_ON_ERROR);
    $rate['sent']=$now; $rate['count']=(int)($rate['count']??0)+1;
    $db->beginTransaction();
    try {
        $rateKey='admin_email_verify_rate_'.$id;
        $oldRate=et_email_setting($db,$rateKey);
        // Concurrent sends cannot replace a cooldown reservation.
        if ($oldRate===null) {
            $q=$db->prepare(et_conflict_sql($db,'INSERT INTO app_settings(setting_key,setting_value,updated_at) VALUES(?,?,?) ON CONFLICT(setting_key) DO NOTHING'));
            $q->execute([$rateKey,json_encode($rate,JSON_THROW_ON_ERROR),et_utc_now()]);
        } else {
            $stored=json_decode($oldRate,true)?:[];
            if ($now-(int)($stored['sent']??0)<60) throw new RuntimeException('Wait 60 seconds before requesting another code.');
            if ($now-(int)($stored['window']??0)<3600 && ($stored['count']??0)>=5) throw new RuntimeException('Verification email limit reached. Try again after one hour.');
            $q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');
            $q->execute([json_encode($rate,JSON_THROW_ON_ERROR),et_utc_now(),$rateKey,$oldRate]);
        }
        if ($q->rowCount()!==1) throw new RuntimeException('A verification request is already in progress.');
        et_email_save($db,'admin_email_verification_'.$id,$next); $db->commit();
    } catch (Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
    $account=$db->prepare('SELECT username FROM admin_users WHERE id=?'); $account->execute([$id]);
    $username=(string)($account->fetchColumn()?:'');
    try { ($send??'et_email_smtp_send')(['to'=>$email,'event'=>'email_verification','username'=>$username,'verification_code'=>$code,'subject'=>'ElimuTaifa: Verify your email','body'=>"Your ElimuTaifa email verification code is:\n\n".$code."\n\nIt expires in 10 minutes. Enter it in Account to confirm this address. Do not share this code.\nIf you did not request this, ignore the message."]); }
    catch (Throwable) { throw new RuntimeException('The verification email could not be confirmed. Check your inbox and Spam, or request a new code after 60 seconds.'); }
}
function et_email_verification_confirm(PDO $db,int $id,string $code): void {
    $key='admin_email_verification_'.$id; $raw=et_email_setting($db,$key);
    $challenge=json_decode($raw??'{}',true)?:[];
    $email=et_email_setting($db,'admin_email_address_'.$id)??'';
    if (!$raw || $email==='' || ($challenge['email']??'')!==$email || ($challenge['expires']??0)<time() || ($challenge['attempts']??5)>=5) throw new RuntimeException('Code expired or attempt limit reached. Request a new code.');
    $ok=preg_match('/^\d{6}$/D',trim($code)) && hash_equals((string)$challenge['hash'],et_email_verification_hash($id,$email,trim($code)));
    $challenge['attempts']++; if($ok)$challenge['expires']=0;
    $db->beginTransaction();
    try {
        $q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');
        $q->execute([json_encode($challenge,JSON_THROW_ON_ERROR),et_utc_now(),$key,$raw]);
        if ($q->rowCount()!==1) throw new RuntimeException('Code changed. Reload Account and try again.');
        if($ok) et_email_save($db,'admin_email_verified_'.$id,json_encode(['email'=>$email,'at'=>et_utc_now()],JSON_THROW_ON_ERROR));
        $db->commit();
    } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
    if(!$ok) throw new RuntimeException('Incorrect verification code.');
}
