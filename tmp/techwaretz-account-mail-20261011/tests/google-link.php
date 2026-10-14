<?php
declare(strict_types=1);
// Isolated fixtures only: no runtime config, filesystem records, provider, email or network.
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
putenv('TECHWARETZ_DB_DSN=sqlite::memory:');
putenv('TECHWARETZ_DB_USER=');putenv('TECHWARETZ_DB_PASSWORD=');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID=fixture.apps.googleusercontent.com');
putenv('TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET=synthetic-secret');
putenv('TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI=http://localhost/techwaretz/google-auth.php');
require __DIR__.'/../includes/google-auth.php';
$checks=0;
function link_check(bool $condition,string $label):void {
    global $checks;if (!$condition) throw new RuntimeException($label);$checks++;
}
function link_reject(callable $operation,string $reason,string $label):void {
    try {$operation();} catch(TwGoogleAuthException $error) {
        link_check($error->reason===$reason,$label.' returns safe expected reason');
        link_check(!str_contains($error->getMessage(),'synthetic-secret'),$label.' hides private diagnostics');return;
    }
    throw new RuntimeException($label.' was accepted');
}
function link_fixture(PDO $db,string $email,string $password):int {
    $db->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)')->execute(['Local fixture',$email,password_hash($password,PASSWORD_DEFAULT),gmdate('c')]);
    return (int)$db->lastInsertId();
}
function link_snapshot(PDO $db):array {
    $snapshot=[];foreach (['tw_users','tw_email_verification','tw_orders','tw_jobs'] as $table) $snapshot[$table]=$db->query('SELECT * FROM '.$table)->fetchAll();return $snapshot;
}
$db=tw_db();$now=1800000000;$password='synthetic-local-password';$email='local-fixture@example.invalid';
$localId=link_fixture($db,$email,$password);
$otherId=link_fixture($db,'other-local@example.invalid','other-synthetic-password');
$db->prepare('INSERT INTO tw_email_verification(user_id,code_hash,expires_at,attempts,verified_at) VALUES(?,?,?,?,?)')->execute([$localId,'synthetic-existing-otp-hash',$now+60,2,'2026-01-01T00:00:00+00:00']);
$db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,?,?,?,?,?,?)')->execute(['FIXTURE-LOCAL-ORDER',str_repeat('a',64),$localId,gmdate('c'),gmdate('c'),'received','fixture','{}']);
$snapshot=link_snapshot($db);
$profile=['sub'=>'fixture-password-link','email'=>'LOCAL-FIXTURE@example.invalid','email_verified'=>true,'name'=>'Upstream name','access_token'=>'must-not-be-retained','id_token'=>'must-not-be-retained'];
$session=[];
link_check(tw_google_offer_existing_link($session,$profile,$now),'verified provider callback offers proof for an eligible password account');
$proof=$session['google_link_pending'];
link_check(count($proof)===4 && array_keys($proof)===['sub','target_id','email','created_at'] && $proof['target_id']===$localId && $proof['email']===$email,'proof contains only subject, target ID, normalized email and timestamp');
link_check(!str_contains(json_encode($proof,JSON_THROW_ON_ERROR),'must-not-be-retained'),'proof retains no provider tokens or full profile');
link_check(tw_google_pending_link($session,$now+599)===$proof && tw_google_pending_link($session,$now+600)===$proof && $session['google_link_pending']['created_at']===$now,'availability reads preserve the original lifetime through the ten-minute boundary');
foreach ([['sub'=>''],['sub'=>str_repeat('s',256)],['target_id'=>(string)$localId],['target_id'=>0],['email'=>'LOCAL-FIXTURE@example.invalid'],['email'=>' '.$email],['email'=>'not-email'],['created_at'=>(string)$now],['created_at'=>$now+1],['access_token'=>'unwanted-extra']] as $invalid) {
    $bad=['google_link_pending'=>array_replace($proof,$invalid)];
    link_check(tw_google_pending_link($bad,$now)===null && !isset($bad['google_link_pending']),'malformed, excessive or future-dated proof is cleared');
}
$bad=['google_link_pending'=>'invalid'];
link_check(tw_google_pending_link($bad,$now)===null && !isset($bad['google_link_pending']),'non-array proof is cleared');
$bad=['google_link_pending'=>$proof];unset($bad['google_link_pending']['email']);
link_check(tw_google_pending_link($bad,$now)===null,'incomplete proof is cleared');
$expired=['google_link_pending'=>$proof];
link_check(tw_google_pending_link($expired,$now+601)===null && !isset($expired['google_link_pending']),'expired proof is removed');
$active=['user_id'=>$localId,'google_link_pending'=>$proof];
link_check(tw_google_pending_link($active,$now)===null && !isset($active['google_link_pending']),'authenticated session cannot keep pending proof');
link_check(!tw_google_offer_existing_link($active,$profile,$now),'active customer session cannot be replaced by a linking offer');
$missing=[];
link_check(!tw_google_offer_existing_link($missing,array_replace($profile,['email'=>'missing@example.invalid']),$now),'unknown email cannot create pending password proof');
link_reject(fn()=>tw_google_customer($profile,'login',false),'account_exists','Google login collision with local account');
link_reject(fn()=>tw_google_customer(array_replace($profile,['email'=>'new@example.invalid']),'login',false),'consent_required','Google login for unregistered email');
link_reject(fn()=>tw_google_customer($profile,'register',false),'consent_required','Google registration without terms');

