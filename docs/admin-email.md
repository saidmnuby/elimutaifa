# Email setup in Account

## Recipient ownership verification

All account notification addresses now require a one-time email OTP in **Account**. Save the address, press **Send verification code**, then enter the six-digit code and press **Verify email**. The code expires after ten minutes, allows five attempts and can be sent at most five times per account per hour with a 60-second cooldown. Only a keyed hash is stored; verification codes are sent directly and never placed in the notification outbox.

Verification is bound to the exact saved address and records a timestamp. Keeping the same address keeps verification; changing or removing it clears verification and pending challenges. Existing addresses are not grandfathered in. Owner-added account emails are also unverified until the account holder completes this step. Normal events, reports, queued deliveries and recovery-code emails require a verified recipient. Sender setup tests and OTP messages are the intentional exceptions needed to establish the connection and prove access; a sender test never marks the recipient verified.

System emails now use the shared branded HTML template in `includes/email_template.php`, with a plain-text alternative. Gmail/SMTP embeds the small ElimuTaifa logo using a CID attachment, so it does not depend on a public domain. This is the logo inside the message, not the sender avatar in the inbox. Existing queued notifications also receive the template when sent.

Brevo receives HTML and text content. Its logo requires a real public HTTPS image URL supplied through `ELIMUTAIFA_EMAIL_LOGO_URL` on deployment; without it, the email keeps a readable ElimuTaifa brand header. Do not configure localhost as that URL. A browser preview and MIME tests do not prove rendering in every recipient email app.

Run `php tests/email_template.php` to verify escaping, embedded SMTP images and plain-text alternatives without sending email.

Open **Admin → Account**. There is no separate Email notifications page; old links redirect to Account.

1. Each owner saves **Your notification email** in **Email and notifications**. This changes only that account. Accounts allowed to receive system emails also receive enabled notifications about other admins. A blank address stops delivery to that owner.
2. The **System email sender** is shared by the website and managed only by the pinned main owner, **Said_Mnuby**. Other owners and admins see only their personal notification email. The main owner opens **Set up system sender / Change system sender** and chooses **Gmail** or **Brevo**. System notification settings are also editable only by the main owner; other owners can view reports and checks.
3. Enter the email address. For Gmail, enter the 16-character Google App Password after enabling Google 2-Step Verification. For Brevo, verify the sender in Brevo and enter an API key from SMTP & API → API Keys, not an SMTP key.
4. Click **Test connection**. A real test is sent to your previously saved notification email. The shared connection is saved only after the provider accepts the test. Changing the sender does not change owners’ notification addresses. The page shows **Setup successful**. Provider acceptance does not guarantee inbox placement; check Spam too.

A failed test keeps the previous working connection. A blank code reuses the saved credential only when the provider and sender have not changed. Codes are never prefilled or shown again. **Pause all system emails** stops new notifications and worker delivery for everyone. Test connection enables them again after a successful test.

Gmail is verified live. Brevo routing and failed setup behavior are covered by isolated tests; a live Brevo connection requires the owner's verified sender and API key.

## Automatic delivery

Completed admin sign-ins (after 2FA) and new admin accounts queue notifications. Messages include name, username, role and Tanzania time. They never contain passwords, sign-in codes or raw IP addresses. Existing admins can save their address in Account; new accounts have an optional email field.

The Windows task **ElimuTaifa Admin Email** runs the worker hidden every minute while the configured Windows user is signed in, including on battery power. Keep the computer running for local delivery. On hosting, configure cron separately to run `php scripts/send_admin_emails.php` every minute. No manual code editing is needed for provider setup. Existing pending emails are processed before background checks, and check failures do not prevent delivery.

## Storage and deployment

## Notifications & Checks

The main owner manages sign-in, new-account, critical, daily and Friday emails in **Notifications → Notifications and schedule**. The page contains only schedule and notification preferences; delivery history, check results and worker explanations are not displayed. All channels and automatic exam source checks are enabled initially. Reports default to 07:00 East Africa Time. The daily report covers yesterday; Friday covers the seven complete days before Friday. A late worker catches up once, without repeating a report. Active owners must have an account email.

