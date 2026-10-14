<?php
declare(strict_types=1);
require __DIR__.'/includes/backend.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(array $data, int $status=200): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
try {
tw_session();
$directory=__DIR__.'/storage';
if ($_SERVER['REQUEST_METHOD']==='GET') {
    if (isset($_GET['token'])) {
        $token=(string)$_GET['token'];
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) respond(['error'=>'Not found'],404);
        if(!tw_limit('tracking',60,300))respond(['error'=>'Please wait'],429);
        $q=tw_db()->prepare('SELECT reference,created_at,status FROM tw_orders WHERE token_hash=?');$q->execute([hash('sha256',$token)]);$row=$q->fetch();
        if($row)respond(['reference'=>$row['reference'],'createdAt'=>$row['created_at'],'status'=>$row['status']]);
        $path=$directory.'/'.hash('sha256',$token).'.json';
        if (!is_file($path)) respond(['error'=>'Not found'],404);
        $record=json_decode((string)file_get_contents($path),true);
        if (!is_array($record)) respond(['error'=>'Unavailable'],503);
        respond(['reference'=>$record['reference'],'createdAt'=>$record['createdAt'],'status'=>$record['status']]);
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    respond(['csrf'=>$_SESSION['csrf']]);
}
if ($_SERVER['REQUEST_METHOD']!=='POST') {header('Allow: GET, POST');respond(['error'=>'Method not allowed'],405);}
if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) respond(['error'=>'Invalid session'],403);
$user=tw_user();if(!$user)respond(['error'=>'Please sign in before placing an order.'],401);
if(!$user['email_verified'])respond(['error'=>'Verify your email in your account before placing an order.'],403);
if(!tw_limit('orders',10,3600))respond(['error'=>'Too many orders. Please try later.'],429);
$maxRequestBytes=64000;
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>$maxRequestBytes) respond(['error'=>'Request too large'],413);
if (time()-(int)($_SESSION['last_submission'] ?? 0)<30) respond(['error'=>'Please wait before submitting again'],429);
$raw=file_get_contents('php://input',false,null,0,$maxRequestBytes+1);
if ($raw===false || strlen($raw)>$maxRequestBytes) respond(['error'=>'Request too large'],413);
$input=json_decode($raw,true);
if (!is_array($input)) respond(['error'=>'Invalid request'],422);
$limits=['name'=>120,'email'=>190,'phone'=>40,'plan'=>20,'type'=>30,'style'=>80,'siteName'=>120,'colours'=>120,'readiness'=>20,'budget'=>160,'reference'=>500,'details'=>5000,'audience'=>500,'goals'=>1000,'pages'=>1000,'features'=>1500,'integrations'=>1000,'domain'=>300,'timeline'=>300,'contentNeeds'=>1000];
$data=[];
foreach ($limits as $key=>$limit) {if (array_key_exists($key,$input) && !is_string($input[$key])) respond(['error'=>'Invalid field'],422);$value=trim($input[$key] ?? '');if (!preg_match('//u',$value) || mb_strlen($value,'UTF-8')>$limit) respond(['error'=>'Invalid field'],422);$data[$key]=$value;}
$data['email']=$user['email'];
if ($data['name']==='' || !filter_var($data['email'],FILTER_VALIDATE_EMAIL) || strlen($data['details'])<20 || ($input['consent'] ?? '')!=='on') respond(['error'=>'Required fields missing'],422);
$styles=['Custom','Fieldnotes','Journal','Current','Forma','Mono','Canvas','Oak & Co','Launchpad','Bloom','Together','Gather','Horizon','Atlas','Dispatch','Prism','Vista','Table & Thyme','Nexus','Market Lane','Openclass','On Air','Orbit','Summit','Habitat','Monogram','Fieldguide','Passage','Assembly','Kindred','Motion','Maison','Signal','Careline','Crafted'];
if (!in_array($data['plan'],['Free','Pro','Premium'],true) || !in_array($data['type'],['Blog','Portfolio','Business','Community','Custom'],true) || !in_array($data['style'],$styles,true) || !in_array($data['readiness'],['Ready','Later','Help'],true)) respond(['error'=>'Invalid selection'],422);
if ($data['reference']!=='' && (!filter_var($data['reference'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($data['reference'],PHP_URL_SCHEME)),['https','http'],true))) respond(['error'=>'Invalid reference URL'],422);
$order=tw_save_order($data,(int)$user['id']);
$_SESSION['last_submission']=time();
// The order commits before any external delivery. Failures remain in the outbox.
session_write_close();
try {require_once __DIR__.'/includes/notifications.php';tw_dispatch_jobs(2);}catch(Throwable $e){}
respond(['reference'=>$order['reference'],'token'=>$order['token'],'notifications'=>'queued'],201);
} catch(Throwable $e) {respond(['error'=>'Order service is temporarily unavailable.'],503);}

