<?php
declare(strict_types=1);
// Synthetic memory database and captured mail only. Never read runtime credentials.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
putenv('TECHWARETZ_DB_DSN=sqlite::memory:');putenv('TECHWARETZ_DB_USER=');putenv('TECHWARETZ_DB_PASSWORD=');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID=fixture.apps.googleusercontent.com');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET=synthetic-secret');
putenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI=http://localhost/techwaretz/google-auth.php');
require __DIR__.'/../includes/google-completion.php';
$checks=0;
function completion_check(bool $ok,string $label): void {global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
function completion_reject(callable $operation,string $reason,string $label): void {
    try{$operation();}catch(TwGoogleCompletionException $e){completion_check($e->reason===$reason,$label);return;}
    throw new RuntimeException($label.' was accepted');
}
function completion_user(string $email,string $name='Local customer'): int {
    tw_db()->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)')->execute([$name,$email,password_hash('synthetic-local-password',PASSWORD_DEFAULT),gmdate('c')]);
    return (int)tw_db()->lastInsertId();
}
function completion_profile(string $sub,string $email): array{return ['sub'=>$sub,'email'=>$email,'email_verified'=>true,'name'=>'Google fixture'];}
function completion_row(int $id): array{$q=tw_db()->prepare('SELECT * FROM tw_users WHERE id=?');$q->execute([$id]);return $q->fetch();}
function completion_capture(array &$session,?int $now=null): string {
    $captured='';tw_google_issue_link_otp($session,static function(string $email,string $code)use(&$captured):void{$captured=$code;},$now);
    completion_check((bool)preg_match('/^[0-9]{6}$/D',$captured),'mail transport receives six digits');return $captured;
}
function completion_clear_limits():void{tw_db()->exec('DELETE FROM tw_limits');}

$db=tw_db();$_SERVER['REMOTE_ADDR']='192.0.2.10';$now=time();
$localId=completion_user('local-fixture@example.invalid');$before=completion_row($localId);
$db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,?,?,?,?,?,?)')
    ->execute(['FIXTURE-ORDER',str_repeat('a',64),$localId,gmdate('c'),gmdate('c'),'received','fixture','{}']);
$db->prepare('INSERT INTO tw_email_verification(user_id,code_hash,expires_at,attempts,verified_at) VALUES(?,?,?,?,?)')->execute([$localId,password_hash('654321',PASSWORD_DEFAULT),$now+600,1,null]);
$originalOtp=$db->query('SELECT * FROM tw_email_verification')->fetch();
$profile=completion_profile('subject-local','local-fixture@example.invalid');$session=[];
completion_check(tw_google_resolve_customer($profile,['mode'=>'register','consent'=>true,'next'=>'order'],$session,$now)===null,'matching email creates a challenge rather than a login');
completion_check(!isset($session['user_id']) && $session['google_pending']['kind']==='link','pending link grants no customer session');
completion_check((int)$db->query('SELECT COUNT(*) FROM tw_google_identities')->fetchColumn()===0,'pending link grants no Google identity');
completion_check(completion_row($localId)===$before && $db->query('SELECT * FROM tw_email_verification')->fetch()===$originalOtp,'pending link preserves local profile and order OTP');
$public=tw_google_pending_public($session,$now);
completion_check(array_keys($public)===['kind','email_hint'] && $public['email_hint']==='l***@example.invalid','public challenge contains only kind and masked email');
completion_check(!str_contains(json_encode($public),'subject-local') && !str_contains(json_encode($public),'user_id'),'public challenge hides subject and target ID');
completion_check(tw_google_pending_destination(['next'=>'order'],$session['google_pending'])==='account.php?google_link=1&next=order','order continuation is kept in a fixed local redirect');
$otherSession=[];
completion_reject(fn()=>tw_google_verify_link_otp($otherSession,'123456',$now),'google_pending_expired','another session cannot consume challenge');
$capturedEmail='';$code='';tw_google_issue_link_otp($session,static function(string $email,string $otp)use(&$capturedEmail,&$code):void{$capturedEmail=$email;$code=$otp;},$now);
completion_check($capturedEmail===$before['email'] && preg_match('/^[0-9]{6}$/D',$code)===1,'link code is sent only to the current stored account email');
completion_check(!isset($session['google_pending']['code']) && !str_contains(json_encode($session),$code),'session stores no plaintext linking code');
completion_check(password_verify(tw_google_link_proof($session['google_pending'],$code),$session['google_pending']['code_hash']),'session hash binds code to purpose and identity');
completion_check($db->query('SELECT * FROM tw_email_verification')->fetch()===$originalOtp,'link code never overwrites the normal order-verification OTP');
$snapshot=$session;$snapshot['google_pending']['profile']['sub']='different-subject';
completion_reject(fn()=>tw_google_verify_link_otp($snapshot,$code,$now),'google_link_code_invalid','code is bound to Google subject');
$snapshot=$session;$snapshot['google_pending']['user_id']=$localId+100;
completion_reject(fn()=>tw_google_verify_link_otp($snapshot,$code,$now),'google_link_code_invalid','code is bound to target customer');
$snapshot=$session;$snapshot['google_pending']['profile']['email']='different@example.invalid';
completion_reject(fn()=>tw_google_verify_link_otp($snapshot,$code,$now),'google_link_code_invalid','code is bound to current email');
$snapshot=$session;
completion_reject(fn()=>tw_google_verify_link_otp($snapshot,'654321',$now),'google_link_code_invalid','normal verification OTP cannot link Google');
$id=tw_google_verify_link_otp($session,$code,$now);
completion_check($id===$localId && !isset($session['google_pending']),'successful first link consumes challenge and returns the existing customer ID');
completion_check(completion_row($localId)===$before,'linking preserves local password hash and name');
completion_check((int)$db->query('SELECT user_id FROM tw_orders')->fetchColumn()===$localId,'linking preserves order ownership');
$emailVerification=$db->query('SELECT * FROM tw_email_verification WHERE user_id='.$localId)->fetch();
completion_check((bool)$emailVerification['verified_at'] && $emailVerification['code_hash']===null && (int)$emailVerification['expires_at']===0,'actual stored-email proof verifies email and clears stale order OTP');
completion_reject(fn()=>tw_google_verify_link_otp($session,$code,$now),'google_pending_expired','successful linking code is one-use');
$session=[];
completion_check(tw_google_resolve_customer(array_replace($profile,['email'=>'changed@example.invalid']),['mode'=>'register','consent'=>false],$session,$now)===$localId,'linked Google subject signs in directly even without terms or matching current Google email');
completion_check(!isset($session['google_pending']),'returning Google login has no linking challenge');
try {tw_google_resolve_customer(completion_profile('different-google','local-fixture@example.invalid'),['mode'=>'login','consent'=>false],$session,$now);throw new LogicException('accepted conflict');}
catch(TwGoogleAuthException $e){completion_check($e->reason==='identity_conflict','different Google subject cannot replace existing identity');}

