<?php
declare(strict_types=1);
require_once __DIR__.'/google-auth.php';

final class TwGoogleCompletionException extends RuntimeException {
    public function __construct(public readonly string $reason, public readonly int $status=422) {
        parent::__construct(match($reason) {
            'google_pending_expired'=>'Your Google sign-in session has expired. Please continue with Google again.',
            'google_link_rate'=>'Too many attempts. Please wait before trying again.',
            'google_link_send_failed'=>'The linking code could not be sent. Please try again later.',
            'google_link_code_invalid'=>'Invalid or expired linking code. Request a new code after five failed attempts.',
            'google_identity_conflict'=>'This account cannot be linked to this Google account. Please use the Google account already linked.',
            'consent_required'=>'Accept the service and privacy terms before creating an account.',
            default=>'Google sign-in could not be completed. Please try again.',
        });
    }
}

/** Trusted profile is obtained by our server from Google; no browser profile is accepted. */
function tw_google_set_pending(array &$session,array $profile,string $kind,?int $userId,string $next='',?int $now=null): void {
    unset($session['google_pending']);
    if (!empty($session['user_id']) || !in_array($kind,['link','register'],true) ||
        ($kind==='link' && (!$userId || $userId<1)) || ($kind==='register' && $userId!==null)) throw new TwGoogleAuthException();
    $time=$now ?? time();
    $session['google_pending']=[
        'kind'=>$kind,'profile'=>tw_google_validate_profile($profile),'user_id'=>$userId,
        'next'=>$next==='order'?'order':'','created_at'=>$time,'expires_at'=>$time+600,
    ];
}

function tw_google_pending(array &$session,?int $now=null): ?array {
    $pending=$session['google_pending'] ?? null;$time=$now ?? time();
    $valid=is_array($pending) && empty($session['user_id']) &&
        in_array($pending['kind'] ?? null,['link','register'],true) &&
        is_array($pending['profile'] ?? null) && is_int($pending['created_at'] ?? null) &&
        is_int($pending['expires_at'] ?? null) && $pending['created_at']<=$time &&
        $pending['expires_at']===$pending['created_at']+600 && $pending['expires_at']>$time &&
        in_array($pending['next'] ?? null,['','order'],true) &&
        (($pending['kind']==='link' && is_int($pending['user_id'] ?? null) && $pending['user_id']>0) ||
         ($pending['kind']==='register' && array_key_exists('user_id',$pending) && $pending['user_id']===null));
    if ($valid) {
        try {$profile=tw_google_validate_profile($pending['profile']);$valid=$profile===$pending['profile'];}
        catch(Throwable $e) {$valid=false;}
    }
    if (!$valid) {unset($session['google_pending']);return null;}
    return $pending;
}

function tw_google_email_hint(string $email): string {
    [$local,$domain]=explode('@',$email,2);
    return mb_substr($local,0,1,'UTF-8').'***@'.$domain;
}

/** Only these two fields may leave the session; never return profile, subject or target id. */
function tw_google_pending_public(array &$session,?int $now=null): ?array {
    $pending=tw_google_pending($session,$now);
    return $pending===null?null:['kind'=>$pending['kind'],'email_hint'=>tw_google_email_hint($pending['profile']['email'])];
}

function tw_google_require_pending(array &$session,string $kind,?int $now=null): array {
    $pending=tw_google_pending($session,$now);
    if (!$pending || $pending['kind']!==$kind) throw new TwGoogleCompletionException('google_pending_expired',410);
    return $pending;
}

