<?php
declare(strict_types=1);
require __DIR__.'/includes/google-auth.php';
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
function google_auth_reply(array $data,int $status): never {
    header('Content-Type: application/json; charset=utf-8');http_response_code($status);
    echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;
}
$flow=[];
$profile=null;
try {
    tw_session();
    if (($_GET['action'] ?? '')==='start') {
        if ($_SERVER['REQUEST_METHOD']!=='POST') {header('Allow: POST');google_auth_reply(['error'=>'Method not allowed.'],405);}
        if (!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) google_auth_reply(['error'=>'Refresh this page and try again.'],403);
        if (!tw_google_oauth_ready() || !tw_google_request_origin_ok()) google_auth_reply(['error'=>'Google sign-in is currently unavailable. Please use email.'],503);
        $raw=file_get_contents('php://input',false,null,0,2049);
        if ($raw===false || strlen($raw)>2048) google_auth_reply(['error'=>'Request too large.'],413);
        $data=json_decode($raw,true);
        if (!is_array($data) || !is_string($data['mode'] ?? null) || !is_bool($data['consent'] ?? null) ||
            !is_string($data['next'] ?? '')) google_auth_reply(['error'=>'Invalid request.'],422);
        if (!tw_limit('google-start',10,900)) google_auth_reply(['error'=>'Too many attempts. Please wait 15 minutes.'],429);
        $url=tw_google_begin_flow($_SESSION,$data['mode'],$data['consent'],$data['next'] ?? '');
        google_auth_reply(['url'=>$url],200);
    }
    if ($_SERVER['REQUEST_METHOD']!=='GET') {header('Allow: GET');google_auth_reply(['error'=>'Method not allowed.'],405);}
    $state=is_string($_GET['state'] ?? null)?$_GET['state']:'';
    $flow=tw_google_take_flow($_SESSION,$state);
    if (!tw_google_oauth_ready() || !tw_google_request_origin_ok()) throw new TwGoogleAuthException('provider_unavailable');
    if (isset($_GET['iss']) && $_GET['iss']!=='https://accounts.google.com') throw new TwGoogleAuthException();
    if (isset($_GET['error'])) throw new TwGoogleAuthException($_GET['error']==='access_denied'?'cancelled':'failed');
    $code=is_string($_GET['code'] ?? null)?$_GET['code']:'';
    $profile=tw_google_profile_for_code($code,$flow);
    $id=tw_google_customer($profile,$flow['mode'],$flow['consent']===true);
    unset($_SESSION['google_link_pending']);session_regenerate_id(true);$_SESSION['user_id']=$id;$_SESSION['user_active']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));
    header('Location: '.tw_google_local_destination($flow),true,303);exit;
} catch(Throwable $e) {
    $reason=$e instanceof TwGoogleAuthException?$e->reason:'failed';
    if (($_GET['action'] ?? '')==='start') google_auth_reply(['error'=>$reason==='consent_required'?'Accept the service and privacy terms before creating an account.':'Google sign-in could not be completed. Please try again.'],422);
    // $profile exists only after a consumed state, PKCE code exchange and verified userinfo.
    if ($reason==='account_exists' && is_array($profile) &&
        (($flow['mode'] ?? '')==='login' || (($flow['mode'] ?? '')==='register' && ($flow['consent'] ?? false)===true))) {
        try {
            if (tw_google_offer_existing_link($_SESSION,$profile)) {
                session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));
            }
        } catch(Throwable $linkError) {unset($_SESSION['google_link_pending']);}
    }
    header('Location: '.tw_google_local_destination($flow,$reason),true,303);exit;
}