$newProfile=completion_profile('subject-new','new-fixture@example.invalid');$session=[];
try {tw_google_resolve_customer($newProfile,['mode'=>'login','consent'=>false,'next'=>'order'],$session,$now);throw new LogicException('login forced registration');}
catch(TwGoogleAuthException $e){completion_check($e->reason==='signup_required' && !isset($session['google_pending']),'unknown Google login does not force privacy consent or registration');}
tw_google_set_pending($session,$newProfile,'register',null,'order',$now);
completion_check($session['google_pending']['kind']==='register' && !isset($session['user_id']),'new signup pending grants no session');
completion_check(tw_google_pending_destination(['next'=>'order'],$session['google_pending'])==='account.php?google_signup=1&next=order','new signup keeps order destination');
completion_reject(fn()=>tw_google_complete_signup($session,false,$now),'consent_required','new Google signup requires explicit service consent');
completion_check((int)$db->query('SELECT COUNT(*) FROM tw_users')->fetchColumn()===1,'refused consent creates no customer');
$newId=tw_google_complete_signup($session,true,$now);
completion_check($newId!==null && $newId!==$localId && completion_row($newId)['password_hash']==='!google-only','consent creates Google-only customer with no password');
completion_check(!isset($session['google_pending']),'new account consumes signup pending');
$q=$db->prepare('SELECT verified_at FROM tw_email_verification WHERE user_id=?');$q->execute([$newId]);
completion_check(!$q->fetchColumn(),'new Google signup still needs order email verification');
$session=[];
completion_check(tw_google_resolve_customer($newProfile,['mode'=>'register','consent'=>false],$session,$now)===$newId,'repeat Google signup signs into linked customer without password');

// Simultaneous local registration becomes a stored-email proof, never an automatic account merge.
$raceProfile=completion_profile('subject-race','race@example.invalid');$session=[];
tw_google_set_pending($session,$raceProfile,'register',null,'',$now);$raceId=completion_user('race@example.invalid');
completion_check(tw_google_complete_signup($session,true,$now)===null && $session['google_pending']['kind']==='link','signup race safely becomes first-link challenge');
completion_check(!isset($session['user_id']) && (int)$session['google_pending']['user_id']===$raceId,'signup race does not sign into pre-existing customer');