/** Subject ownership wins over email; equal emails alone never grant access. */
function tw_google_resolve_customer(array $profile,array $flow,array &$session,?int $now=null): ?int {
    unset($session['google_pending']);
    $profile=tw_google_validate_profile($profile);$db=tw_db();
    $q=$db->prepare('SELECT u.id FROM tw_google_identities g JOIN tw_users u ON u.id=g.user_id WHERE g.google_sub=?');
    $q->execute([$profile['sub']]);$linked=$q->fetchColumn();
    if ($linked!==false) return (int)$linked;
    $q=$db->prepare('SELECT id FROM tw_users WHERE email=?');$q->execute([$profile['email']]);$existing=$q->fetchColumn();
    if ($existing!==false) {
        $q=$db->prepare('SELECT google_sub FROM tw_google_identities WHERE user_id=?');$q->execute([(int)$existing]);
        if ($q->fetchColumn()!==false) throw new TwGoogleAuthException('identity_conflict');
        tw_google_set_pending($session,$profile,'link',(int)$existing,$flow['next'] ?? '',$now);return null;
    }
    if (($flow['mode'] ?? '')==='login') throw new TwGoogleAuthException('signup_required');
    if (($flow['mode'] ?? '')!=='register' || ($flow['consent'] ?? false)!==true) {
        tw_google_set_pending($session,$profile,'register',null,$flow['next'] ?? '',$now);return null;
    }
    try {return tw_google_customer($profile,'register',true);}
    catch(TwGoogleAuthException $e) {
        // A simultaneous registration never overwrites or signs in to a different account.
        if ($e->reason!=='account_exists') throw $e;
        $q=$db->prepare('SELECT id FROM tw_users WHERE email=?');$q->execute([$profile['email']]);$existing=$q->fetchColumn();
        if ($existing===false) throw $e;
        tw_google_set_pending($session,$profile,'link',(int)$existing,$flow['next'] ?? '',$now);return null;
    }
}

function tw_google_pending_destination(array $flow,array $pending): string {
    $parameters=[($pending['kind'] ?? '')==='link'?'google_link':'google_signup'=>'1'];
    if (($flow['next'] ?? '')==='order') $parameters['next']='order';
    return 'account.php?'.http_build_query($parameters);
}

/** Global user throttle complements tw_limit's per-IP throttle across different sessions/IPs. */
function tw_google_user_limit(string $purpose,int $maximum,int $seconds,int $userId): bool {
    $db=tw_db();$bucket=hash('sha256','google-global|'.$purpose.'|'.$userId);$db->beginTransaction();
    try {
        $sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT OR IGNORE':'INSERT IGNORE';
        $db->prepare("$sql INTO tw_limits(bucket,attempts,since_at) VALUES(?,0,?)")->execute([$bucket,time()]);
        $db->prepare('UPDATE tw_limits SET attempts=0,since_at=? WHERE bucket=? AND since_at<?')->execute([time(),$bucket,time()-$seconds]);
        $db->prepare('UPDATE tw_limits SET attempts=attempts+1 WHERE bucket=?')->execute([$bucket]);
        $q=$db->prepare('SELECT attempts FROM tw_limits WHERE bucket=?');$q->execute([$bucket]);
        $count=(int)$q->fetchColumn();$db->commit();return $count<=$maximum;
    } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
}

function tw_google_link_target(array &$session,array $pending): array {
    $db=tw_db();$lock=$db->inTransaction() && $db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='sqlite'?' FOR UPDATE':'';
    $q=$db->prepare('SELECT id,email FROM tw_users WHERE id=?'.$lock);$q->execute([$pending['user_id']]);$user=$q->fetch();
    $q=$db->prepare('SELECT google_sub,user_id FROM tw_google_identities WHERE google_sub=? OR user_id=?');
    $q->execute([$pending['profile']['sub'],$pending['user_id']]);
    if (!$user || $user['email']!==$pending['profile']['email'] || $q->fetch()) {
        unset($session['google_pending']);throw new TwGoogleCompletionException('google_identity_conflict',409);
    }
    return $user;
}

