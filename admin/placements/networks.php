<?php
declare(strict_types=1);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') { require __DIR__.'/network-edit.php'; exit; }
if(!empty($_GET['id'])) { header('Location: network-edit.php?id='.rawurlencode((string)$_GET['id']),true,302); exit; }
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/ad_networks.php';
require_once dirname(__DIR__).'/_layout.php';
et_admin_boot(); $user=et_require_admin(); $db=et_db(); $main=et_email_main_owner($db,(int)$user['id']);
$units=et_ad_units($db); $id=(string)($_GET['id'] ?? '');
$stats=et_ad_stats($db);
et_admin_header('Sponsors & Ads',$user,'placements','../');
?>
<link rel="stylesheet" href="../assets/sponsors.css?v=elimutaifa-routeafrica-20261010-145423-b9f40f">
<div class="admin-page-heading"><p>Manage approved network ad units without editing public page code.</p><div><a class="admin-button secondary" href="./">Direct sponsors</a> <?php if($main): ?><a class="admin-button" href="network-edit.php">+ Add network ad unit</a><?php endif; ?></div></div>
<div class="sponsor-overview"><div>Configured ad units<strong><?= count($units) ?></strong><small>AdSense and Adsterra</small></div><div>Published units<strong><?= count(array_filter($units,static fn($unit)=>$unit['status']==='published')) ?></strong><small>Delivery also follows targeting and schedule</small></div><div>Script failures · 7 days<strong><?= array_sum(array_map(static fn($s)=>(int)($s['failed'] ?? 0),$stats)) ?></strong><small>Local signals, not provider reports</small></div></div>
<div class="admin-alert">Local metrics show placement delivery and script health. Provider impressions, clicks and earnings are available in <a href="https://www.google.com/adsense/" target="_blank" rel="noopener">AdSense</a> or <a href="https://publishers.adsterra.com/" target="_blank" rel="noopener">Adsterra</a>. Provider report APIs are not connected.</div>
<section class="admin-card"><h2>Network ad units</h2><div class="table-wrap"><table class="admin-table"><thead><tr><th>Ad unit</th><th>Display</th><th>Status</th><th>Local delivery · last 7 days</th><th>Actions</th></tr></thead><tbody>
<?php if(!$units): ?><tr><td colspan="5">No network ad units yet. Add your approved provider details below. Existing direct sponsors keep working.</td></tr><?php endif; ?>
<?php foreach($units as $unit): $s=$stats[$unit['id']] ?? []; ?><tr><td><strong><?= et_e($unit['name']) ?></strong><small><?= $unit['provider']==='adsense_auto'?'Google Auto ads / Vignette':($unit['provider']==='adsense'?'Google AdSense Display':'Adsterra Native Banner') ?></small></td><td><?= et_e(ucfirst($unit['slot'])) ?><small><?= et_e(implode(', ',$unit['targets'])) ?></small></td><td><?= et_e(ucfirst($unit['status'])) ?><small>Start: <?= et_e(et_admin_datetime($unit['starts_at'])) ?></small><small>End: <?= et_e(et_admin_datetime($unit['ends_at'])) ?></small></td><td>Mounted: <?= (int)($s['mounted'] ?? 0) ?><small>Script ready: <?= (int)($s['loaded'] ?? 0) ?> · Failed: <?= (int)($s['failed'] ?? 0) ?></small></td><td><?php if($main): ?><a href="network-edit.php?id=<?= et_e($unit['id']) ?>">Edit / pause</a><?php if($unit['status']==='archived'): ?><form method="post" action="network-delete.php" data-confirm="Permanently delete this ad unit? You cannot restore it from this system."><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="id" value="<?= et_e($unit['id']) ?>"><button class="admin-button danger small" type="submit">Delete</button></form><?php endif; ?><?php else: ?>Main owner manages setup<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><p>Signals are anonymous estimates, deduplicated per browser/network identity and event each hour. They are not ad impressions. Ad blockers and Do Not Track can reduce counts. Publishing does not prove provider approval or fill.</p></section>
<?php et_admin_footer(); ?>
