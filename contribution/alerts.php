<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/public_alerts.php';
require_once dirname(__DIR__).'/includes/session.php';
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');
grf_start_session('Strict','elimutaifa_public_alerts');
$input=$_SERVER['REQUEST_METHOD']==='POST'?$_POST:$_GET;
$key=is_string($input['subscriber']??null)?$input['subscriber']:'';
$token=is_string($input['token']??null)?$input['token']:'';
$action=is_string($input['action']??null)?$input['action']:'';
$valid=preg_match('/^public_subscriber_[a-f0-9]{64}$/D',$key) && preg_match('/^[a-f0-9]{64}$/D',$token) && in_array($action,['confirm','unsubscribe'],true);
$_SESSION['public_alert_csrf']??=bin2hex(random_bytes(32));
$success=false;$message='';
if(!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) {http_response_code(405);exit;}
if(!$valid) {http_response_code(400);$message='Link si sahihi. Fungua link kamili iliyopo kwenye email yako.';}
elseif($_SERVER['REQUEST_METHOD']==='POST') {
    if(!is_string($_POST['csrf_token']??null) || !hash_equals($_SESSION['public_alert_csrf'],$_POST['csrf_token'])) {http_response_code(403);$message='Fungua link tena kisha ujaribu.';}
    else try {
        et_public_subscription_action(et_db(),$key,$token,$action);
        $success=true;$message=$action==='confirm'?'Email yako imethibitishwa. Utapata taarifa za matokeo na selection mpya za levels zote zitakapochapishwa kwenye ElimuTaifa.':'Umeacha kupata taarifa hizi. Hutapokea email nyingine za matokeo na selection kutoka usajili huu.';
    } catch(InvalidArgumentException $e) {http_response_code(400);$message=$e->getMessage();}
    catch(Throwable) {http_response_code(503);$message='Huduma haipatikani kwa sasa. Jaribu tena baadaye.';}
}
$escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<!doctype html><html lang="sw"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Taarifa za email | ElimuTaifa</title><link rel="stylesheet" href="../admin/assets/public-alerts.css"></head><body>
<main class="alert-card"><header><img src="../assets/img/brand/email-logo.png" width="64" height="64" alt="ElimuTaifa"><span>ELIMUTAIFA</span><small>Matokeo na selection mpya</small></header>
<section><h1><?= $action==='unsubscribe'?'Acha kupata taarifa':'Thibitisha email yako' ?></h1>
<?php if($message!==''): ?><p role="status"><?= $escape($message) ?></p><?php endif; ?>
<?php if($valid && !$success): ?><p><?= $action==='confirm'?'Utapata email za matokeo ya ACSEE, CSEE, FTNA, PSLE, SFNA na selection ya Form One au Form Five zinapochapishwa baada ya kuthibitishwa.':'Chagua kitufe hapa chini kuacha kupata taarifa za matokeo na selection.' ?></p><form method="post" action="alerts.php"><input type="hidden" name="subscriber" value="<?= $escape($key) ?>"><input type="hidden" name="token" value="<?= $escape($token) ?>"><input type="hidden" name="action" value="<?= $escape($action) ?>"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['public_alert_csrf']) ?>"><button type="submit"><?= $action==='confirm'?'Thibitisha':'Acha kupata taarifa' ?></button></form><?php endif; ?>
<p class="alert-note">ElimuTaifa ni jukwaa huru. Hakiki taarifa kwa taasisi husika. <a href="../privacy/">Faragha</a></p><a href="../">Rudi ElimuTaifa</a></section></main></body></html>
