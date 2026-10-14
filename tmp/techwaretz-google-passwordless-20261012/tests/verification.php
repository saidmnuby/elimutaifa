<?php
declare(strict_types=1);
putenv('TECHWARETZ_DB_DSN=sqlite::memory:');
require __DIR__.'/../includes/verification.php';
function check(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
$user=['id'=>1,'email'=>'fixture@example.test'];$code='';
tw_issue_otp($user,function($email,$value)use(&$code){$code=$value;});
$row=tw_db()->query('SELECT * FROM tw_email_verification')->fetch();
check(strlen($code)===6&&$row['code_hash']!==$code,'six digit code stored hashed');
check(!tw_verify_otp(1,'invalid'),'invalid format rejected');
check(tw_verify_otp(1,$code),'correct code verifies');
check(!tw_verify_otp(1,$code),'replay rejected');
$user['id']=2;tw_issue_otp($user,function($email,$value)use(&$code){$code=$value;});
tw_db()->exec('UPDATE tw_email_verification SET expires_at=0 WHERE user_id=2');
check(!tw_verify_otp(2,$code),'expired code rejected');
$user['id']=3;tw_issue_otp($user,function($email,$value)use(&$code){$code=$value;});
$wrong=$code==='000000'?'111111':'000000';for($i=0;$i<5;$i++)check(!tw_verify_otp(3,$wrong),'wrong code rejected');
check(!tw_verify_otp(3,$code),'attempt limit enforced');
try{tw_issue_otp($user,fn()=>null);throw new LogicException('resend accepted');}catch(RuntimeException $e){check(!$e instanceof LogicException,'resend cooldown enforced');}
$user['id']=4;try{tw_issue_otp($user,function(){throw new RuntimeException('transport failed');});}catch(RuntimeException $e){}
check(tw_db()->query('SELECT code_hash FROM tw_email_verification WHERE user_id=4')->fetchColumn()===null,'failed delivery invalidates code');
