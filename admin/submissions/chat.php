<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/team_messages.php';
et_admin_boot();$user=et_require_admin();$db=et_db();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    et_message_require_access($db,(int)$user['id']);
    if($_SERVER['REQUEST_METHOD']==='GET' && ($_GET['action']??'')==='contacts') {
        $contacts=et_message_contacts($db,(int)$user['id']);session_write_close();echo json_encode(['contacts'=>$contacts,'summary'=>et_message_summary($contacts)],JSON_THROW_ON_ERROR);exit;
    }
    $peer=filter_var($_GET['peer']??null,FILTER_VALIDATE_INT)?:0;
    if($_SERVER['REQUEST_METHOD']==='POST') {
        if(!et_verify_csrf(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:'')) {http_response_code(403);echo json_encode(['error'=>'Reload the page before sending.']);exit;}
        if(($_GET['peer']??'')==='all' && ($_POST['action']??'')!=='seen') {
            $text=is_string($_POST['body']??null)?$_POST['body']:'';
            $count=et_message_broadcast($db,(int)$user['id'],'team','',$text,is_string($_POST['nonce']??null)?$_POST['nonce']:'');echo json_encode(['messages'=>[['sender_id'=>(int)$user['id'],'sender_name'=>$user['display_name'],'body'=>trim($text),'time'=>et_admin_datetime(et_utc_now())]],'sent_count'=>$count]);exit;
        }
        if(($_POST['action']??'')==='seen') {
            $kind=$_POST['kind']??'';$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:0;
            if($kind==='team') {
                $messages=et_team_chat_read($db,(int)$user['id'],$id);$last=$messages?end($messages):null;
                $position=0;$seenNonce=$_POST['seen_nonce']??'';
                foreach($messages as $message)if(($message['nonce']??'')===$seenNonce)$position=(float)$message['order'];
                if($position===0)throw new InvalidArgumentException('Reload the conversation before marking it read.');
            } elseif($kind==='contribution') {
                $q=$db->prepare('SELECT id FROM submissions WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn()) throw new InvalidArgumentException('Message unavailable.');$position=(float)$id;
            } else throw new InvalidArgumentException('Invalid conversation.');
            et_message_seen($db,(int)$user['id'],$kind,$id,$position);echo json_encode(['ok'=>true]);exit;
        }
        if(($_POST['action']??'')==='delete'){
            et_message_delete_team($db,(int)$user['id'],$peer,is_string($_POST['message_nonce']??null)?$_POST['message_nonce']:'');
            et_audit((int)$user['id'],'team_message_deleted','admin_user',$peer,'Message hidden from conversation');
        }else et_team_chat_send($db,(int)$user['id'],$peer,is_string($_POST['body']??null)?$_POST['body']:'',is_string($_POST['nonce']??null)?$_POST['nonce']:'');
    } elseif($_SERVER['REQUEST_METHOD']!=='GET') {http_response_code(405);exit;}
    $items=et_team_chat_read($db,(int)$user['id'],$peer);
    $namesQuery=$db->prepare('SELECT id,display_name FROM admin_users WHERE id IN (?,?)');$namesQuery->execute([(int)$user['id'],$peer]);$names=[];
    foreach($namesQuery->fetchAll() as $member) $names[(int)$member['id']]=$member['display_name'];
    foreach($items as &$item) {$item['time']=et_admin_datetime($item['created_at']);$item['sender_name']=$names[(int)$item['sender_id']]??'Team member';}unset($item);
    session_write_close();echo json_encode(['messages'=>$items],JSON_THROW_ON_ERROR);
} catch(PDOException) {http_response_code(500);echo json_encode(['error'=>'Chat storage is unavailable. Try again shortly.']);}
catch(InvalidArgumentException $e) {http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);}
catch(RuntimeException $e) {http_response_code(403);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable) {http_response_code(500);echo json_encode(['error'=>'Chat is unavailable. Try again shortly.']);}