function tw_google_issue_link_otp(array &$session,?callable $transport=null,?int $now=null): void {
    $pending=tw_google_require_pending($session,'link',$now);
    $user=tw_google_link_target($session,$pending);
    if (!tw_limit('google-link-send-ip',10,3600) ||
        !tw_google_user_limit('send-minute',1,60,(int)$user['id']) || !tw_google_user_limit('send-hour',5,3600,(int)$user['id']))
        throw new TwGoogleCompletionException('google_link_rate',429);
    // A cooldown preserves the delivered code. An actual replacement send invalidates it first.
    unset($session['google_pending']['code_hash'],$session['google_pending']['otp_expires_at'],$session['google_pending']['attempts']);
    require_once __DIR__.'/notifications.php';
    if ($transport===null && !tw_email_ready()) throw new TwGoogleCompletionException('google_link_send_failed');
    $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
    $hash=password_hash(tw_google_link_proof($pending,$code),PASSWORD_DEFAULT);$time=$now ?? time();
    $session['google_pending']['code_hash']=$hash;
    $session['google_pending']['otp_expires_at']=min($pending['expires_at'],$time+600);
    $session['google_pending']['attempts']=0;
    try {
        if ($transport!==null) $transport($user['email'],$code);
        else {
            $mail=tw_mailer();$mail->addAddress($user['email']);$mail->Subject='TechwareTz — link your Google account';
            $content=tw_google_link_email_content($code);$mail->isHTML(true);$mail->Body=$content['html'];$mail->AltBody=$content['text'];$mail->send();
        }
    } catch(Throwable $e) {
        unset($session['google_pending']['code_hash'],$session['google_pending']['otp_expires_at'],$session['google_pending']['attempts']);
        throw new TwGoogleCompletionException('google_link_send_failed');
    }
}

function tw_google_verify_link_otp(array &$session,string $code,?int $now=null): int {
    $pending=tw_google_require_pending($session,'link',$now);
    if (!tw_limit('google-link-check-ip',30,900) || !tw_google_user_limit('check',20,900,$pending['user_id']))
        throw new TwGoogleCompletionException('google_link_rate',429);
    $attempts=is_int($pending['attempts'] ?? null)?$pending['attempts']:5;
    $session['google_pending']['attempts']=$attempts+1;
    $ok=$attempts<5 && preg_match('/^[0-9]{6}$/D',$code) && is_string($pending['code_hash'] ?? null) &&
        is_int($pending['otp_expires_at'] ?? null) && $pending['otp_expires_at']>($now ?? time()) && password_verify(tw_google_link_proof($pending,$code),$pending['code_hash']);
    if (!$ok) {
        if ($attempts+1>=5) unset($session['google_pending']['code_hash'],$session['google_pending']['otp_expires_at']);
        throw new TwGoogleCompletionException('google_link_code_invalid');
    }
    $db=tw_db();$db->beginTransaction();
    try {
        tw_google_link_target($session,$pending);
        $db->prepare('INSERT INTO tw_google_identities(google_sub,user_id,created_at) VALUES(?,?,?)')
            ->execute([$pending['profile']['sub'],$pending['user_id'],gmdate('c')]);
        $sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT OR IGNORE':'INSERT IGNORE';
        $db->prepare("$sql INTO tw_email_verification(user_id) VALUES(?)")->execute([$pending['user_id']]);
        $db->prepare('UPDATE tw_email_verification SET verified_at=COALESCE(verified_at,?),code_hash=NULL,expires_at=0,attempts=0 WHERE user_id=?')
            ->execute([gmdate('c'),$pending['user_id']]);
        $db->commit();unset($session['google_pending']);return $pending['user_id'];
    } catch(Throwable $e) {
        if ($db->inTransaction())$db->rollBack();
        unset($session['google_pending']);
        if ($e instanceof TwGoogleCompletionException)throw $e;
        throw new TwGoogleCompletionException('google_identity_conflict',409);
    }
}

function tw_google_link_proof(array $pending,string $code): string {
    // Fixed-length digest avoids password_hash's byte limit and binds code to the exact purpose and identity.
    return hash('sha256',json_encode(['google-link-v1',$pending['profile']['sub'],$pending['user_id'],$pending['profile']['email'],$code],JSON_THROW_ON_ERROR));
}

function tw_google_complete_signup(array &$session,bool $consent,?int $now=null): ?int {
    $pending=tw_google_require_pending($session,'register',$now);
    if (!$consent) throw new TwGoogleCompletionException('consent_required');
    if (!tw_limit('google-signup-complete',10,900)) throw new TwGoogleCompletionException('google_link_rate',429);
    // Resolver rechecks sub/email after consent, so concurrent creation safely requests first-link OTP.
    return tw_google_resolve_customer($pending['profile'],['mode'=>'register','consent'=>true,'next'=>$pending['next']],$session,$now);
}

function tw_google_finish_session(int $userId): void {
    unset($_SESSION['google_oauth'],$_SESSION['google_pending']);session_regenerate_id(true);
    $_SESSION['user_id']=$userId;$_SESSION['user_active']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));
}
