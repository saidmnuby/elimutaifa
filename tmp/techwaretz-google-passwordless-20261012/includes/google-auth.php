<?php
declare(strict_types=1);
require_once __DIR__.'/backend.php';

final class TwGoogleAuthException extends RuntimeException {
    public function __construct(public readonly string $reason = 'failed') {
        parent::__construct('Google sign-in could not be completed.');
    }
}

function tw_google_oauth_settings(): array {
    return [
        'client_id'=>tw_setting('google_oauth_client_id'),
        'client_secret'=>tw_setting('google_oauth_client_secret'),
        'redirect_uri'=>tw_setting('google_oauth_redirect_uri'),
    ];
}

function tw_google_oauth_ready(): bool {
    $settings=tw_google_oauth_settings();
    $uri=parse_url($settings['redirect_uri']);
    if (!is_array($uri) || !preg_match('/^[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$/D',$settings['client_id']) ||
        $settings['client_secret']==='' || strlen($settings['client_secret'])>2048 ||
        isset($uri['user']) || isset($uri['pass']) || isset($uri['query']) || isset($uri['fragment']) ||
        !str_ends_with($uri['path'] ?? '', '/google-auth.php')) return false;
    $host=strtolower($uri['host'] ?? '');
    return $host!=='' && (($uri['scheme'] ?? '')==='https' ||
        (($uri['scheme'] ?? '')==='http' && in_array($host,['localhost','127.0.0.1','[::1]'],true)));
}

/** Never infer an OAuth redirect from a request Host or forwarded header. */
function tw_google_request_origin_ok(): bool {
    if (!tw_google_oauth_ready()) return false;
    $configured=parse_url(tw_setting('google_oauth_redirect_uri'));
    $host=$_SERVER['HTTP_HOST'] ?? '';
    if (!is_string($host) || preg_match('/[\r\n]/',$host)) return false;
    $actual=parse_url('http://'.$host);
    $secure=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
    if (!is_array($actual) || isset($actual['user']) || isset($actual['pass']) || isset($actual['path']) ||
        isset($actual['query']) || isset($actual['fragment']) ||
        strtolower($actual['host'] ?? '')!==strtolower($configured['host'] ?? '') ||
        ($secure?'https':'http')!==($configured['scheme'] ?? '') ||
        (int)($actual['port'] ?? ($secure?443:80))!==(int)($configured['port'] ?? ($secure?443:80))) return false;
    return $secure || in_array($_SERVER['REMOTE_ADDR'] ?? '',['127.0.0.1','::1'],true);
}

function tw_google_begin_flow(array &$session, string $mode, bool $consent, string $next, ?int $now=null): string {
    unset($session['google_pending'],$session['google_oauth']);
    if (!tw_google_oauth_ready()) throw new TwGoogleAuthException('provider_unavailable');
    if (!in_array($mode,['login','register'],true) || !empty($session['user_id'])) throw new TwGoogleAuthException();
    if ($mode==='register' && !$consent) throw new TwGoogleAuthException('consent_required');
    $state=bin2hex(random_bytes(32));
    $verifier=rtrim(strtr(base64_encode(random_bytes(64)),'+/','-_'),'=');
    $session['google_oauth']=[
        'state'=>$state,'verifier'=>$verifier,'created_at'=>$now ?? time(),
        'mode'=>$mode,'consent'=>$consent,'next'=>$next==='order'?'order':'',
    ];
    $settings=tw_google_oauth_settings();
    return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
        'client_id'=>$settings['client_id'],'redirect_uri'=>$settings['redirect_uri'],
        'response_type'=>'code','scope'=>'openid email profile','state'=>$state,
        'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='),
        'code_challenge_method'=>'S256','prompt'=>'select_account',
    ],'', '&', PHP_QUERY_RFC3986);
}

