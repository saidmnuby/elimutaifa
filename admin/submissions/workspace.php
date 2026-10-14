<?php
// Included only after the protected Messages controller authenticates its user.
if (!isset($database,$user) || !et_contribution_access($database,(int)$user['id'])) { http_response_code(403);exit; }
$team=[];
foreach($database->query("SELECT id,display_name,role FROM admin_users WHERE is_active=1 AND deleted_at IS NULL AND role IN ('owner','admin') ORDER BY display_name,id")->fetchAll() as $member) {
    if((int)$member['id']!==(int)$user['id'] && et_contribution_access($database,(int)$member['id'])) $team[]=$member;
}
$historyQuery=$database->prepare("SELECT setting_value FROM app_settings WHERE setting_key LIKE 'admin_email_outbox_%' AND setting_value LIKE ? ORDER BY updated_at DESC,setting_key DESC LIMIT 10");
$historyQuery->execute(['%"event":"staff_email","sender_id":'.(int)$user['id'].',%']);
$emailHistory=[];foreach($historyQuery->fetchAll(PDO::FETCH_COLUMN) as $raw){$mail=json_decode($raw,true);if(is_array($mail) && (int)($mail['sender_id']??0)===(int)$user['id']) $emailHistory[]=$mail;}
require_once dirname(__DIR__,2).'/includes/education_messages.php';$educationGuides=[];
try{$educationGuides=et_education_message_choices($database);}catch(Throwable){error_log('Education email guide choices unavailable.');}
?>
<nav class="message-channel-nav" aria-label="Messaging channels"><a href="#team-chat">Team chat <b class="channel-unread-count" data-channel-count="team" hidden></b><span>Owners &amp; admins by ID</span></a><a href="#community-inbox">Community inbox <b class="channel-unread-count" data-channel-count="contribution" hidden></b><span>Review incoming messages</span></a></nav>

<?php if($user['role']==='owner'): ?><p><a class="admin-button secondary small" href="../audit.php?view=messages">Sent messages audit</a></p><?php endif; ?>
<div class="message-workspace">
<section class="message-compose" id="email-compose" data-message-panel="compose" hidden>
    <header><span class="message-eyebrow">EMAIL</span><h2>Start a conversation</h2><p>Send a branded email using the shared ElimuTaifa sender.</p></header>
    <form action="send-email.php" method="post" class="admin-form" data-email-compose data-draft-owner="<?= (int)$user['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="nonce" value="<?= bin2hex(random_bytes(16)) ?>">
        <div class="form-field"><label for="education-guide">Message type · level, year and selection round</label><select id="education-guide" name="education_guide"><option value="">Write your own message</option><?php foreach($educationGuides as $key=>$guide): ?><option value="<?= et_e($key) ?>" data-guide="<?= et_e(json_encode($guide,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>"><?= et_e($guide['subject']) ?></option><?php endforeach; ?></select><small>Published years/cycles from the latest three years only. Selection uses the intake year. The email includes instructions and a page button.</small></div>
        <div class="form-field"><label for="compose-audience">Recipients</label><select id="compose-audience" name="audience"><option value="single">One person</option><option value="all-community">All community contributors</option></select></div><div class="form-field" data-single-recipient><label for="compose-to">To</label><input id="compose-to" name="to" type="email" required maxlength="254" placeholder="recipient@example.com" autocomplete="off"></div>
        <div class="form-field"><label for="compose-subject">Subject</label><input id="compose-subject" name="subject" required maxlength="160" placeholder="What is your message about?"></div>
        <div class="form-field"><label for="compose-body">Message</label><textarea id="compose-body" name="body" required maxlength="5000" rows="5" placeholder="Write your message here..."></textarea></div>
        <div class="message-emoji" data-emoji-target="compose-body" aria-label="Email emoji choices"></div>
        <p data-draft-status role="status">Draft saves in this browser tab.</p><div class="compose-footer"><small>Sent from the system email. All sends a separate email to each contributor.</small><button class="admin-button" type="submit"><span data-send-spinner class="message-send-spinner" hidden aria-hidden="true"></span><span data-send-label>Send email</span></button></div>
    </form>
    <details class="message-email-history" open><summary>Your sent emails <span><?= count($emailHistory) ?> recent</span></summary>
    <?php if(!$emailHistory): ?><p>No emails composed yet. Queued messages will appear here.</p><?php endif; ?>
    <?php foreach($emailHistory as $mail): ?><div><strong><?= et_e($mail['subject']) ?></strong><p class="message-body"><?= et_e($mail['body']) ?></p><small><?= et_e($mail['to']) ?> · <?= et_e(et_admin_datetime($mail['created_at'])) ?></small><span class="status-badge"><?= et_e(ucfirst($mail['status'])) ?></span></div><?php endforeach; ?>
    <p>Sent means the provider accepted the email; inbox placement is not guaranteed. Refresh this page to update delivery status.</p></details>
