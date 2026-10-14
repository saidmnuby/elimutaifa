<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/team_messages.php';
et_admin_boot();$user=et_require_admin();$db=et_db();
if($_SERVER['REQUEST_METHOD']!=='POST' || !et_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'')){http_response_code(403);exit('Reload before deleting.');}
try{et_message_require_owner($db,(int)$user['id']);$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT)?:0;if($id<1)throw new InvalidArgumentException('Invalid message.');et_message_delete_contribution($db,(int)$user['id'],$id);et_audit((int)$user['id'],'submission_deleted','submission',$id,'Moved to Deleted');et_flash('success','Message moved to Deleted.');et_redirect('./?status=all#community-inbox');}
catch(PDOException){http_response_code(503);exit('Message storage is unavailable. Try again.');}
catch(RuntimeException){http_response_code(403);exit('Only an owner can delete messages.');}
catch(InvalidArgumentException){http_response_code(422);exit('Invalid message.');}
