<?php
declare(strict_types=1);
require __DIR__.'/includes/backend.php';
require_once __DIR__.'/includes/google-auth.php';
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function auth_reply(array $data,int $status=200): never {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
try {
    tw_session();
    if($_SERVER['REQUEST_METHOD']==='GET') auth_reply(['csrf'=>$_SESSION['csrf'],'user'=>tw_user(),'google_available'=>tw_google_oauth_ready()&&tw_google_request_origin_ok()]);
    if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: GET, POST');auth_reply(['error'=>'Method not allowed'],405);}
    if(!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))auth_reply(['error'=>'Refresh this page and try again.'],403);
    $raw=file_get_contents('php://input',false,null,0,4097);
    if($raw===false||strlen($raw)>4096)auth_reply(['error'=>'Request too large'],413);
    $data=json_decode($raw,true);if(!is_array($data))auth_reply(['error'=>'Invalid request'],422);
    $action=$data['action'] ?? '';
    if($action==='logout'){unset($_SESSION['user_id'],$_SESSION['user_active'],$_SESSION['google_oauth']);session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));auth_reply(['csrf'=>$_SESSION['csrf'],'user'=>null]);}
    if(in_array($action,['send_otp','verify_otp'],true)){
        $user=tw_user();if(!$user)auth_reply(['error'=>'Please sign in first.'],401);
        require_once __DIR__.'/includes/verification.php';
        if(!$user['email_verified']){
            if($action==='send_otp'){try{tw_issue_otp($user);}catch(RuntimeException $e){auth_reply(['error'=>$e->getMessage()],422);}}
            else {if(!tw_limit('otp-check',20,900,(string)$user['id']))auth_reply(['error'=>'Too many attempts. Please wait 15 minutes.'],429);
                if(!is_string($data['code']??null)||!tw_verify_otp((int)$user['id'],$data['code']))auth_reply(['error'=>'Invalid or expired code. Request a new code after five failed attempts.'],422);
                session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));
            }
        }
        auth_reply(['csrf'=>$_SESSION['csrf'],'user'=>tw_user()]);
    }
    if(!in_array($action,['register','login'],true))auth_reply(['error'=>'Invalid action'],422);
    if(!is_string($data['email'] ?? null)||!is_string($data['password'] ?? null))auth_reply(['error'=>'Email and password required.'],422);
    $email=strtolower(trim($data['email']));$password=$data['password'];
    if(strlen($email)>190||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)>72)auth_reply(['error'=>'Use a valid email and a password of at most 72 bytes.'],422);
    if(!tw_limit('auth-ip',20,900)||!tw_limit('auth-email',8,900,$email))auth_reply(['error'=>'Too many attempts. Please wait 15 minutes.'],429);
    $db=tw_db();
    if($action==='register') {
        $name=is_string($data['name'] ?? null)?trim($data['name']):'';
        if(mb_strlen($name)<2||mb_strlen($name)>120||strlen($password)<12||($data['consent'] ?? false)!==true)auth_reply(['error'=>'Enter your name, accept the terms and use a password of 12–72 bytes.'],422);
        try {$db->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)')->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),gmdate('c')]);$id=(int)$db->lastInsertId();}
        catch(PDOException $e){if(in_array((string)$e->getCode(),['23000','23505'],true))auth_reply(['error'=>'Unable to create an account with these details. Try signing in.'],409);throw $e;}
    } else {
        $q=$db->prepare('SELECT id,password_hash FROM tw_users WHERE email=?');$q->execute([$email]);$user=$q->fetch();
        // Perform a hash check even when no account matches.
        $valid=tw_password_matches($password,$user ?: null);
        if(!$user||!$valid)auth_reply(['error'=>'Email or password is incorrect.'],401);
        $id=(int)$user['id'];
    }
    unset($_SESSION['google_oauth']);session_regenerate_id(true);$_SESSION['user_id']=$id;$_SESSION['user_active']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));auth_reply(['csrf'=>$_SESSION['csrf'],'user'=>tw_user()],$action==='register'?201:200);
}catch(Throwable $e){auth_reply(['error'=>'Account service is temporarily unavailable.'],503);}