</section>
<section class="message-chat" id="team-chat" data-message-panel="team" data-team-chat data-user-id="<?= (int)$user['id'] ?>" data-owner="<?= $user['role']==='owner'?'1':'0' ?>" data-endpoint="chat.php">
    <header><span class="message-eyebrow">TEAM CHAT</span><h2>Connect with your team</h2><p>Your account ID: <strong>#<?= (int)$user['id'] ?></strong>. Conversations are visible only to their two participants.</p></header>
    <div class="conversation-layout"><aside class="conversation-directory"><div class="message-list-tools"><button type="button" class="admin-button secondary small" data-team-all>All</button><button type="button" class="admin-button small" data-team-new>New</button></div><label for="contact-search">Find a person or ID</label><input id="contact-search" type="search" data-contact-search placeholder="Search contacts..."><div class="contact-list" data-team-contacts aria-label="Team contacts"><button type="button" class="contact-person" data-team-id="all"><span class="contact-avatar">All</span><span><strong>All team members</strong><small>All eligible owners and admins</small></span></button><?php foreach($team as $member): ?><button type="button" class="contact-person" data-team-id="<?= (int)$member['id'] ?>"><span class="contact-avatar"><?= et_e(mb_substr($member['display_name'],0,1)) ?></span><span><strong><?= et_e($member['display_name']) ?></strong><small><?= et_e(ucfirst($member['role'])) ?> #<?= (int)$member['id'] ?></small><em data-contact-preview>Start a conversation</em></span><b data-contact-unread hidden></b></button><?php endforeach; ?></div></aside><div class="conversation-main" data-conversation-main hidden>
    <select id="chat-peer" data-chat-peer hidden aria-label="Selected team member"><option value="">Select a team member</option><option value="all">All team members</option><?php foreach($team as $member): ?><option value="<?= (int)$member['id'] ?>"><?= et_e($member['display_name']) ?> · <?= et_e(ucfirst($member['role'])) ?> #<?= (int)$member['id'] ?></option><?php endforeach; ?></select>
    <div class="conversation-heading" data-conversation-heading>Select a person to start</div>
    <div class="chat-thread" data-chat-thread role="log" aria-label="Conversation" aria-live="polite"><p class="chat-placeholder">Choose a team member to open your conversation.</p></div>
    <form data-chat-form><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>"><input type="hidden" name="nonce" value="<?= bin2hex(random_bytes(16)) ?>"><label for="chat-body">Your message</label><div class="chat-compose-row"><textarea id="chat-body" name="body" rows="2" maxlength="2000" required placeholder="Write a team message..." disabled></textarea><button class="admin-button" type="submit" disabled>Send</button></div></form>
    <div class="message-emoji" data-emoji-target="chat-body" aria-label="Chat emoji choices"></div></div></div>
    <p class="chat-connection" data-chat-status role="status">Updates every 4 seconds while this page is open. Latest 100 messages per conversation.</p>
</section>
</div>
<script src="../assets/team-messages.js?v=<?= (int)filemtime(dirname(__DIR__).'/assets/team-messages.js') ?>" defer></script>

