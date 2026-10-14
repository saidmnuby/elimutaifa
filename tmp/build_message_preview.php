<?php
if(PHP_SAPI!=='cli') { http_response_code(404);exit; }
require dirname(__DIR__).'/includes/admin_auth.php';require dirname(__DIR__).'/includes/team_messages.php';
session_save_path(sys_get_temp_dir()); grf_start_session('Strict','elimutaifa_preview');
function et_admin_header(...$args):void { echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Messages - sample preview</title><style>'.file_get_contents(dirname(__DIR__).'/admin/assets/admin.css').'</style></head><body><main style="max-width:1150px;margin:0 auto;padding:24px">'; }
function et_admin_footer():void { echo '</main></body></html>'; }
function et_admin_pagination(...$args):void {}
$database=et_open_database(':memory:');
$database->exec("INSERT INTO admin_users(id,username,display_name,password_hash,role,is_active,created_at,updated_at) VALUES(1,'sample','Sample Owner','fixture','owner',1,'2026-10-08','2026-10-08')");
et_email_save($database,'admin_email_main_owner_id','1');
$database->exec("INSERT INTO admin_users(id,username,display_name,password_hash,role,is_active,created_at,updated_at) VALUES(2,'sample-admin','Sample Admin','fixture','admin',1,'2026-10-08','2026-10-08')");
$user=['id'=>1,'role'=>'owner'];$status='new';$page=1;$totalPages=1;$totalItems=2;
$allowedStatuses=['new'=>'New','review'=>'In review','resolved'=>'Resolved','spam'=>'Spam','archived'=>'Archived'];
$items=[['id'=>101,'sender_role'=>'Parent','topic'=>'contribution','created_at'=>'2026-10-08 05:00:00','status'=>'new','contact'=>'parent@example.com','message'=>'Thank you for making education information easier to find. Could you add a short guide explaining how to browse selection results?','admin_note'=>''],['id'=>102,'sender_role'=>'Teacher','topic'=>'question','created_at'=>'2026-10-08 04:30:00','status'=>'review','contact'=>'','message'=>'Where can schools find the latest verified announcements?','admin_note'=>'Check the original source before responding.']];
foreach($items as $item) $database->prepare('INSERT INTO submissions(topic,sender_role,contact,message,status,admin_note,ip_hash,created_at,updated_at) VALUES(?,?,?,?,?,?,?, ?,?)')->execute([$item['topic'],$item['sender_role'],$item['contact'],$item['message'],$item['status'],$item['admin_note'],'',$item['created_at'],$item['created_at']]);
$unreadSql=et_contribution_unread_sql($database,1);$source=file_get_contents(dirname(__DIR__).'/admin/submissions/index.php');$start=strpos($source,"et_admin_header('Messages'");
$source=str_replace("require __DIR__.'/workspace.php'",'require '.var_export(dirname(__DIR__).'/admin/submissions/workspace.php',true),$source);
ob_start();eval(substr($source,$start));$html=ob_get_clean();
$html=preg_replace('~<form action="(?:update|send-email).php"~','<form action="#" onsubmit="return false"',$html);
$html=str_replace('../assets/team-messages.js','/elimutaifa/admin/assets/team-messages.js',$html);
$html=str_replace('data-endpoint="chat.php"','data-endpoint="sample-chat.php"',$html);
file_put_contents(__DIR__.'/sample-chat.php', '<?php header("Content-Type: application/json; charset=utf-8"); if($_SERVER["REQUEST_METHOD"]!=="GET") {http_response_code(405); echo json_encode(["error"=>"Preview only. No messages are sent."]);exit;} echo json_encode(["messages"=>[["sender_id"=>2,"body"=>"Hello! I am reviewing today\'s Community Desk messages.","time"=>"2026-10-08 08:00 EAT"],["sender_id"=>1,"body"=>"Thanks. Please add a team note after checking the source.","time"=>"2026-10-08 08:01 EAT"]]]);');
file_put_contents(__DIR__.'/messages-preview.html',$html);
echo "Sample preview generated; no live accounts or messages used.\n";

