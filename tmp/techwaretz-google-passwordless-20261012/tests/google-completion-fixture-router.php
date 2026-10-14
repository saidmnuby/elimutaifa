<?php
declare(strict_types=1);

// Copied to a private temporary fixture root by google-completion-http.php.
// It never serves the real TechwareTz application or its storage directory.
if (PHP_SAPI !== 'cli-server' || getenv('TW_GOOGLE_COMPLETION_FIXTURE') !== '1' ||
    !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404); exit;
}
require __DIR__.'/environment.php';
session_save_path(__DIR__.'/sessions');
$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/_health') { header('Content-Type: text/plain'); echo 'synthetic-google-completion'; exit; }

function fixture_profiles(): array {
    return [
        'fixture-local' => ['sub'=>'fixture-passwordless-local','email'=>'target@example.invalid','name'=>'Synthetic target','email_verified'=>true],
        'fixture-new' => ['sub'=>'fixture-passwordless-new','email'=>'new@example.invalid','name'=>'Synthetic new member','email_verified'=>true],
        'fixture-other' => ['sub'=>'fixture-passwordless-other','email'=>'other@example.invalid','name'=>'Synthetic other member','email_verified'=>true],
        'fixture-fresh' => ['sub'=>'fixture-passwordless-fresh','email'=>'fresh@example.invalid','name'=>'Synthetic fresh member','email_verified'=>true],
    ];
}
// Replaces only the isolated runtime copy's provider transport, never real code.
function tw_google_login_http(string $url, ?array $body, string $token=''): array {
    if ($body !== null && $url === 'https://oauth2.googleapis.com/token') {
        $code = $body['code'] ?? '';
        if (!is_string($code) || !isset(fixture_profiles()[$code])) throw new RuntimeException('Synthetic provider rejected fixture code');
        return ['access_token'=>$code,'token_type'=>'Bearer'];
    }
    if ($body === null && $url === 'https://openidconnect.googleapis.com/v1/userinfo' && isset(fixture_profiles()[$token])) return fixture_profiles()[$token];
    throw new RuntimeException('Fixture forbids every external request');
}
function fixture_capture_otp(string $email, string $code): void {
    if (!in_array($email, ['target@example.invalid','other@example.invalid'], true)) throw new RuntimeException('Fixture recipient rejected');
    file_put_contents(__DIR__.'/private/otp.json', json_encode(['code'=>$code], JSON_THROW_ON_ERROR), LOCK_EX);
}

if ($path === '/_fixture' || ($path === '/preview-link' || $path === '/preview-register') && getenv('TW_GOOGLE_COMPLETION_UI') === '1') {
    $preview = str_starts_with($path, '/preview-');
    if (!$preview && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !hash_equals((string)getenv('TW_GOOGLE_COMPLETION_TOKEN'), $_SERVER['HTTP_X_FIXTURE_TOKEN'] ?? ''))) {
        http_response_code(404); exit;
    }
    require __DIR__.'/app/includes/google-completion.php';
    tw_session();
    $data = $preview ? ['action'=>'seed','scenario'=>$path === '/preview-link'?'link':'register'] : json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($data)) { http_response_code(422); echo '{}'; exit; }
    $db = tw_db();
    if (($data['action'] ?? '') === 'seed') {
        $_SESSION = ['csrf'=>bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        foreach (['tw_google_identities','tw_email_verification','tw_jobs','tw_orders','tw_limits','tw_users'] as $table) $db->exec('DELETE FROM '.$table);
        foreach ([[1,'Synthetic target','target@example.invalid'],[2,'Synthetic other','other@example.invalid']] as [$id,$name,$email]) $db->prepare('INSERT INTO tw_users(id,name,email,password_hash,created_at) VALUES(?,?,?,?,?)')->execute([$id,$name,$email,password_hash('synthetic-existing-password',PASSWORD_DEFAULT),gmdate('c')]);
        $db->exec("DELETE FROM sqlite_sequence WHERE name='tw_users'");
        $insert=$db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,?,?,?,?,?,?)');
        foreach([['TW-FIXTURE-TARGET',1],['TW-FIXTURE-OTHER',2],['TW-FIXTURE-UNCLAIMED',null]] as [$reference,$owner])$insert->execute([$reference,hash('sha256',$reference),$owner,gmdate('c'),gmdate('c'),'received','fixture','{"siteName":"Synthetic project","style":"Atlas","plan":"Free"}']);
        $scenario = $data['scenario'] ?? 'none';
        if (in_array($scenario, ['link','expired','future','malformed'], true)) {
            $query = $db->prepare('SELECT id FROM tw_users WHERE email=?'); $query->execute(['target@example.invalid']);
            tw_google_set_pending($_SESSION, fixture_profiles()['fixture-local'], 'link', (int)$query->fetchColumn(), 'order');
            if ($scenario === 'expired') { $_SESSION['google_pending']['created_at']=time()-901; $_SESSION['google_pending']['expires_at']=time()-1; }
            if ($scenario === 'future') $_SESSION['google_pending']['created_at']=time()+60;
            if ($scenario === 'malformed') $_SESSION['google_pending']['user_id']='invalid';
        } elseif ($scenario === 'register') tw_google_set_pending($_SESSION, fixture_profiles()['fixture-new'], 'register', null, 'order');
        elseif ($scenario !== 'none') { http_response_code(422); echo '{}'; exit; }
    } elseif (($data['action'] ?? '') === 'expire_otp') {
        $_SESSION['google_pending']['otp_expires_at']=time()-1;
    } elseif (($data['action'] ?? '') === 'expire_pending') {
        $_SESSION['google_pending']['expires_at']=time()-1;
    } elseif (($data['action'] ?? '') !== 'status') { http_response_code(422); echo '{}'; exit; }
    if ($preview) { header('Location: account.php?next=order', true, 303); exit; }
    $snapshot=[];
    foreach (['tw_users','tw_orders','tw_email_verification','tw_jobs','tw_google_identities'] as $table) $snapshot[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY 1')->fetchAll();
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode([
        'authenticated'=>isset($_SESSION['user_id']), 'pending_stored'=>isset($_SESSION['google_pending']),
        'next'=>$_SESSION['google_pending']['next'] ?? null,
        'user_count'=>count($snapshot['tw_users']), 'identity_count'=>count($snapshot['tw_google_identities']),
        'snapshot'=>hash('sha256',json_encode($snapshot,JSON_THROW_ON_ERROR)),
        'ownership'=>array_column($snapshot['tw_orders'],'user_id','reference'),
        'passwords'=>array_map(static fn(array $u): string=>hash('sha256',$u['password_hash']),$snapshot['tw_users']),
    ],JSON_THROW_ON_ERROR); exit;
}

$allowed = ['/auth.php','/google-auth.php','/orders.php','/account.php','/request.php','/privacy.html','/contact.html'];
if (in_array($path, $allowed, true)) { require __DIR__.'/app'.$path; exit; }
if (preg_match('~^/assets/[A-Za-z0-9_.-]+\.(?:css|js|png|svg|webp|jpg)$~D',$path) && is_file(__DIR__.'/app'.$path)) {
    $extension=pathinfo($path,PATHINFO_EXTENSION);
    header('Content-Type: '.(['css'=>'text/css','js'=>'text/javascript','svg'=>'image/svg+xml','png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp'][$extension]));
    readfile(__DIR__.'/app'.$path); exit;
}
http_response_code(404);
