<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/admin_auth.php';
require_once dirname(__DIR__, 2) . '/includes/content_monitoring.php';
require_once dirname(__DIR__) . '/_layout.php';
et_admin_boot();
$user = et_require_admin();
$database = et_db();
if (et_refresh_content_states($database) > 0) {
    et_rebuild_sitemap($database);
}

$popupOwner=$database->query("SELECT id,title,status FROM content_items WHERE is_popup=1 AND status NOT IN ('archived','deleted') ORDER BY updated_at DESC LIMIT 1")->fetch();
$priorityMeta=et_content_monitor_meta($database);
$homeItems = et_public_content($database, 10);
$homeStatement=$database->prepare("SELECT COUNT(*) FROM content_items WHERE status IN ('published','scheduled') AND published_at IS NOT NULL AND published_at<=:now AND (expires_at IS NULL OR expires_at>:expiry)");
$homeStatement->execute(['now'=>et_utc_now(),'expiry'=>et_utc_now()]);
$homeEligible=(int)$homeStatement->fetchColumn();
$homeIds=array_column($homeItems,'id');
$status = trim((string) ($_GET['status'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$where = ["status <> 'deleted'"];
$parameters = [];
if (array_key_exists($status, ET_CONTENT_STATUSES)) {
    $where[] = 'status = :status';
    $parameters['status'] = $status;
}
if (array_key_exists($category, ET_CONTENT_CATEGORIES)) {
    $where[] = 'category = :category';
    $parameters['category'] = $category;
}
$sql = 'SELECT id, title, slug, category, status, media_type, is_featured, is_popup, published_at, updated_at FROM content_items';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY updated_at DESC, id DESC LIMIT 100';
$statement = $database->prepare($sql);
$statement->execute($parameters);
$items = $statement->fetchAll();

et_admin_header('Content', $user, 'content', '../');
?>
<div class="admin-page-heading"><div><p>Manage announcements, news and education updates. The owner can permanently delete archived content.</p></div><a class="admin-button" href="edit.php">+ Add content</a></div>
<?php if($popupOwner): ?><div class="admin-alert"><strong>Pop-up assigned:</strong> <a href="edit.php?id=<?= (int)$popupOwner['id'] ?>"><?= et_e($popupOwner['title']) ?></a> (<?= et_e(ucfirst($popupOwner['status'])) ?>)</div><?php endif; ?>
<div class="admin-alert">Home feed: <?= count($homeItems) ?>/10. <?= $homeEligible>=10 ? 'The latest 10 are shown; older items remain in Announcements.' : 'Published, unexpired items appear here.' ?> Home priority applies within these 10. Announcements uses latest update, then publication date.</div>
<p><a href="monitoring.php">Content monitoring</a> &middot; <a href="../placements/">Manage banners, sponsors and display pages →</a></p>
<form method="get" class="form-section" style="margin-bottom:16px">
    <div class="form-grid">
        <div class="form-field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option><?php foreach (ET_CONTENT_STATUSES as $key => $label): ?><option value="<?= et_e($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= et_e(et_admin_label($label)) ?></option><?php endforeach; ?></select></div>
        <div class="form-field"><label for="category">Category</label><select id="category" name="category"><option value="">All</option><?php foreach (ET_CONTENT_CATEGORIES as $key => $label): ?><option value="<?= et_e($key) ?>"<?= $category === $key ? ' selected' : '' ?>><?= et_e(et_admin_label($label)) ?></option><?php endforeach; ?></select></div>
    </div>
    <button class="admin-button secondary small" type="submit" style="margin-top:12px">Filter</button>
</form>
<div class="table-wrap">
    <table class="admin-table">
        <thead><tr><th>Title</th><th>Priority</th><th>Status</th><th>Publication</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (!$items): ?><tr><td colspan="5" class="empty-state">No matching content.</td></tr><?php endif; ?>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><strong><?= et_e($item['title']) ?></strong><?php if(in_array($item['id'],$homeIds)): ?><small>Shown on Home</small><?php endif; ?><small><?= et_e(et_admin_label(ET_CONTENT_CATEGORIES[$item['category']] ?? $item['category'])) ?><?= $item['media_type'] === 'image' ? ' · Image' : ($item['media_type'] === 'youtube' ? ' · YouTube' : ($item['media_type'] === 'pdf' ? ' · PDF' : '')) ?><?= (int) $item['is_featured'] ? ' · Featured' : '' ?><?= (int) $item['is_popup'] ? ' · Pop-up' : '' ?></small></td>
                <td><strong><?= (int)($priorityMeta[(int)$item['id']]['home_priority']??((int)$item['is_featured']?50:0)) ?></strong></td>
                <td><?= et_admin_status_badge($item['status']) ?></td>
                <td><?= $item['published_at'] ? et_e(et_admin_datetime($item['published_at'])) : '—' ?><small>Updated <?= et_e(et_admin_datetime($item['updated_at'])) ?></small></td>
                <td><div class="table-actions"><a class="admin-button secondary small" href="edit.php?id=<?= (int) $item['id'] ?>">Edit</a><?php if ($item['status'] !== 'archived'): ?><form method="post" action="archive.php" data-confirm="Archive this content?"><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="admin-button danger small" type="submit">Archive</button></form><?php elseif (($user['role'] ?? '') === 'owner'): ?><form method="post" action="delete.php" data-confirm="Permanently delete this content? You cannot restore it from this system."><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="admin-button danger small" type="submit">Delete</button></form><?php endif; ?></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php et_admin_footer(); ?>
