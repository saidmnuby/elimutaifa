<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/admin_auth.php';
session_save_path(sys_get_temp_dir());grf_start_session('Strict','message_layout_preview');
$GLOBALS['fixture_message_db']=et_open_database(':memory:');
$GLOBALS['fixture_message_db']->exec("INSERT INTO admin_users(id,username,display_name,password_hash,role,is_active,created_at,updated_at) VALUES(1,'fixture','Sample Admin','fixture','admin',1,'2026-10-08','2026-10-08')");
function fixture_message_db(){return $GLOBALS['fixture_message_db'];}
$layout=file_get_contents(dirname(__DIR__).'/admin/_layout.php');$layout=preg_replace('~require_once dirname\(__DIR__\).*?;~','',$layout,1);$layout=str_replace('et_db()','fixture_message_db()',$layout);$layout=str_replace('__DIR__',var_export(dirname(__DIR__).'/admin',true),$layout);eval(substr($layout,5));
ob_start();et_admin_header('Dashboard',['id'=>1,'display_name'=>'Sample Admin','role'=>'admin']);echo '<h2>Sample dashboard</h2><p>Preview only: unread message indicator in the header and sidebar.</p>';et_admin_footer();$html=ob_get_clean();$html=str_replace('assets/admin','/elimutaifa/admin/assets/admin',$html);$html=str_replace('assets/message-indicator.js','/elimutaifa/admin/assets/message-indicator.js',$html);$html=str_replace('submissions/chat.php?action=contacts','sample-indicator.php',$html);file_put_contents(__DIR__.'/message-indicator-preview.html',$html);file_put_contents(__DIR__.'/sample-indicator.php','<?php header("Content-Type: application/json");echo json_encode(["contacts"=>[["unread"=>1]]]);');echo "Isolated shared-layout preview created.\n";