$wrong=['google_link_pending'=>$proof];
link_reject(function()use(&$wrong,$email,$now){tw_google_password_customer($wrong,$email,'wrong-password',true,$now+1);},'password_incorrect','wrong local password');
link_check($wrong['google_link_pending']===$proof && !$db->inTransaction(),'failed password preserves original proof and closes transaction');
link_reject(function()use(&$wrong,$now){tw_google_password_customer($wrong,'missing@example.invalid','wrong-password',true,$now+2);},'password_incorrect','unknown password account');
$unchecked=['google_link_pending'=>$proof];
link_check(tw_google_password_customer($unchecked,$email,$password,false,$now+1)===$localId && !isset($unchecked['google_link_pending']),'unchecked correct password signs in normally and clears proof');
link_check((int)$db->query('SELECT COUNT(*) FROM tw_google_identities')->fetchColumn()===0,'unchecked login creates no identity');
$different=['google_link_pending'=>$proof];
link_reject(function()use(&$different,$now){tw_google_password_customer($different,'other-local@example.invalid','other-synthetic-password',true,$now+1);},'link_conflict','correct password of different account');
link_check(!isset($different['google_link_pending']) && !$db->inTransaction(),'different account consumes proof without authenticating or linking');
$expired=['google_link_pending'=>$proof];
link_reject(function()use(&$expired,$email,$password,$now){tw_google_password_customer($expired,$email,$password,true,$now+601);},'link_expired','correct password with expired proof');
link_check(!isset($expired['google_link_pending']),'expired checked request never falls back to normal login');

$session=['google_link_pending'=>$proof];
link_check(tw_google_password_customer($session,$email,$password,true,$now+4)===$localId,'correct checked password links to the same customer ID');
link_check(!isset($session['google_link_pending']) && !$db->inTransaction(),'successful linking consumes proof and commits');
$query=$db->prepare('SELECT user_id FROM tw_google_identities WHERE google_sub=?');$query->execute([$proof['sub']]);
link_check((int)$query->fetchColumn()===$localId,'validated subject maps to intended existing customer');
link_check(link_snapshot($db)===$snapshot,'linking changes no password, name, email, OTP, order or notification state');
$query=$db->prepare('SELECT password_hash FROM tw_users WHERE id=?');$query->execute([$localId]);
link_check(tw_password_matches($password,['password_hash'=>$query->fetchColumn()]) && tw_google_customer($profile,'login',false)===$localId,'unchanged local password and future Google login resolve the same customer');
link_reject(function()use(&$session,$email,$password,$now){tw_google_password_customer($session,$email,$password,true,$now+5);},'link_expired','replayed consumed proof');
$linked=[];
link_check(!tw_google_offer_existing_link($linked,array_replace($profile,['sub'=>'new-subject']),$now),'existing mapping cannot be replaced by a different Google subject');
$otherProfile=array_replace($profile,['sub'=>'fixture-other-subject','email'=>'other-local@example.invalid']);
$subjectConflict=[];
link_check(!tw_google_offer_existing_link($subjectConflict,array_replace($otherProfile,['sub'=>$profile['sub']]),$now),'subject mapped to another customer cannot create proof');
$googleProfile=array_replace($profile,['sub'=>'fixture-google-only','email'=>'google-only@example.invalid']);
tw_google_customer($googleProfile,'register',true);
$googleOnly=[];
link_check(!tw_google_offer_existing_link($googleOnly,array_replace($googleProfile,['sub'=>'new-google-subject']),$now),'Google-only sentinel cannot be used for password linking');
$snapshotAfterGoogle=link_snapshot($db);

