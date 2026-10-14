<?php
declare(strict_types=1);
require_once __DIR__.'/notifications.php';

function tw_issue_otp(array $user, ?callable $transport=null): void {
    if($transport===null&&!tw_email_ready())throw new RuntimeException('Email delivery is not configured. Please contact TechwareTz.');
    if(!tw_limit('otp-send-user',1,60,(string)$user['id'])||!tw_limit('otp-send-hour',5,3600,(string)$user['id']))throw new RuntimeException('Please wait before requesting another code.');
    $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
    $db=tw_db();$sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT OR IGNORE':'INSERT IGNORE';
    $db->prepare("$sql INTO tw_email_verification(user_id) VALUES(?)")->execute([$user['id']]);
    $hash=password_hash($code,PASSWORD_DEFAULT);
    $db->prepare('UPDATE tw_email_verification SET code_hash=?,expires_at=?,attempts=0 WHERE user_id=? AND verified_at IS NULL')->execute([$hash,time()+600,$user['id']]);
    try {
        if($transport!==null)$transport($user['email'],$code);
        else {$mail=tw_mailer();$mail->addAddress($user['email']);$mail->Subject='TechwareTz — verify your email';$mail->Body="Your TechwareTz verification code is: $code\n\nExpires in 10 minutes. Do not share this code.\nMsimbo wa kuthibitisha email yako unaisha baada ya dakika 10. Usimpe mtu mwingine.";$mail->send();}
    }catch(Throwable $e){$db->prepare('UPDATE tw_email_verification SET code_hash=NULL,expires_at=0 WHERE user_id=? AND code_hash=?')->execute([$user['id'],$hash]);throw new RuntimeException('Code could not be sent. Please try again later.');}
}
function tw_verify_otp(int $userId,string $code): bool {
    if(!preg_match('/^[0-9]{6}$/D',$code))return false;
    $db=tw_db();$db->beginTransaction();
    try {
        $db->prepare('UPDATE tw_email_verification SET attempts=attempts+1 WHERE user_id=? AND verified_at IS NULL')->execute([$userId]);
        $q=$db->prepare('SELECT * FROM tw_email_verification WHERE user_id=?');$q->execute([$userId]);$row=$q->fetch();
        $ok=$row&&!$row['verified_at']&&(int)$row['expires_at']>time()&&(int)$row['attempts']<=5&&is_string($row['code_hash'])&&password_verify($code,$row['code_hash']);
        if($ok)$db->prepare('UPDATE tw_email_verification SET verified_at=?,code_hash=NULL,expires_at=0 WHERE user_id=?')->execute([gmdate('c'),$userId]);
        $db->commit();return $ok;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
