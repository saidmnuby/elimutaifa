<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2).'/includes/admin_auth.php';
require_once dirname(__DIR__, 2).'/includes/content_monitoring.php';
require_once dirname(__DIR__).'/_layout.php';
et_admin_boot();
$user=et_require_admin();
$db=et_db();
$meta=et_content_monitor_meta($db);
$items=$db->query("SELECT * FROM content_items WHERE status NOT IN ('deleted','archived') ORDER BY updated_at DESC")->fetchAll();
$labels=['review'=>'Needs review','draft'=>'Drafts','source'=>'Missing source','expiry'=>'Expiring within 7 days','duplicate'=>'Possible duplicates'];
$counts=array_fill_keys(array_keys($labels),0);
$titles=[];
foreach($items as $item){$key=mb_strtolower(trim(preg_replace('/\s+/u',' ', $item['title'])));$titles[$key]=($titles[$key]??0)+1;}
$sources=[];
$now=time();
foreach($items as &$item){
    $flags=[];
    if(!et_content_is_reviewed($item,$meta[(int)$item['id']]??[]))$flags[]='review';
    if($item['status']==='draft')$flags[]='draft';
    if(empty($item['source_url']))$flags[]='source';
    $expiry=empty($item['expires_at'])?false:strtotime($item['expires_at'].' UTC');
    if($expiry!==false && $expiry<=$now+7*86400)$flags[]='expiry';
    $key=mb_strtolower(trim(preg_replace('/\s+/u',' ',$item['title'])));
    if($titles[$key]>1)$flags[]='duplicate';
    $item['_flags']=$flags;
    foreach($flags as $flag)$counts[$flag]++;
    $host=(string)parse_url((string)$item['source_url'],PHP_URL_HOST);
    if($host!=='')$sources[$host]=($sources[$host]??0)+1;
}
unset($item);
$filter=(string)($_GET['check']??'');
et_admin_header('Content monitoring',$user,'content','../');
?>
<div class="admin-page-heading"><p>Check the source, review the information, then publish. Review is manual and applies to the saved version.</p><a class="admin-button secondary" href="index.php">Manage content</a></div>
<section class="form-section"><h2>Review queue</h2><div style="display:flex;gap:10px;flex-wrap:wrap">
<a class="admin-button secondary small" href="monitoring.php">All active (<?= count($items) ?>)</a>
<?php foreach($labels as $key=>$label): ?><a class="admin-button <?= $filter===$key?'':'secondary' ?> small" href="?check=<?= et_e($key) ?>"><?= et_e($label) ?> (<?= $counts[$key] ?>)</a><?php endforeach; ?>
</div><p>Duplicate warnings compare titles. Confirm the content before taking action. Expiry warnings include overdue items.</p></section>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Content</th><th>Source</th><th>Checks</th><th>Action</th></tr></thead><tbody>
<?php $shown=0;foreach($items as $item): if(isset($labels[$filter]) && !in_array($filter,$item['_flags'],true))continue;$shown++; ?>
<tr><td><strong><?= et_e($item['title']) ?></strong><small><?= et_e(ucfirst($item['category'])) ?> &middot; <?= et_e(ucfirst($item['status'])) ?></small></td><td><?= et_e($item['source_name']?:'No source name') ?><?php if(et_is_safe_public_url((string)$item['source_url'])): ?><small><a href="<?= et_e($item['source_url']) ?>" target="_blank" rel="noopener noreferrer">Open source</a></small><?php endif; ?></td><td><?php if(!$item['_flags']): ?>Reviewed<?php else: foreach($item['_flags'] as $flag): ?><small><?= et_e($labels[$flag]) ?></small><?php endforeach;endif; ?></td><td><a class="admin-button secondary small" href="edit.php?id=<?= (int)$item['id'] ?>">Review / edit</a></td></tr>
<?php endforeach;if(!$shown): ?><tr><td colspan="4" class="empty-state">No content in this queue.</td></tr><?php endif; ?>
</tbody></table></div>
<section class="form-section" style="margin-top:20px"><h2>Source overview</h2><p>Sources linked to active content. Check the original page for corrections and deadline changes.</p><?php if(!$sources): ?><p>No source links yet.</p><?php else: ksort($sources);foreach($sources as $host=>$count): ?><p><strong><?= et_e($host) ?></strong> &middot; <?= $count ?> item<?= $count===1?'':'s' ?></p><?php endforeach;endif; ?></section>
<?php et_admin_footer(); ?>
