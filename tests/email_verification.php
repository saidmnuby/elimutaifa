<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/email_verification.php';
$db=et_open_database(':memory:'); et_email_save($db,'admin_email_enabled','1');
et_email_set_account_address($db,9,'user@example.com');
if(et_email_verified_address($db,9)!=='')throw new RuntimeException('Unverified address accepted');
$code='';
et_email_verification_request($db,9,static function($item)use(&$code){preg_match('/\b\d{6}\b/',$item['body'],$m);$code=$m[0];if($item['to']!=='user@example.com')throw new RuntimeException('Wrong recipient');});
$raw=et_email_setting($db,'admin_email_verification_9');
if(str_contains($raw,$code))throw new RuntimeException('Plain OTP persisted');
$blocked=false;try{et_email_verification_request($db,9,static function(){});}catch(RuntimeException){$blocked=true;}if(!$blocked)throw new RuntimeException('Resend cooldown missing');
$wrong=$code==='000000'?'111111':'000000';
try{et_email_verification_confirm($db,9,$wrong);}catch(RuntimeException){}
if(et_email_verified_address($db,9)!=='')throw new RuntimeException('Wrong OTP verified');
et_email_verification_confirm($db,9,$code);
if(et_email_verified_address($db,9)!=='user@example.com')throw new RuntimeException('Valid OTP failed');
$blocked=false;try{et_email_verification_confirm($db,9,$code);}catch(RuntimeException){$blocked=true;}if(!$blocked)throw new RuntimeException('OTP reused');
et_email_set_account_address($db,9,'user@example.com');if(et_email_verified_address($db,9)==='')throw new RuntimeException('Unchanged address lost verification');
et_email_set_account_address($db,9,'new@example.com');if(et_email_verified_address($db,9)!=='')throw new RuntimeException('Changed address remained verified');
if(et_email_setting($db,'admin_email_verify_rate_9')===null)throw new RuntimeException('Changing email reset send limit');
// Isolated challenges exercise expiry and exhausted attempt rejection.
foreach (['expiry','attempts'] as $case) {
    $c=['email'=>'new@example.com','hash'=>et_email_verification_hash(9,'new@example.com','123456'),'expires'=>time()+600,'attempts'=>0];
    if($case==='expiry')$c['expires']=time()-1;else$c['attempts']=5;
    et_email_save($db,'admin_email_verification_9',json_encode($c));
    $blocked=false;try{et_email_verification_confirm($db,9,'123456');}catch(RuntimeException){$blocked=true;}if(!$blocked)throw new RuntimeException('Expired/exhausted code accepted');
}
echo "PASS: OTP ownership proof, replay, expiry, attempt limits, resend cooldown and address-change invalidation. No real email sent.\n";