// Wrong codes, expiry, failed transport and identity/email races.
$wrongId=completion_user('wrong@example.invalid');$wrongProfile=completion_profile('subject-wrong','wrong@example.invalid');$session=[];
tw_google_set_pending($session,$wrongProfile,'link',$wrongId,'',$now);completion_clear_limits();$code=completion_capture($session,$now);
for($i=0;$i<5;$i++)completion_reject(function()use(&$session,$now){tw_google_verify_link_otp($session,'not-six-digits',$now);},'google_link_code_invalid','malformed attempt consumes bounded challenge attempt');
completion_check(!isset($session['google_pending']['code_hash']),'fifth failed attempt destroys challenge code');
completion_reject(fn()=>tw_google_verify_link_otp($session,$code,$now),'google_link_code_invalid','correct code after five failures cannot link');
completion_check((int)$db->query('SELECT COUNT(*) FROM tw_google_identities WHERE user_id='.$wrongId)->fetchColumn()===0,'failed attempts never create identity');
tw_google_set_pending($session,$wrongProfile,'link',$wrongId,'',$now);completion_clear_limits();$code=completion_capture($session,$now);
completion_check(tw_google_pending_public($session,$now+600)===null && !isset($session['google_pending']),'challenge expires at exactly ten minutes');
tw_google_set_pending($session,$wrongProfile,'link',$wrongId,'',$now);completion_clear_limits();
completion_reject(function()use(&$session,$now){tw_google_issue_link_otp($session,static function(){throw new RuntimeException('transport failure');},$now);},'google_link_send_failed','transport failure returns safe actionable error');
completion_check(!isset($session['google_pending']['code_hash']),'failed mail invalidates code');
tw_google_set_pending($session,$wrongProfile,'link',$wrongId,'',$now);completion_clear_limits();$code=completion_capture($session,$now);
$db->prepare('UPDATE tw_users SET email=? WHERE id=?')->execute(['changed-wrong@example.invalid',$wrongId]);
completion_reject(function()use(&$session,$code,$now){tw_google_verify_link_otp($session,$code,$now);},'google_identity_conflict','changed stored email invalidates successful code');
completion_check(!isset($session['google_pending']) && !$db->inTransaction(),'conflict clears pending and transaction');
$db->prepare('UPDATE tw_users SET email=? WHERE id=?')->execute(['wrong@example.invalid',$wrongId]);
tw_google_set_pending($session,$wrongProfile,'link',$wrongId,'',$now);completion_clear_limits();$code=completion_capture($session,$now);
$db->prepare('INSERT INTO tw_google_identities(google_sub,user_id,created_at) VALUES(?,?,?)')->execute(['a-competing-subject',$wrongId,gmdate('c')]);
completion_reject(function()use(&$session,$code,$now){tw_google_verify_link_otp($session,$code,$now);},'google_identity_conflict','concurrent identity link prevents overwrite');
completion_check($db->query('SELECT google_sub FROM tw_google_identities WHERE user_id='.$wrongId)->fetchColumn()==='a-competing-subject','conflict preserves previously linked Google identity');

$verifiedId=completion_user('verified@example.invalid');$verifiedProfile=completion_profile('subject-verified','verified@example.invalid');
$verifiedAt='2026-01-01T00:00:00+00:00';$db->prepare('INSERT INTO tw_email_verification(user_id,verified_at) VALUES(?,?)')->execute([$verifiedId,$verifiedAt]);
$session=[];tw_google_set_pending($session,$verifiedProfile,'link',$verifiedId,'',$now);completion_clear_limits();$code=completion_capture($session,$now);
completion_check(tw_google_verify_link_otp($session,$code,$now)===$verifiedId,'already-verified account still requires one-time first-link proof');
completion_check($db->query('SELECT verified_at FROM tw_email_verification WHERE user_id='.$verifiedId)->fetchColumn()===$verifiedAt,'linking preserves original email verification timestamp');

