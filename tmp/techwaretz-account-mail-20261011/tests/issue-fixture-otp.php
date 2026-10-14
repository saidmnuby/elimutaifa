<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
putenv('TECHWARETZ_DB_DSN=sqlite:'.__DIR__.'/../storage/http-tests.sqlite');
require __DIR__.'/../includes/verification.php';
$id=(int)($argv[1]??0);
$q=tw_db()->prepare('SELECT id,email FROM tw_users WHERE id=?');$q->execute([$id]);$user=$q->fetch();
if(!$user||!preg_match('/^fixture-[a-f0-9]+@example\.invalid$/D',$user['email']))exit(1);
tw_issue_otp($user,static function($email,$code){echo $code;});
