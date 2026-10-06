<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/ad_networks.php';
et_admin_boot(); $user=et_require_admin(); $db=et_db();
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST'); http_response_code(405); exit('Method not allowed'); }
if (!et_verify_csrf($_POST['csrf_token']??null)) { http_response_code(403); exit('Invalid request'); }
if(!et_email_main_owner($db,(int)$user['id'])) {http_response_code(403);exit('Only the main owner can delete network ads.');}
$id=(string)($_POST['id']??'');if(!preg_match('/^[a-f0-9]{24}$/D',$id)){http_response_code(400);exit('Invalid ad unit');}
$q=$db->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?');$q->execute(['ad_unit_'.$id]);$raw=$q->fetchColumn();$unit=$raw?json_decode($raw,true):null;
if(!$unit || ($unit['status']??'')!=='archived') {et_flash('error','Archive this ad unit before deleting it.');et_redirect('networks.php');}
try {
 $db->beginTransaction();$unit['status']='deleted';$unit['updated_at']=et_utc_now();$unit['deleted_by']=(int)$user['id'];$q=$db->prepare('UPDATE app_settings SET setting_value=?,updated_at=? WHERE setting_key=? AND setting_value=?');$q->execute([json_encode($unit,JSON_THROW_ON_ERROR),et_utc_now(),'ad_unit_'.$id,$raw]);
 if($q->rowCount()!==1)throw new RuntimeException('Ad unit changed.');
 et_audit((int)$user['id'],'network_ad_deleted','ad_unit',null,$unit['name']);$db->commit();et_flash('success','Ad unit permanently deleted.');
} catch(Throwable $e){if($db->inTransaction())$db->rollBack();et_flash('error','Could not delete the ad unit.');}
et_redirect('networks.php');
