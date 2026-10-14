<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
et_admin_boot(); $user=et_require_admin(); $db=et_db();
if (!et_email_main_owner($db,(int)$user['id'])) { http_response_code(403); exit('Only the main owner can change message access.'); }
if ($_SERVER['REQUEST_METHOD']!=='POST' || !et_verify_csrf($_POST['csrf_token']??null)) { http_response_code(405); exit('Method not allowed'); }
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:0;
$access=is_string($_POST['message_access']??null)?$_POST['message_access']:'';
try {
    et_contribution_set_access($db,(int)$user['id'],$id,$access);
    et_audit((int)$user['id'],'contribution_access_updated','admin_user',$id,'Messages and contribution emails: '.($access==='1'?'allowed':'blocked'));
    et_flash('success','Message access updated. Contribution emails require a verified account email.');
} catch (RuntimeException|InvalidArgumentException $e) { et_flash('error',$e->getMessage()); }
et_redirect('./');