$rollbackId=completion_user('rollback@example.invalid');$rollbackProfile=completion_profile('subject-rollback','rollback@example.invalid');
$db->prepare('INSERT INTO tw_email_verification(user_id,code_hash,expires_at,attempts) VALUES(?,?,?,?)')->execute([$rollbackId,password_hash('777777',PASSWORD_DEFAULT),$now+600,2]);
$rollbackOtp=$db->query('SELECT * FROM tw_email_verification WHERE user_id='.$rollbackId)->fetch();
$session=[];tw_google_set_pending($session,$rollbackProfile,'link',$rollbackId,'',$now);completion_clear_limits();$code=completion_capture($session,$now);
$db->exec("CREATE TRIGGER fixture_link_write_failure BEFORE UPDATE ON tw_email_verification BEGIN SELECT RAISE(ABORT, 'synthetic verification write failure'); END");
completion_reject(function()use(&$session,$code,$now){tw_google_verify_link_otp($session,$code,$now);},'google_identity_conflict','failure after identity insertion rejects entire link');
completion_check((int)$db->query('SELECT COUNT(*) FROM tw_google_identities WHERE user_id='.$rollbackId)->fetchColumn()===0 && !$db->inTransaction(),'failed link transaction rolls back identity');
completion_check($db->query('SELECT * FROM tw_email_verification WHERE user_id='.$rollbackId)->fetch()===$rollbackOtp && !isset($session['google_pending']),'failed link preserves prior order OTP and clears pending');
$db->exec('DROP TRIGGER fixture_link_write_failure');

$throttleId=completion_user('throttle@example.invalid');$throttleProfile=completion_profile('subject-throttle','throttle@example.invalid');completion_clear_limits();
for($i=0;$i<20;$i++)completion_check(tw_google_user_limit('check',20,900,$throttleId),'global check limit accepts its bounded allowance');
$session=[];tw_google_set_pending($session,$throttleProfile,'link',$throttleId,'',$now);$_SERVER['REMOTE_ADDR']='192.0.2.80';
completion_reject(function()use(&$session,$now){tw_google_verify_link_otp($session,'123456',$now);},'google_link_rate','global check limit rejects another session and IP');
completion_check((int)$db->query('SELECT COUNT(*) FROM tw_google_identities WHERE user_id='.$throttleId)->fetchColumn()===0,'check throttling creates no identity');

$rateId=completion_user('rate@example.invalid');$rateProfile=completion_profile('subject-rate','rate@example.invalid');$session=[];
tw_google_set_pending($session,$rateProfile,'link',$rateId,'',$now);completion_clear_limits();$rateCode=completion_capture($session,$now);
completion_reject(function()use(&$session,$now){tw_google_issue_link_otp($session,static function(){},$now);},'google_link_rate','accidental resend is throttled');
completion_check(isset($session['google_pending']['code_hash']),'cooldown preserves already delivered linking code');
$_SERVER['REMOTE_ADDR']='192.0.2.11';$another=[];tw_google_set_pending($another,$rateProfile,'link',$rateId,'',$now);
completion_reject(fn()=>tw_google_issue_link_otp($another,static function(){},$now),'google_link_rate','per-user send throttle persists across sessions and IPs');
completion_check(!isset($another['google_pending']['code_hash']),'throttled send creates no usable code');
completion_check(tw_google_verify_link_otp($session,$rateCode,$now)===$rateId,'original delivered code still succeeds after cooldown rejection');
$session=['google_pending'=>['fixture'=>'old']];tw_google_begin_flow($session,'login',false,'',$now);
completion_check(!isset($session['google_pending']),'new Google OAuth clears any old pending challenge');
$future=[];tw_google_set_pending($future,$rateProfile,'link',$rateId,'',$now+1);
completion_check(tw_google_pending_public($future,$now)===null,'future-dated pending session is rejected');
$loggedIn=['user_id'=>$rateId,'google_pending'=>$another['google_pending']];
completion_check(tw_google_pending_public($loggedIn,$now)===null,'logged-in sessions cannot retain anonymous Google pending state');

require_once __DIR__.'/../includes/email-templates.php';$mail=tw_google_link_email_content('001234');
completion_check(str_contains($mail['html'],'001234') && str_contains($mail['text'],'001234'),'purpose-specific email preserves leading-zero code in both alternatives');
completion_check(str_contains($mail['html'],'LINK YOUR GOOGLE ACCOUNT') && str_contains($mail['text'],'linking code'),'link email explains Google linking purpose');
completion_check(!str_contains($mail['html'],'before placing an order') && !str_contains($mail['text'],'before placing an order'),'link email cannot be confused with order-verification OTP');
try{tw_google_link_email_content('<x>');throw new LogicException('invalid code accepted');}catch(InvalidArgumentException $e){completion_check(true,'link renderer rejects injected/non-digit OTP');}
completion_check((int)$db->query('SELECT COUNT(*) FROM tw_jobs')->fetchColumn()===0,'linking and signup queue no order notifications');
completion_check(count(array_filter(get_included_files(),static fn(string $file):bool=>str_ends_with(str_replace('\\','/',$file),'/storage/config.php')))===0,'unit checks never load private configuration');
echo "PASS: $checks isolated Google passwordless completion, purpose-bound OTP, ownership, consent, rate and email checks. No network or real mail used.\n";
