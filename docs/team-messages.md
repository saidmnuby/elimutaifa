# Messages: email and team chat

Open **Admin > Messages**. Owners and admins with message access can use three areas: Compose email, Team chat and Community inbox.

## Email

Enter one recipient email, a subject and plain-text message, then choose **Send email**. **Reply by email** on an incoming contribution fills its contact email and reference into the composer. The shared system sender must be configured and enabled by the main owner. Personal recipient verification is still required for contribution alerts, but an outbound email may be addressed to any valid email address.

The minute worker or configured request delivery sends queued emails. **Your sent emails** shows your latest ten composed emails; refresh to see updated status. Sent means provider acceptance, not guaranteed inbox delivery. Incoming email replies arrive at the shared sender inbox; they are not imported into this dashboard. No attachments or bulk recipients are supported. Each account can queue up to 20 emails in the last hour; repeated submission of the same form token does not duplicate an email. Failed/processing deliveries retain the existing non-retry behavior to avoid duplicates.

## Team chat

Select an active owner or admin by name and account ID. Chat is private to the two participants. A message appears for the other participant on the next refresh, normally within four seconds while the page is visible. Offline users see stored messages when they return; no email is sent for chat messages. The latest 100 messages are displayed; older messages remain stored. This uses periodic requests, not WebSockets. There is no online-presence claim or read receipt.

Message access applies to compose email, incoming messages and team chat. Owners retain access. The main owner can block only admins in **Admins > Messages & email access**. Each request rechecks access; pending composed emails are cancelled if the sending account loses access before delivery. A blocked peer is unavailable for chat, including old conversations. Already sent email cannot be recalled. CSRF protects writes; chat rendering uses text nodes. Chat permits up to 30 messages per account per minute.

## Storage and verification

Messages use namespaced rows in the existing protected `app_settings` table, avoiding a separate schema migration for this initial implementation. Conversation reads are restricted to a pair of account IDs and limited to 100 rows; composed-email history is scoped to the sender. Capacity, retention policy and concurrent rate-limit enforcement should be revisited for substantial team traffic. The rate checks are best-effort under concurrent requests.

Run `php tests/team_messages.php`, `php tests/contribution_staff.php`, `php tests/contribution_email.php` and `php tests/admin_email.php`. Tests use isolated databases and fake transports; no real email is sent.

## Contact directory and unread messages

Team chat now has a searchable phone-style contact list with names, roles, IDs, latest-message previews and unread counts. Contributors on the current filtered page have a separate contact list; select one to open their contribution, contact details and workflow controls. A contributor entry represents a submission, rather than a verified personal identity. Reply by email opens the email composer; incoming email replies still arrive at the shared sender inbox and are not imported into the portal.

Common emoji buttons insert characters into the email or team-chat message. The top notification shows unread team messages and active contributions (up to the latest 100 non-spam/non-archived submissions). It refreshes every four seconds on the Messages page. Opening a visible conversation marks the displayed messages read for that account through a CSRF-protected request; other accounts retain their own unread state. A later new message restores the notification. Workflow status and read state are independent. These markers are not recipient read receipts. Contributor notifications outside the currently filtered page link to All messages. Notifications are currently displayed in the Messages workspace.

## Channel switching and global indicator

Team chat, Community inbox and Compose email display one panel at a time. Team chat initially displays contacts; the conversation and composer appear only after selecting a person. Community likewise shows a contribution only after selection. Switching panels keeps drafts and stops marking hidden team conversations as read. Community filters, pagination and saved workflow changes retain the Community panel.

All protected admin pages using the shared layout now show a message icon in the header and a glowing green dot next to Messages in the sidebar when unread messages exist. The indicator checks every four seconds while the page is visible and updates after a conversation is opened. It disappears only when all tracked messages are read. Blocked admins do not receive the icon or message details. Reduced-motion settings disable the pulse animation.

## Send to All

Team contacts include **All team members**. Sending there copies one message into each eligible active owner/admin's private conversation with the sender. Blocked admins, inactive/deleted accounts and the sender are excluded. Community provides **Compose to All**, selecting **All community contributors** in the composer. It queues separate emails from the existing system sender to distinct valid contributor contact emails across all pages, excluding spam/archived submissions. Phone-only or missing contacts are skipped. No recipient sees another recipient's address. These manually composed broadcasts are separate from confirmed result-alert subscriptions.

Broadcasts commit as a batch, use durable nonce-based retry protection and permit five All broadcasts per sender per hour. Provider limits and queued email delivery still apply. Sent does not guarantee inbox delivery. No actual broadcast is needed to test this feature; use isolated fixtures.

Team read acknowledgement now uses the nonce of the last displayed message rather than a rounded client timestamp. Opening the Messages page alone does not mark other unopened private conversations read; the global dot disappears once all tracked incoming messages are opened. Opening an individual contribution marks that contribution read independently of its workflow status.

## Accurate counters and scrolling

The shared message toolbar stays sticky immediately below the measured header height. Its icon uses a numeric unread-message total, with no blinking icon dot. Only the sidebar retains the green dot. Team and Community tabs show counts of contacts/contributions containing unread messages, rather than summing their message counts. Team unread totals query all stored incoming messages independently of the latest-100 conversation display. Community totals cover all non-spam/non-archived submissions. Reading a conversation clears its messages; remaining unopened conversations continue contributing to the total. Isolated regression tests verify 107 → 1 → 0 and restoration to 1 after a new message.

## New, drafts and sending state