Source checks rotate through published exam cycles, one every five minutes, at most once per cycle per day. They verify a directory and sample school without altering mappings or publication status. Three consecutive failed checks alert the owner. Fatal errors alert immediately through the minute worker; error groups with at least three occurrences and five failed sign-ins within 15 minutes also trigger alerts. Similar event alerts are limited to one per hour; source alerts to one per day.

Checks and delivery tracking continue in the background. Optional development progress is explicitly an owner assessment with a recorded date. Traffic counts are anonymous estimates; successful visitors are distinct visitors with parsed results, not search attempts. Uptime, latency, load capacity and SEO reach are not measured. Critical monitoring depends on the worker and database being available; complete server failure requires an external uptime monitor.

Checks: `php tests/notifications.php`. Tests use an isolated database and send no real email.

Sender credentials are encrypted with AES-256-GCM in `app_settings`, using the protected server encryption key already used for account security. Keep the database and key backed up securely; a deployment needs both. Previously configured Gmail credentials were migrated, and the plain-text value removed from `storage/email.php`. That private file is no longer used for normal setup.

The worker processes up to 20 pending messages per run and keeps delivery status internally. Failed messages are not automatically retried because a timeout can happen after provider acceptance. Interrupted processing needs investigation before resending. Completed records are cleaned after 14 days when the enabled worker runs. Disabling notifications retains pending messages until re-enabled.

Deploy Composer dependencies with `composer install --no-dev`. Gmail uses verified STARTTLS; Brevo uses the HTTPS transactional-email API.

Checks: `php tests/admin_email.php` and `php tests/run.php`. Fixture tests send no real email.

References: [Google App Passwords](https://support.google.com/accounts/answer/185833), [Brevo transactional email API](https://developers.brevo.com/docs/send-a-transactional-email).

## System email access

In **Admins**, the main owner selects **System emails ? Allowed / Blocked ? Save** for owner accounts only. Admin accounts have no system-email access option and cannot receive system information, even if an older grant is stored. Existing owners default to Allowed; admins are always excluded. This grants access to enabled system sign-in/new-account alerts, critical alerts, daily visitor reports and Friday reports. It does not change the account role or sender connection. A saved, OTP-verified recipient address and an active account are required.

Blocking stops new system messages and cancels pending deliveries when the worker rechecks recipients. Already delivered messages cannot be recalled. Personal email verification and recovery-code emails remain available because they are account security operations. Blocked owners do not see Notifications in navigation and direct access is rejected. Allowed secondary owners see On / Off schedule statuses, without disabled checkboxes; only the main owner edits the shared schedule. Changes require the main owner's authenticated session and CSRF token, and are recorded in the audit log. If multiple accounts share one verified address, that inbox can still receive messages through an allowed account.

## Contribution acknowledgement

After Community Desk accepts a submission, the public form shows a thank-you card linking to the existing WhatsApp Channel, Facebook, Instagram, YouTube and TikTok accounts. If the optional contact is a valid email and the system sender is enabled and ready, a generic thank-you email is queued for the normal worker. A phone number or blank contact does not queue email. It includes social follow buttons, no submitted content or internal information, and does not subscribe the recipient to further emails. Public acknowledgements are separate from owners-only system notifications. The worker checks the recipient against the saved submission. A stable daily recipient key permits at most one acknowledgement per address per UTC day, alongside the existing five submissions per IP per hour limit. SMTP acceptance is not a guarantee of inbox delivery.

Contribution social icons use local PNG files in `assets/img/brand/email-social/`, embedded as CID images by the Gmail SMTP transport. They do not depend on icon fonts or Unicode glyphs. Brevo uses the matching `email-social/` folder beside the configured public HTTPS logo URL; publish that folder with the logo at deployment. Without a public logo URL, Brevo retains labeled social links.

Verification and recovery emails use dedicated fluid security cards with the account username in the header. OTP is centered in a large code box; recovery codes are ten individually numbered rows. Both retain original plain-text alternatives. Security codes are sent directly and are not added to the outbox. Browser layout previews contain fictitious codes only; they do not prove rendering in every email client.
