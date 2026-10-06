<?php
declare(strict_types=1);
require_once __DIR__.'/admin_email.php';
require_once __DIR__.'/two_factor.php';

function et_recovery_email_bundle(int $id,array $codes,string $email,string $secret): array {
    return ['id'=>$id,'expires'=>time()+600,'email'=>$email,'secret_hash'=>hash('sha256',$secret),
        'encrypted'=>et_mfa_encrypt(json_encode($codes,JSON_THROW_ON_ERROR),$id)];
}

/** Explicit, direct delivery only. Never place recovery codes in the email outbox. */
function et_recovery_email_send(PDO $db,int $id,array $bundle,string $secret,?callable $send=null): void {
    if (($bundle['id']??0)!==$id || ($bundle['expires']??0)<time()
        || !hash_equals(hash('sha256',$secret),(string)($bundle['secret_hash']??''))) throw new RuntimeException('This email option has expired. Create new recovery codes.');
    $email=et_email_verified_address($db,$id);
    if ($email==='' || $email!==($bundle['email']??'')) throw new RuntimeException('Your account email changed. Create new recovery codes before sending.');
    if (et_email_setting($db,'admin_email_enabled')!=='1' || (!$send && !et_email_ready())) throw new RuntimeException('System email is unavailable. Save codes privately or contact the main owner.');
    $codes=json_decode(et_mfa_decrypt((string)$bundle['encrypted'],$id),true,512,JSON_THROW_ON_ERROR);
    if (!is_array($codes) || count($codes)!==10) throw new RuntimeException('Create new recovery codes before sending.');
    $check=$db->prepare('SELECT COUNT(*) FROM admin_recovery_codes WHERE admin_user_id=? AND code_hash=?');
    foreach ($codes as $code) {
        if (!is_string($code) || !preg_match('/^[A-F0-9]{5}(?:-[A-F0-9]{5}){3}$/D',$code)) throw new RuntimeException('Invalid recovery codes.');
        $check->execute([$id,hash('sha256',str_replace('-','',$code))]);
        if ((int)$check->fetchColumn()!==1) throw new RuntimeException('These codes have changed or been used. Create new recovery codes before sending.');
    }
    $account=$db->prepare('SELECT username FROM admin_users WHERE id=?'); $account->execute([$id]);
    $username=(string)($account->fetchColumn()?:'');
    $send??='et_email_smtp_send';
    $send(['to'=>$email,'event'=>'recovery_codes','username'=>$username,'recovery_codes'=>$codes,'subject'=>'ElimuTaifa: Your recovery codes','body'=>"You requested a private email copy of your ElimuTaifa recovery codes.\n\n".implode("\n",$codes)."\n\nEach code works once and replaces only the second sign-in step. Your password is still required.\nKeep this email private. Anyone with access to your inbox can read these codes. Generating new recovery codes invalidates this set.\nIf your phone is lost or compromised, contact the owner for authenticator recovery."]);
}
