<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/recovery_email.php';
$db=et_open_database(':memory:');
$db->exec('CREATE TABLE admin_recovery_codes(admin_user_id INTEGER,code_hash TEXT)');
et_email_save($db,'admin_email_enabled','1'); et_email_save($db,'admin_email_address_7','user@example.com');
et_email_save($db,'admin_email_verified_7',json_encode(['email'=>'user@example.com','at'=>et_utc_now()]));
$codes=[];
for ($i=0;$i<10;$i++) {
    $raw=strtoupper(bin2hex(random_bytes(10))); $codes[]=implode('-',str_split($raw,5));
    $db->prepare('INSERT INTO admin_recovery_codes VALUES(?,?)')->execute([7,hash('sha256',$raw)]);
}
$bundle=et_recovery_email_bundle(7,$codes,'user@example.com','fixture-secret');
if (str_contains(json_encode($bundle),$codes[0])) throw new RuntimeException('Codes stored unencrypted');
$sent=[];
et_recovery_email_send($db,7,$bundle,'fixture-secret',static function($item)use(&$sent){$sent[]=$item;});
if(count($sent)!==1 || $sent[0]['to']!=='user@example.com' || !str_contains($sent[0]['body'],$codes[0])) throw new RuntimeException('Wrong recipient or codes');
if($db->query("SELECT COUNT(*) FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%'")->fetchColumn()!=0) throw new RuntimeException('Recovery codes entered outbox');
foreach (['expired','wrong_user','changed_secret','changed_email','used_code'] as $case) {
    $b=$bundle; $id=7; $secret='fixture-secret';
    if($case==='expired') $b['expires']=time()-1;
    if($case==='wrong_user') $id=8;
    if($case==='changed_secret') $secret='different';
    if($case==='changed_email') $b['email']='other@example.com';
    if($case==='used_code') $db->exec('DELETE FROM admin_recovery_codes');
    $rejected=false;
    try { et_recovery_email_send($db,$id,$b,$secret,static function(){throw new LogicException('Transport must not run');}); }
    catch (RuntimeException) { $rejected=true; }
    if(!$rejected) throw new RuntimeException('Unsafe bundle accepted: '.$case);
}
echo "PASS: private recipient, encrypted temporary copy, expiry, identity and code-set checks; no outbox or live email.\n";
