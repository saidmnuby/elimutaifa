<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/team_messages.php';
et_admin_boot();$user=et_require_admin();$db=et_db();
if(!et_contribution_access($db,(int)$user['id'])) {http_response_code(403);exit('Message access is blocked.');}
if($_SERVER['REQUEST_METHOD']!=='POST' || !et_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'')) {http_response_code(405);exit('Method not allowed');}
try {
    $fields=[];foreach(['to','subject','body','nonce'] as $field) $fields[$field]=is_string($_POST[$field]??null)?$_POST[$field]:'';
    $card=[];$guide=is_string($_POST['education_guide']??null)?$_POST['education_guide']:'';
    if($guide!==''){require_once dirname(__DIR__,2).'/includes/education_messages.php';$choices=et_education_message_choices($db);if(!isset($choices[$guide]))throw new InvalidArgumentException('That year/cycle is no longer published. Choose another.');$card=$choices[$guide];$fields['subject']=$card['subject'];$fields['body']=$card['body'];}
    if(($_POST['audience']??'')==='all-community') {
        $count=et_message_broadcast($db,(int)$user['id'],'community',$fields['subject'],$fields['body'],$fields['nonce'],null,$card);
    } else {et_message_email_queue($db,(int)$user['id'],$fields['to'],$fields['subject'],$fields['body'],$fields['nonce'],null,$card);$count=1;}
    et_audit((int)$user['id'],'staff_email_queued','admin_user',(int)$user['id'],'Email queued from Messages');
    et_flash('success',$count.' recipient(s) queued using the system email. Track delivery in Your sent emails.');
    et_redirect('./?draft_sent='.rawurlencode($fields['nonce']).'#email-compose');
} catch(PDOException) {et_flash('error','Email could not be queued. Try again shortly.');}
catch(InvalidArgumentException|RuntimeException $e) {et_flash('error',$e->getMessage());}
et_redirect('./#email-compose');
