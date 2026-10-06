<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
et_admin_boot(); $user=et_require_admin(); $db=et_db();
if (!et_email_main_owner($db,(int)$user['id'])) {
    http_response_code(403); exit('Only the main owner can change system email access.');
}
if ($_SERVER['REQUEST_METHOD']!=='POST' || !et_verify_csrf($_POST['csrf_token']??null)) {
    http_response_code(405); exit('Method not allowed');
}
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
$access=(string)($_POST['email_access']??'');
$q=$db->prepare("SELECT id FROM admin_users WHERE id=? AND role='owner' AND deleted_at IS NULL"); $q->execute([$id]);
if (!$id || !in_array($access,['0','1'],true) || !$q->fetch()) {
    et_flash('error','The email access update is not valid.'); et_redirect('./');
}
et_email_save($db,'admin_email_system_access_'.$id,$access);
et_audit((int)$user['id'],'system_email_access_updated','admin_user',(int)$id,'System emails: '.($access==='1'?'allowed':'blocked'));
et_flash('success','System email access updated. A verified email is required to receive notifications.');
et_redirect('./');
