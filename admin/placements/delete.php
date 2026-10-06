<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/ad_networks.php';
et_admin_boot(); $user=et_require_admin(); $db=et_db();
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST'); http_response_code(405); exit('Method not allowed'); }
if (!et_verify_csrf($_POST['csrf_token']??null)) { http_response_code(403); exit('Invalid request'); }
et_require_owner($user);
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT)?:0;
$q=$db->prepare('SELECT title,status FROM placement_items WHERE id=?');$q->execute([$id]);$item=$q->fetch();
if (!$item || $item['status']!=='archived') { et_flash('error','Archive this placement before deleting it.');et_redirect('./'); }
try {
 $db->beginTransaction();$q=$db->prepare("UPDATE placement_items SET status='deleted',updated_by=?,updated_at=? WHERE id=? AND status='archived'");$q->execute([(int)$user['id'],et_utc_now(),$id]);
 if($q->rowCount()!==1)throw new RuntimeException('Placement changed.');
 et_audit((int)$user['id'],'placement_deleted','placement_item',$id,$item['title']);$db->commit();et_flash('success','Placement permanently deleted.');
} catch(Throwable $e) {if($db->inTransaction())$db->rollBack();et_flash('error','Could not delete the placement.');}
et_redirect('./');
