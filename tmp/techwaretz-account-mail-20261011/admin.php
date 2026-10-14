<?php
declare(strict_types=1);
require __DIR__.'/includes/backend.php';
require_once __DIR__.'/includes/notifications.php';
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
session_name('techwaretz_admin');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function h(string $text): string {return htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$hash=tw_setting('admin_hash');
$message='';
$statuses=['received'=>'Received','reviewing'=>'Under review','building'=>'Building','approval'=>'Awaiting approval','completed'=>'Completed'];
if (isset($_SESSION['last_active']) && time()-$_SESSION['last_active']>1800) unset($_SESSION['admin']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['csrf'],(string)($_POST['csrf'] ?? ''))) {http_response_code(403);exit('Invalid session');}
    $action=(string)($_POST['action'] ?? '');
    if ($action==='login' && $hash!=='') {
        $key=hash('sha256',$_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $lock=fopen(__DIR__.'/storage/login-'.$key.'.json','c+');
        if (!$lock || !flock($lock,LOCK_EX)) {http_response_code(503);exit('Login unavailable');}
        $attempts=json_decode(stream_get_contents($lock) ?: '{}',true) ?: [];
        if (time()-(int)($attempts['since'] ?? 0)>900) $attempts=['since'=>time(),'count'=>0];
        if ((int)($attempts['count'] ?? 0)>=5) {$message='Too many attempts. Try again in 15 minutes.';http_response_code(429);}
        elseif (is_string($_POST['password'] ?? null) && password_verify($_POST['password'],$hash)) {session_regenerate_id(true);$_SESSION['admin']=true;$_SESSION['csrf']=bin2hex(random_bytes(32));$attempts=['since'=>time(),'count'=>0];}
        else {$attempts['count']=(int)($attempts['count'] ?? 0)+1;$message='Incorrect password.';}
        rewind($lock);ftruncate($lock,0);fwrite($lock,json_encode($attempts));flock($lock,LOCK_UN);fclose($lock);
    }
    elseif (!empty($_SESSION['admin']) && $action==='logout') {$_SESSION=[];session_destroy();header('Location: admin.php');exit;}
    elseif (!empty($_SESSION['admin']) && $action==='retry') {
        $delivery=tw_dispatch_jobs(20);$message='Delivered: '.$delivery['sent'].'. Retry pending: '.$delivery['failed'].'. Configuration pending: '.$delivery['unconfigured'].'.';
    }
    elseif (!empty($_SESSION['admin']) && $action==='status') {
        $id=(string)($_POST['id'] ?? '');$status=(string)($_POST['status'] ?? '');
        if(ctype_digit($id) && isset($statuses[$status])) {tw_update_status((int)$id,$status);$message='Request status updated.';}
    }
}
if (!empty($_SESSION['admin'])) $_SESSION['last_active']=time();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>TechwareTz — Request desk</title><link rel="stylesheet" href="assets/style.css"><style>.desk{max-width:1000px;margin:50px auto;padding:25px}.desk article{padding:25px;border:1px solid var(--line);border-radius:12px;margin:20px 0;background:var(--surface)}.desk dl{display:grid;grid-template-columns:180px 1fr;gap:8px;font-size:14px}.desk dd{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}.desk form{max-width:450px}.desk-header{display:flex;justify-content:space-between;gap:20px}.desk-header form{margin:0}@media(max-width:600px){.desk dl{grid-template-columns:1fr}.desk dt{font-weight:bold}.desk dd{margin-bottom:10px}}</style></head><body><main class="desk"><div class="desk-header"><a class="brand" href="index.html">Techware<span>Tz</span></a><?php if (!empty($_SESSION['admin'])): ?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button class="button outline">Sign out</button></form><?php endif; ?></div><h1 style="font-size:38px">Request desk</h1><p role="status"><?=h($message)?></p>
<?php if ($hash===''): ?><p>Administration is locked. Configure TECHWARETZ_ADMIN_HASH on the server before signing in. No default password is provided.</p>
<?php elseif (empty($_SESSION['admin'])): ?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="login"><label>Owner password<input type="password" name="password" required autocomplete="current-password" maxlength="512"></label><button class="button">Sign in</button></form>
<?php else: ?>
<section><h2 style="font-size:23px">Order notifications</h2><p>Email: <?=tw_email_ready()?'Configured':'Waiting for SMTP configuration'?> · Google Sheets: <?=tw_sheets_ready()?'Configured':'Waiting for Google service-account configuration'?></p><p>Pending deliveries: <?=(int)tw_db()->query("SELECT COUNT(*) FROM tw_jobs WHERE state<>'sent'")->fetchColumn()?></p><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="retry"><button class="button outline">Retry pending notifications</button></form></section>
<?php
$rows=tw_db()->query('SELECT * FROM tw_orders ORDER BY id DESC LIMIT 200')->fetchAll();$count=0;
foreach ($rows as $row): $record=tw_order_record($row);$count++; ?>
<article><p class="eyebrow"><?=h($record['reference'])?></p><h2 style="font-size:27px"><?=h($record['data']['name'])?></h2><p><?=h((new DateTimeImmutable($record['createdAt']))->setTimezone(new DateTimeZone('Africa/Dar_es_Salaam'))->format('d M Y H:i'))?> EAT</p><dl><?php foreach ($record['data'] as $key=>$value): ?><dt><?=h($key)?></dt><dd><?=h((string)$value)?></dd><?php endforeach; ?></dl><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=h((string)$record['id'])?>"><label>Progress<select name="status"><?php foreach($statuses as $value=>$label): ?><option value="<?=h($value)?>" <?=$record['status']===$value?'selected':''?>><?=h($label)?></option><?php endforeach; ?></select></label><button class="button">Save status</button></form></article>
<?php endforeach;if($count===0): ?><p>No requests yet.</p><?php endif;endif; ?></main></body></html>