// Both UNIQUE directions may change between provider callback and password login.
$raced=[];link_check(tw_google_offer_existing_link($raced,$otherProfile,$now),'eligible other account receives pending proof');
$db->prepare('INSERT INTO tw_google_identities(google_sub,user_id,created_at) VALUES(?,?,?)')->execute(['fixture-mapped-after-callback',$otherId,gmdate('c')]);
link_reject(function()use(&$raced,$now){tw_google_password_customer($raced,'other-local@example.invalid','other-synthetic-password',true,$now+1);},'link_conflict','target mapping introduced after callback');
$query=$db->prepare('SELECT google_sub FROM tw_google_identities WHERE user_id=?');$query->execute([$otherId]);
link_check($query->fetchColumn()==='fixture-mapped-after-callback' && !isset($raced['google_link_pending']),'target collision preserves existing mapping and consumes proof');
$db->prepare('DELETE FROM tw_google_identities WHERE user_id=?')->execute([$otherId]);
$raced=[];tw_google_offer_existing_link($raced,$otherProfile,$now);
$db->prepare('INSERT INTO tw_google_identities(google_sub,user_id,created_at) VALUES(?,?,?)')->execute([$otherProfile['sub'],$otherId,gmdate('c')]);
link_reject(function()use(&$raced,$now){tw_google_password_customer($raced,'other-local@example.invalid','other-synthetic-password',true,$now+1);},'link_conflict','subject mapped after callback');
$db->prepare('DELETE FROM tw_google_identities WHERE user_id=?')->execute([$otherId]);

$identityBefore=$db->query('SELECT * FROM tw_google_identities ORDER BY google_sub')->fetchAll();
$raced=[];tw_google_offer_existing_link($raced,$otherProfile,$now);
$db->exec("CREATE TRIGGER fixture_link_failure BEFORE INSERT ON tw_google_identities BEGIN SELECT RAISE(ABORT, 'synthetic failure'); END");
link_reject(function()use(&$raced,$now){tw_google_password_customer($raced,'other-local@example.invalid','other-synthetic-password',true,$now+1);},'link_conflict','identity insertion failure');
link_check(!$db->inTransaction() && !isset($raced['google_link_pending']) && $db->query('SELECT * FROM tw_google_identities ORDER BY google_sub')->fetchAll()===$identityBefore,'failed insertion rolls back and consumes proof');
$db->exec('DROP TRIGGER fixture_link_failure');
$raced=[];tw_google_offer_existing_link($raced,$otherProfile,$now);
$db->exec("CREATE TRIGGER fixture_link_unique_race BEFORE INSERT ON tw_google_identities BEGIN INSERT INTO tw_google_identities(google_sub,user_id,created_at) VALUES(NEW.google_sub,NEW.user_id,NEW.created_at); END");
link_reject(function()use(&$raced,$now){tw_google_password_customer($raced,'other-local@example.invalid','other-synthetic-password',true,$now+1);},'link_conflict','unique collision during insertion');
link_check(!$db->inTransaction() && !isset($raced['google_link_pending']) && $db->query('SELECT * FROM tw_google_identities ORDER BY google_sub')->fetchAll()===$identityBefore,'unique race rolls back all identity writes');
$db->exec('DROP TRIGGER fixture_link_unique_race');

// Re-read target identity inside the transaction, including changes made after proof creation.
$raced=[];tw_google_offer_existing_link($raced,$otherProfile,$now);
$db->prepare('UPDATE tw_users SET email=? WHERE id=?')->execute(['changed@example.invalid',$otherId]);
link_reject(function()use(&$raced,$now){tw_google_password_customer($raced,'changed@example.invalid','other-synthetic-password',true,$now+1);},'link_conflict','target email changed after callback');
$db->prepare('UPDATE tw_users SET email=? WHERE id=?')->execute(['other-local@example.invalid',$otherId]);
$start=['google_link_pending'=>$proof];tw_google_begin_flow($start,'login',false,'',$now+1);
link_check(!isset($start['google_link_pending']) && isset($start['google_oauth']),'accepted provider start clears old proof');
$start=['google_link_pending'=>$proof];
link_reject(function()use(&$start,$now){tw_google_begin_flow($start,'register',false,'',$now+1);},'consent_required','rejected provider start');
link_check($start['google_link_pending']===$proof,'rejected provider start does not extend or replace proof');
link_check(link_snapshot($db)===$snapshotAfterGoogle,'all collision, rollback and race checks preserve customer, OTP and order state');
link_check(count(array_filter(get_included_files(),static fn(string $file):bool=>str_ends_with(str_replace('\\','/',$file),'/storage/config.php')))===0,'tests never read runtime private configuration');
echo 'PASS: '.$checks." isolated pending-proof, password, consent, expiry, replay, uniqueness and rollback checks. No network, email or live database used.\n";