function tw_google_take_flow(array &$session, string $state, ?int $now=null): array {
    $flow=$session['google_oauth'] ?? null;
    unset($session['google_oauth']);
    $time=$now ?? time();
    if (!is_array($flow) || !empty($session['user_id']) ||
        !is_string($flow['state'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D',$state) || !hash_equals($flow['state'],$state) ||
        !is_int($flow['created_at'] ?? null) || $flow['created_at']>$time || $flow['created_at']<$time-600 ||
        !is_string($flow['verifier'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{43,128}$/D',$flow['verifier']) ||
        !in_array($flow['mode'] ?? null,['login','register'],true) || !is_bool($flow['consent'] ?? null) ||
        !in_array($flow['next'] ?? null,['','order'],true)) throw new TwGoogleAuthException();
    return $flow;
}

/** Fixed Google endpoints, verified TLS, bounded responses, no provider diagnostics. */
function tw_google_login_http(string $url, ?array $body, string $token=''): array {
    if (($body!==null && $url!=='https://oauth2.googleapis.com/token') ||
        ($body===null && $url!=='https://openidconnect.googleapis.com/v1/userinfo')) throw new TwGoogleAuthException();
    $headers=$body===null?['Authorization: Bearer '.$token]:['Content-Type: application/x-www-form-urlencoded'];
    if (preg_match('/[\r\n]/',$token)) throw new TwGoogleAuthException();
    $response='';$curl=curl_init($url);
    curl_setopt_array($curl,[
        CURLOPT_CUSTOMREQUEST=>$body===null?'GET':'POST',CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_WRITEFUNCTION=>static function($handle,string $chunk)use(&$response):int {
            if (strlen($response)+strlen($chunk)>65536) return 0;
            $response.=$chunk;return strlen($chunk);
        },
    ]);
    if ($body!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($body));
    $ok=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    if ($ok===false || $status<200 || $status>=300) throw new TwGoogleAuthException();
    try {$decoded=json_decode($response,true,32,JSON_THROW_ON_ERROR);} catch(Throwable $e) {throw new TwGoogleAuthException();}
    if (!is_array($decoded)) throw new TwGoogleAuthException();
    return $decoded;
}

function tw_google_validate_profile(array $profile): array {
    $sub=$profile['sub'] ?? null;$email=$profile['email'] ?? null;
    if (!is_string($sub) || !preg_match('/^[A-Za-z0-9_-]{1,255}$/D',$sub) ||
        !is_string($email) || strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL) ||
        ($profile['email_verified'] ?? false)!==true) throw new TwGoogleAuthException();
    $name=is_string($profile['name'] ?? null)?trim($profile['name']):'';
    if (!preg_match('//u',$name)) throw new TwGoogleAuthException();
    return ['sub'=>$sub,'email'=>strtolower($email),'email_verified'=>true,'name'=>$name===''?'TechwareTz member':mb_substr($name,0,120,'UTF-8')];
}

/** Identity comes only from server-to-Google userinfo, never from a browser-supplied JWT. */
function tw_google_profile_for_code(string $code, array $flow, ?callable $http=null): array {
    if (!tw_google_oauth_ready() || $code==='' || strlen($code)>4096 || preg_match('/[\x00-\x20\x7f]/',$code) ||
        !is_string($flow['verifier'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{43,128}$/D',$flow['verifier'])) throw new TwGoogleAuthException();
    $send=$http ?? 'tw_google_login_http';$settings=tw_google_oauth_settings();
    try {
        $reply=$send('https://oauth2.googleapis.com/token',[
            'grant_type'=>'authorization_code','code'=>$code,'client_id'=>$settings['client_id'],
            'client_secret'=>$settings['client_secret'],'redirect_uri'=>$settings['redirect_uri'],'code_verifier'=>$flow['verifier'],
        ],'');
        // id_token and refresh_token are deliberately ignored and never stored.
        $access=$reply['access_token'] ?? null;
        if (!is_string($access) || $access==='' || strlen($access)>8192 || preg_match('/[\r\n]/',$access) ||
            strcasecmp((string)($reply['token_type'] ?? ''),'Bearer')!==0) throw new TwGoogleAuthException();
        return tw_google_validate_profile($send('https://openidconnect.googleapis.com/v1/userinfo',null,$access));
    } catch(Throwable $e) {throw new TwGoogleAuthException();}
}

function tw_google_customer(array $profile, string $mode, bool $consent): int {
    if (!in_array($mode,['login','register'],true)) throw new TwGoogleAuthException();
    $identity=tw_google_validate_profile($profile);$db=tw_db();$db->beginTransaction();
    try {
        $query=$db->prepare('SELECT u.id FROM tw_google_identities g JOIN tw_users u ON u.id=g.user_id WHERE g.google_sub=?');
        $query->execute([$identity['sub']]);$existing=$query->fetchColumn();
        if ($existing!==false) {$db->commit();return (int)$existing;}
        if ($mode!=='register' || !$consent) throw new TwGoogleAuthException('consent_required');
        $query=$db->prepare('SELECT id FROM tw_users WHERE email=?');$query->execute([$identity['email']]);
        if ($query->fetchColumn()!==false) throw new TwGoogleAuthException('account_exists');
        $db->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)')->execute([
            $identity['name'],$identity['email'],'!google-only',gmdate('c'),
        ]);
        $id=(int)$db->lastInsertId();
        $db->prepare('INSERT INTO tw_google_identities(google_sub,user_id,created_at) VALUES(?,?,?)')->execute([$identity['sub'],$id,gmdate('c')]);
        // Existing email OTP requirement applies to Google sign-ups as well.
        $db->prepare('INSERT INTO tw_email_verification(user_id) VALUES(?)')->execute([$id]);
        $db->commit();return $id;
    } catch(Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof TwGoogleAuthException) throw $e;
        if ($e instanceof PDOException && in_array((string)$e->getCode(),['23000','23505'],true)) throw new TwGoogleAuthException('account_exists');
        throw new TwGoogleAuthException();
    }
}

function tw_google_local_destination(array $flow, string $error=''): string {
    $parameters=[];
    if (($flow['mode'] ?? '')==='register') $parameters['mode']='register';
    if (($flow['next'] ?? '')==='order') $parameters['next']='order';
    if ($error!=='') $parameters['google_error']=in_array($error,['cancelled','failed','account_exists','provider_unavailable','consent_required','identity_conflict','signup_required'],true)?$error:'failed';
    return 'account.php'.($parameters?'?'.http_build_query($parameters):'');
}
