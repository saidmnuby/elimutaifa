<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/_layout.php';
require_once dirname(__DIR__,2).'/includes/team_messages.php';
et_admin_boot();
$user = et_require_admin();
$database = et_db();
if (!et_contribution_access($database,(int)$user['id'])) { http_response_code(403); exit('Message access is blocked. Contact the main owner.'); }
$allowedStatuses = ['new' => 'New', 'review' => 'In review', 'resolved' => 'Resolved', 'spam' => 'Spam', 'archived' => 'Archived'];
if($user['role']==='owner')$allowedStatuses['deleted']='Deleted';
$status = trim((string) ($_GET['status'] ?? 'all'));
$status = in_array($status,['all','unread'],true) || isset($allowedStatuses[$status]) ? $status : 'all';
$unreadSql=et_contribution_unread_sql($database,(int)$user['id']);
$page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;
$sql = 'SELECT * FROM submissions';
$parameters = [];
if (isset($allowedStatuses[$status])) {
    $sql .= ' WHERE status = :status';
    $parameters['status'] = $status;
}
if($status==='all') $sql.=" WHERE status!='deleted'";
if($status==='unread') $sql.=' WHERE '.$unreadSql;
$countSql = 'SELECT COUNT(*) FROM submissions' . ($parameters ? ' WHERE status = :status' : ($status==='unread'?' WHERE '.$unreadSql:($status==='all'?" WHERE status!='deleted'":'')));
$countStatement = $database->prepare($countSql);
$countStatement->execute($parameters);
$totalItems = (int) $countStatement->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }
$sql .= ' ORDER BY '.$unreadSql.' DESC,created_at DESC, id DESC LIMIT :limit OFFSET :offset';
$statement = $database->prepare($sql);
foreach ($parameters as $key => $value) { $statement->bindValue(':' . $key, $value); }
$statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);
$statement->execute();
$items = $statement->fetchAll();

