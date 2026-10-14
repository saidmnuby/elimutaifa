# TechwareTz

Standalone local project. No ELIMUTAIFA helpers, database, routes or configuration are used. The project now lives in C:/xampp/htdocs/techwaretz, separate from ELIMUTAIFA.

Open through Apache: http://localhost/techwaretz/

Includes 34 illustrative templates, sandboxed demos, category filters, English/Swahili, light/dark/system, customer registration/login, browser-local drafts, database-backed orders, customer order history and private-token tracking. PHP 8.2, PDO SQLite (or configured MySQL), cURL, OpenSSL and mbstring are required. A dedicated SQLite database is initialized inside protected storage; no ELIMUTAIFA database is used.

Requests and accounts are database records in storage/techwaretz.sqlite. Apache denies all HTTP access to storage, includes and tests. For any other server, explicitly deny these directories or move storage outside the document root before launch. Never serve with a generic static server exposing storage. Preserved legacy JSON requests can be imported with migrate-legacy.php without queuing messages.

The owner request desk is at admin.php and is locked by default. Set the TECHWARETZ_ADMIN_HASH server environment variable to a password_hash() value generated securely by the owner; never put the password or hash in tracked source. It supports request review and progress updates, CSRF protection, 30-minute inactivity expiry and an IP-based five-attempt/15-minute login limit. There is no default password. One synthetic local QA request was created during verification.

Email and Google Sheets delivery use a retryable database outbox. See SETUP.md for current local readiness and hosting configuration. This version has no uploads, customer content editor, live capacity counter, password recovery or provisioning of customer websites/subdomains. Templates are illustrative style previews. Google Fonts requires internet; system fonts are fallbacks.

Google sign-up/sign-in is implemented with a separate Web application OAuth client, not the Sheets service account. Configure `google_oauth_client_id`, `google_oauth_client_secret` and `google_oauth_redirect_uri` from `storage/config.example.php`; the exact local callback is `http://localhost/techwaretz/google-auth.php`. These customer OAuth credentials are not configured, and real Google login remains unverified. Google identities are matched by `sub`; matching email never links an existing account or transfers its orders. New Google users still need the existing email OTP before ordering. `tests/google-auth.php` passes 122 isolated assertions using mocked provider responses and in-memory SQLite, without reading live configuration or making network/email requests.

`setup-sheets.php` is a CLI-only operator utility for local credential validation, saving an existing service-account JSON path, and checking Sheets metadata access. It never prints keys or customer data and does not initialize the database. See SETUP.md for commands; access checks do not prove successful order delivery. Isolated coverage is in `tests/setup-sheets.php`.

`setup-google-auth.php` imports a separate Web OAuth client JSON into protected `storage/config.php` using an atomic replacement while preserving unrelated configuration values. It requires the exact configured callback to exist in the JSON, exposes only readiness booleans through CLI `--status`, and returns 404 over HTTP. It performs no network, database or email operation; successful import does not verify real Google login. Isolated synthetic coverage is in `tests/setup-google-auth.php`.

Before public launch: configure domain/hosting, owner credentials and real contact details, finalize privacy retention and terms, add production spam/rate controls, backups, transactional messaging, HTTPS and content editing. Review portfolio assets and permission before publishing. Public registration and deployment have not been performed.

Never commit storage/*.json. Tracking codes are private bearer credentials; only their hashes name stored files. Request tracking exposes only reference, creation time and status, never contact or project details.

## Kurasa tofauti
- `index.html`: mwanzo na takwimu zilizotolewa na mmiliki: blogs 60, websites 15 na mifumo 5. ElimuTaifa ndiyo mradi pekee ulioruhusiwa kuonyeshwa; card ina logo, jina na maelezo mafupi tu. Taarifa za kazi nyingine zinabaki binafsi. Takwimu zimewekwa moja kwa moja kwenye HTML, hazitokani na idadi ya templates au oda. Logo iko `assets/projects/elimutaifa-logo.png`.
- `request.php`: fomu ya mradi inayojitegemea, yenye hatua za kueleza lengo, aina ya website, muonekano, kurasa na huduma, maudhui, muda na mawasiliano. Maswali yanafuata aina ya website iliyochaguliwa; draft inahifadhiwa kwenye kifaa na majibu yanakaguliwa kabla ya kutuma. Login na uthibitisho wa email vinahitajika kutuma oda.
- `templates.html`: templates 34, filters na preview; uchaguzi unaendelea kwenye fomu ya mradi.
- `pricing.html`: Free, Pro na Premium; uchaguzi unaendelea kwenye fomu.
- `ai.html`: AI Generation bado haijaunganishwa. Kitufe cha generation kimezimwa. Wazo linaweza kuhifadhiwa kwenye kifaa au kuhamishiwa kwenye fomu ya mradi; halitumwi kama oda mpaka mteja atume fomu akiwa ameingia.

Request API accepts optional audience, goals, pages, features, integrations, domain, timeline and contentNeeds strings with bounded character lengths. They are stored with the order in its existing JSON record; the wizard also includes their readable summary in Project details for the existing email and Google Sheets delivery. Older clients may omit these fields. The total JSON request body is limited to 64,000 bytes.

Email OTP verification is required before orders, including existing accounts. Six-digit codes expire in 10 minutes, are hashed, single-use, and limited to five verification attempts. Resends: one per minute and five per hour per account/IP. SMTP must be configured; no OTP bypass or browser disclosure exists.

Added six distinct concepts (18 total): Atlas sidebar portfolio, Dispatch editorial magazine, Prism dark bento, Vista photography gallery, Table & Thyme restaurant, Nexus community portal. New card thumbnails use the same static HTML as the full sandboxed preview. Desktop/Mobile controls and in-frame scrolling expose the full layout. Nexus data is illustrative; it has no live dashboard integration.

Catalogue expanded to 34 styles (16 added): Market Lane catalogue, Openclass courses, On Air podcast, Orbit app landing, Summit event programme, Habitat property listings, Monogram CV timeline, Fieldguide documentation, Passage travel, Assembly agency, Kindred nonprofit, Motion fitness schedule, Maison architecture, Signal newsroom, Careline practice information and Crafted local services. Each is a static concept; no payment, booking, clinical or other integration is provided by its preview. Search, category filters, count and newest/name/original sorting help browse the catalogue.


Incoming-order and OTP emails now use shared branded HTML cards with plain-text alternatives. All intended order fields are escaped; private bearer codes and internal credentials are excluded. Static synthetic previews are in previews/order-email.html and previews/otp-email.html. Browser layout checks cover desktop and 390px mobile; real inbox delivery/rendering remains unverified. See tests/email-templates.php for isolated rendering checks.
