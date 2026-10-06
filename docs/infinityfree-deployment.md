# InfinityFree temporary deployment

Build locally with PHP 8.2+ after installing the dependencies pinned in composer.lock:

```powershell
C:\xampp\php\php.exe -d extension=zip scripts\build_infinityfree.php https://YOUR-DOMAIN
```

The ZIP is created under `deployment/`. Extract its contents directly into the domain's `htdocs`, retaining hidden files. It contains the current application, vendor dependencies and uploaded content. It excludes local database/email credentials, 2FA keys, SQL/SQLite backups, scripts, tests, docs, editor files and development credentials. Canonical URLs and sitemap URLs are replaced with the supplied HTTPS origin in the package only. The local installation remains unchanged.

## Configure before testing

1. Enable and verify the domain's HTTPS certificate before uploading. The package redirects HTTP to the supplied HTTPS origin.
2. Import the separately prepared database SQL through InfinityFree phpMyAdmin. Use a complete current export when preserving local content/admins; `scripts/mysql-schema.sql` alone may not contain every later schema addition. Do not upload SQL into `htdocs`.
3. Copy `storage/database.example.php` to `storage/database.php` on hosting. Fill in the MySQL hostname, database name, username and password shown in the hosting control panel; do not use the local XAMPP values.
4. When preserving enrolled admin accounts, transfer the matching `storage/two-factor-key.php` privately; a new key cannot decrypt existing enrolments. For a fresh database, provision a new key and owner locally before export. Do not enable the local 2FA exception online.
5. Email configuration must be checked against hosting restrictions before testing verification and notifications. Local email credentials are deliberately excluded.
   The package enables request delivery in `storage/email-delivery.php`: completed login/admin creation and contribution acknowledgements process their own queued email at request shutdown. No public worker endpoint is created. On PHP handlers without `fastcgi_finish_request`, email transport can delay the response. This does not replace scheduled daily/weekly reports, source checks or processing of older unrelated pending mail; these still require a cron-capable host. Remove this setting to use CLI-only delivery again.
6. Check PHP 8.2+ and extensions curl, dom, fileinfo, libxml, pdo_mysql, mbstring and openssl. Check storage and uploads/content are writable.

## Public acceptance checks

- HTTP redirects to HTTPS; home, navigation and grouped result/selection URLs load.
- Valid and invalid candidate searches work; outbound NECTA/TETEA requests succeed.
- Announcements, submission form, admin password and 2FA work.
- Upload one test image, view it, and verify announcement publication.
- Requests to storage/database.php, storage/two-factor-key.php and vendor/autoload.php are denied without exposing contents; directory listing is disabled.
- Canonical, Open Graph and sitemap URLs point at the test domain.
- Check browser console and hosting error logs for failed requests. Automated HTTP clients may be blocked by InfinityFree's browser challenge; perform acceptance in a real browser.

Deployment is not complete until database/key configuration and these checks pass on the public host. Never add a public unauthenticated installer or database diagnostic endpoint.