et_admin_header('Messages', $user, 'submissions', '../');
?>
<?php $messageCounts=array_fill_keys(array_keys($allowedStatuses),0); foreach($database->query('SELECT status,COUNT(*) AS total FROM submissions GROUP BY status') as $row) { if(isset($messageCounts[$row['status']])) $messageCounts[$row['status']]=(int)$row['total']; } ?>
<section class="message-intro"><div><span class="message-eyebrow">COMMUNITY DESK</span><h2>Every message deserves attention.</h2><p>Review contributions, organise requests and keep your team notes in one place.</p></div><div class="message-intro-note"><strong>Contribution alerts</strong><span><?= et_email_verified_address($database,(int)$user['id'])!==''?'Your email is verified.':'Verify your email in Account to receive alerts.' ?></span><a href="../account.php">Manage account email</a></div></section>
<?php require __DIR__.'/workspace.php'; ?>
<section id="community-panel" data-message-panel="community" hidden>
<nav class="message-status-tabs" aria-label="Message status">
<?php $unreadCount=(int)$database->query('SELECT COUNT(*) FROM submissions WHERE '.$unreadSql)->fetchColumn(); foreach(['unread'=>'Unread','all'=>'All messages']+$allowedStatuses as $key=>$label): ?><a href="?status=<?= et_e($key) ?>#community-inbox"<?= $status===$key?' class="selected" aria-current="page"':'' ?>><?= et_e($label) ?><span<?= $key==='unread'?' data-community-unread-total':'' ?>><?= $key==='unread'?$unreadCount:($key==='all'?array_sum($messageCounts)-($messageCounts['deleted']??0):$messageCounts[$key]) ?></span></a><?php endforeach; ?>
</nav>
<div class="admin-page-heading"><div><h2><?= et_e($status==='unread'?'Unread messages':($status==='all'?'All messages':$allowedStatuses[$status])) ?></h2><p><?= number_format($totalItems) ?> messages · Page <?= $page ?> of <?= $totalPages ?>. Internal notes are visible only to your authorised team.</p></div><?php if(et_email_main_owner($database,(int)$user['id'])): ?><a class="admin-button secondary small" href="../users/">Manage admin access</a><?php endif; ?></div>
<div class="community-conversations"><aside class="conversation-directory"><div class="message-list-tools"><button type="button" class="admin-button secondary small" data-community-all>All</button><button type="button" class="admin-button small" data-community-new>New</button></div><label for="contributor-search">Contributors</label><input id="contributor-search" type="search" data-contributor-search placeholder="Search name, contact or ID..."><div class="contact-list"><?php foreach($items as $item): ?><button type="button" class="contact-person" data-contribution-id="<?= (int)$item['id'] ?>"><span class="contact-avatar"><?= et_e(mb_substr($item['sender_role'],0,1)) ?></span><span><strong><?= et_e($item['sender_role']) ?></strong><small><?= et_e($item['contact']?:'No contact supplied') ?> · #<?= (int)$item['id'] ?></small><em><?= et_e(mb_substr($item['message'],0,70)) ?></em></span><b data-contact-unread hidden></b></button><?php endforeach; ?></div></aside><div class="message-inbox" data-community-threads>
<?php if (!$items): ?><div class="message-empty"><strong>You're all caught up.</strong><p>No messages match this status. Choose another tab to browse your inbox.</p></div><?php endif; ?>
<?php foreach ($items as $item): ?><article class="message-card" data-contribution-thread="<?= (int)$item['id'] ?>" hidden>
    <div class="message-card-content"><header class="message-card-heading"><span class="message-avatar" aria-hidden="true"><?= et_e(mb_strtoupper(mb_substr($item['sender_role'],0,1))) ?></span><div><h3><?= et_e($item['sender_role']) ?></h3><p><?= et_e(ucfirst($item['topic'])) ?> · #<?= (int)$item['id'] ?> · <?= et_e(et_admin_datetime($item['created_at'])) ?></p></div><span class="status-badge status-<?= et_e($item['status']) ?>"><?= et_e($allowedStatuses[$item['status']] ?? $item['status']) ?></span></header>
    <div class="message-body"><?= et_e($item['message']) ?></div>
    <?php if ($item['contact'] !== ''): ?><div class="message-contact"><span>Contact</span><strong><?= et_e($item['contact']) ?></strong><?php if(filter_var($item['contact'],FILTER_VALIDATE_EMAIL)): ?><a href="#email-compose" data-compose-to="<?= et_e($item['contact']) ?>" data-compose-subject="<?= et_e('Re: Community Desk message #'.(int)$item['id']) ?>">Reply</a><?php endif; ?></div><?php endif; ?></div>
    <form action="update.php" method="post" class="message-card-actions"><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="return_status" value="<?= et_e($status) ?>"><input type="hidden" name="return_page" value="<?= $page ?>">
    <label for="message-status-<?= (int)$item['id'] ?>">Workflow status</label><select id="message-status-<?= (int)$item['id'] ?>" name="status"><?php foreach ($allowedStatuses as $key => $label): ?><option value="<?= et_e($key) ?>"<?= $item['status'] === $key ? ' selected' : '' ?>><?= et_e($label) ?></option><?php endforeach; ?></select>
    <label for="message-note-<?= (int)$item['id'] ?>">Team note</label><textarea id="message-note-<?= (int)$item['id'] ?>" name="admin_note" maxlength="1000" rows="3" placeholder="Add a private note for your team"><?= et_e($item['admin_note']) ?></textarea><button class="admin-button small" type="submit">Save changes</button></form>
<?php if($user['role']==='owner' && $item['status']!=='deleted'): ?><form action="delete.php" method="post" class="message-delete-form"><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button type="submit" class="admin-button secondary small">Delete message</button><small>Moves to Deleted; owner can restore it.</small></form><?php endif; ?>
</article><?php endforeach; ?></div></div>
<?php et_admin_pagination($page, $totalPages, ['status' => $status], 'Message pages'); ?>
</section>
<?php et_admin_footer(); ?>