Compose is opened using **New**, placed to the right of **All** in the contact-list tools. The top navigation contains Team and Community only. Email drafts save automatically in browser-tab session storage under the current account ID, including the form nonce, recipient, subject and text. Reloading the same tab restores the draft; closing the tab ends this storage. CSRF tokens are never saved. Storage failure is shown beside the draft status.

A valid submit shows a small spinner and disables Send immediately. The existing server nonce prevents repeated email/broadcast insertion. Queue success redirects to the Community list with all statuses selected and clears only the matching draft; delivery still occurs through the email worker. A failed queue request returns to Compose and restores the draft. Browser back/forward resets the loading state so a failed attempt can be retried safely.

## Keep the conversation open after Send

Queue success now returns to the open email composer instead of the contributor list, retaining the recipient/audience and subject while clearing only the sent message draft. The expanded sent-email history displays the message body and delivery state; email replies still arrive in the shared sender inbox. Team Send keeps the selected conversation open and appends the returned message. All-team sends show a confirmation bubble and allow another message in the same open panel. The All panel's displayed confirmation history lasts until the page reloads; each private delivery remains stored in the recipient conversation. Loading and duplicate protection remain enabled.

## Unread contributions across workflow statuses

Community opens with All statuses by default and sorts unread contributions before read ones. The Unread tab uses the same per-account markers and spam/archive exclusions as the global counter, regardless of New/Review/Resolved workflow state. Clicking the global icon opens Community's Unread list when unread contributions exist; otherwise it opens Team. If unread contributions fall outside the displayed filter or pagination, a notice links to Unread. Isolated regression tests reproduce unread Review and Resolved messages and verify that list counts match the Community counter before and after opening a contribution.

## Owner-only deletion

Community displays Delete message only to owners. A CSRF-protected POST independently checks the active owner role and moves the contribution to Deleted. All/Unread, broadcasts and notification totals exclude Deleted. Owners can browse the Deleted status and restore through the workflow controls; admins cannot restore deleted contributions through direct requests. Records are retained.

Owners can also delete individual team messages in their own private conversations. The server checks both participant access and the stored message nonce; an owner cannot delete a conversation they do not participate in. A soft-deleted team message is hidden from both participants and unread totals; the stored record is retained. All-broadcast confirmation bubbles do not have deletion controls, and delivered emails cannot be recalled. Both deletion actions leave audit records. Regression fixtures check admin rejection, conversation boundaries and removal from unread counts.

## Send a result or selection guide

In Community, open New (or Reply / All), choose the recipient audience and use Message type to select a published examination level/year or selection intake year/round. The subject and instructions are generated as a preview and are read-only while a guide is selected. Send validates the selection against current published cycles again and generates the trusted page link on the server; client-submitted button URLs are not accepted. Plain messages remain available.

The branded HTML email places the page button after the instructions and includes its full URL in the plain-text alternative. Examination links use ?year=YYYY, which preselects that available year on the public page; unavailable years are never preselected. Selection links use the exact published cycle key and describe both intake and exam years. Form One describes index search and school browsing; Form Five describes region/council/school browsing only. Messages do not include candidate identifiers or personal results. One-person and All sends retain the existing system sender, access checks, queue, draft and duplicate protection. Configure the public HTTPS base URL on hosting so recipients can open the links.

## Separate index and school guides

Every available result level/year has distinct Index search and School search choices. Index instructions ask for the full candidate number; School instructions explain finding the school/centre and then locating the student's row. Secondary school buttons open /schools/?year=YYYY. Primary school buttons open the landing page's school location form at #school-search with the published year selected, then describe region/council navigation. Form One offers separate index and primary-school selection guides. Form Five offers school browsing only. Subjects and buttons identify the chosen method and year; instructions no longer combine both methods in one sequence.

Education email choices are restricted to the current year and preceding two years, using Africa/Dar_es_Salaam (2024–2026 at implementation). Result guides use the exam year; selection guides use the intake year and still state the associated exam year in the card. The restriction applies to both index and school guides and is rechecked on Send. Unpublished cycles are not invented to fill the window. Historical public searches and subscription release rules are unchanged.

## One card with both methods

Each level/year now has one guide choice and one email card. Where both services exist, the card contains labelled Index search and School search instruction sections, followed by separate buttons for their respective pages. The plain-text alternative includes both URLs. Form Five keeps one School search section and button. School-specific extra fields are preserved by both individual and All delivery queues. This supersedes the separate guide-choice UI described above; the three-year window and published-cycle validation still apply.

Education guide cards now have one page button below both labelled instruction sections. It opens the shared level landing page with the chosen result year or selection cycle. The recipient chooses Index or School search on that page. Form Five still explains School search only. Separate school button metadata is no longer generated or rendered.

## Sent-message audit for owners

Owners open **Messages → Sent messages audit** (Audit Log with view=messages). It lists per-recipient team sends and system-email queue/delivery events with sender display name and account ID, recipient, timestamp, reference and subject for email. Email states distinguish Queued from provider-accepted Sent, Failed and Cancelled. All broadcasts generate recipient-specific audit entries. Team text is never included in the audit; conversation privacy remains unchanged. Detailed events are captured from this implementation onward; earlier generic staff_email_queued entries remain in the general Audit Log.

Message audit uses durable records in audit_logs plus deduplication markers, so successful retries do not create duplicate records and outbox cleanup does not erase captured history. The dedicated view rejects admins and the general audit's existing admin allow-list excludes all message events. Every owner can view this metadata; no new role grants are introduced. Delivery-audit failures are logged generically and do not trigger a resend.
