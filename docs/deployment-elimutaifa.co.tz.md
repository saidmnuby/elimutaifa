# ELIMUTAIFA — Deployment Guide

**Domain:** https://elimutaifa.co.tz · **Hosting:** Route Africa / cPanel · **Tarehe:** 10 Oktoba 2026, EAT

## 1. Utakachopata na hali ya maandalizi

Release ZIP ina application ya sasa, Composer dependencies, admin/messages, contribution notifications, email worker, PDF previews/downloads, results, selection, announcements, security controls na production configuration. URLs za public na sitemap zimeelekezwa `https://elimutaifa.co.tz`. Hakuna frontend build inayohitajika.

ZIP **haina** database halisi, passwords, 2FA/encryption key, uploaded images/PDFs, backups au sessions. Vitu hivi vihamishwe kwa njia binafsi; usiziweke Git au ZIP ya code inayoshirikishwa. SQL dump si attachment ya public website. Hii ni package iliyotengenezwa locally; domain, hosting, DNS, SSL na email delivery bado vinahitaji hatua zako na acceptance testing.

Form Five ina school browsing; independent index search bado haijatekelezwa. Admission bado imeahirishwa. Branding, source attribution na maelezo ya kutokuwa taasisi ya serikali yamehifadhiwa.

## 2. Hakiki Route Africa kabla ya upload

Katika cPanel/msaada wa Route Africa thibitisha:

- Linux hosting yenye Apache/LiteSpeed inayotekeleza `.htaccess`, PHP 8.2+, PDO MySQL/MariaDB, MySQL/MariaDB yenye JSON functions, InnoDB na utf8mb4.
- PHP extensions: curl, dom, fileinfo, libxml, mbstring, openssl, pdo_mysql na session. SQLite ni kwa migration/tests, si lazima kwenye production ya MySQL.
- cPanel Terminal/SSH na path ya PHP CLI inayolingana na PHP ya website. Cron kila dakika; ikiwa plan inaruhusu kila dakika tano tu, delivery/checks zitachelewa hadi run inayofuata.
- HTTPS outbound kwa NECTA/TETEA/TAMISEMI na Brevo; SMTP 587 ikiwa utatumia Gmail. Uwezo huu haujajaribiwa kwenye akaunti yako.
- Free SSL/AutoSSL kwa apex na www; domain iwe imeongezwa kwenye cPanel. Document root halisi inaweza kuwa `public_html` au folder maalumu: tumia iliyoonyeshwa kwenye **Domains**.
- Uliza support kuhusu restore, retention ya backups, disk/inodes, CPU/memory na cron limits. Usichukulie neno unlimited kuwa unlimited processing.

Route Africa inatangaza cPanel, SSL, PHP 8.2+ na SSH, lakini ukurasa huo pia una maelezo ya zamani ya software. Toleo halisi lithibitishwe kwenye akaunti: [Route Africa shared hosting](https://routeafrica.net/shared-hosting).

## 3. Upload ya code na PHP settings

1. Backup site iliyopo na database kabla ya kuibadilisha. Weka maintenance/password protection kwenye domain mpya mpaka setup ikamilike; usiwashe cron wakati wa import.
2. Pakia release ZIP kupitia cPanel File Manager au SFTP. Extract **contents** moja kwa moja kwenye document root ya `elimutaifa.co.tz`; usiache nested folder ya ziada. Washa **Show Hidden Files** ili `.htaccess` ionekane. Ondoa ZIP kwenye public folder baada ya extract.
3. Chagua PHP 8.2+ katika MultiPHP Manager/Select PHP Version. `.user.ini` ya package ina error display Off, upload 10M na post 16M. Hakiki effective values katika MultiPHP INI Editor; PHP ya CLI na website zinaweza kutofautiana. Ongeza memory hadi 128M au zaidi kulingana na plan. Usitumie `phpinfo()` ya public.
4. Ruhusu PHP kuandika `storage/`, `storage/content-documents/`, `storage/secondary-directories/`, `uploads/content/` na `sitemap.xml`. Anza files 644/directories 755; secrets 600 ikiwa process ownership inaruhusu. Tumia permissions zinazopendekezwa na hosting, kamwe 777.
5. `storage/`, `vendor/`, `includes/` na `scripts/` hazipaswi kufunguka kupitia browser. Scripts ni CLI pekee. Usiondoe protection ili kuendesha setup kupitia URL.

## 4. Database: tengeneza connection

cPanel → **MySQL Databases / Database Wizard**: tengeneza database na user maalumu, kisha Add User to Database. Majina yanaweza kuongezwa prefix ya cPanel, kwa mfano `CPANELUSER_elimutaifa`. Tumia majina kamili halisi, si mfano huu. Usitumie root.

Copy `storage/database.example.php` kwenda `storage/database.php`, kisha jaza kwa File Manager/SFTP:

```php
<?php
return [
    'driver' => 'mysql',
    'host' => 'localhost', // au hostname iliyotolewa na Route Africa
    'port' => '3306',
    'name' => 'CPANELUSER_elimutaifa',
    'user' => 'CPANELUSER_etapp',
    'password' => 'JAZA_PASSWORD_YAKO_HALISI_HAPA',
];
```

Environment variables `ELIMUTAIFA_DB_*` zinaweza ku-override file; hakikisha hakuna local overrides kwenye hosting. Connection haiendi SQLite ikishindwa MySQL. Database time ni UTC, interface ina EAT.

### A. Inapendekezwa: hamisha mfumo uliopo pamoja na data

1. Zuia writes kwenye local/old installation wakati wa final export. Backup kwanza; malizia/drain requests. Usifanye source na destination kuwa active writers kwa wakati mmoja.
2. Export **database nzima**, schema + data, kupitia local phpMyAdmin → Export → Custom → SQL → tables zote → utf8mb4. Hifadhi dump kwa faragha nje ya public root. Kwa database kubwa tumia `mysqldump --single-transaction --quick --hex-blob` na protected credentials file; usiweke password kwenye command line.
3. Import dump kwenye database mpya iliyo empty kupitia hosting phpMyAdmin → chagua database → Import. Tumia dump isiyo na `CREATE DATABASE`/`USE` ya jina la local. Usibadilishe majina/IDs za records. Dump kubwa iombwe support kuimport kupitia CLI.
4. Hamisha **matching** `storage/two-factor-key.php` kwa SFTP/secure File Manager. Key hiyo inahitajika kwa enrolled 2FA na encrypted system sender. **Usitengeneze key mpya kwa database iliyoimportiwa.** Usiiandike kwenye chat/logs.
5. Hamisha uploaded files zinazotumika: `uploads/content/` (picha), `storage/content-documents/` (PDF), pamoja na uploads nyingine halali kama zipo. Hifadhi relative paths na protective `.htaccess`; usihamishe cache, sessions, local overrides au backup files.
6. Linganisha row counts za tables zote kabla/baada ya import; mfano `SELECT COUNT(*) FROM content_items;` na `admin_users`, `app_settings`, `form_one_cycles`, `form_five_cycles`. Hakiki pia login/2FA, sources, media na settings. Import ifanikiwe kabla ya kuelekeza watumiaji.
7. Outbox na subscriber baselines huhamia ndani ya `app_settings`. Kagua pending/processing/failed records na last worker time kabla ya kuwasha cron; imported pending messages zinaweza kutumwa ukiiwasha. Ujumbe wa failed/processing usiresendiwe bila kuchunguza provider acceptance.

SQLite ya zamani: tumia migration guide `docs/database-migration.md` locally kwanza. `scripts/migrate_mysql.php` ya local provisioning haitumiki moja kwa moja kwenye cPanel ya shared hosting.

### B. Mfumo mpya kabisa bila data ya zamani

Hii huanza bila owners, content au published cycles. Kwa akaunti ya database yenye CREATE/ALTER/INDEX wakati wa setup, kupitia Terminal:

```sh
cd /home/CPANELUSER/public_html
/PATH/TO/PHP scripts/initialize_production.php --empty-database
```

Script inakataa database isiyo empty. MySQL DDL si transactional: ikishindwa katikati usiirudie kiholela, omba support ichunguze database mpya. Script haitachapisha cycles wala data yoyote.

Tengeneza random encryption key **mara moja kwa installation mpya tu**; support anaweza kuendesha command hii bila kuchapisha key:

```sh
/PATH/TO/PHP -r '$p="storage/two-factor-key.php"; $h=fopen($p,"x"); if(!$h) exit(1); fwrite($h,"<?php\nreturn ".var_export(base64_encode(random_bytes(32)),true).";\n"); fclose($h); chmod($p,0600);'
```

Tengeneza owner kupitia CLI (password haisomwe kutoka arguments):

```sh
read -s -p "Owner password: " ELIMUTAIFA_ADMIN_PASSWORD
export ELIMUTAIFA_ADMIN_PASSWORD
/PATH/TO/PHP scripts/create_admin.php Said_Mnuby "Main Owner"
unset ELIMUTAIFA_ADMIN_PASSWORD
```

Owner wa kwanza ndiye mwenye role owner. Ingia `/admin/login.php`, enrol 2FA na hifadhi recovery codes privately. Kisha configure examination/selection cycles, verify source na publish kwa hatua za admin. Usitumie historical seed activation scripts kufanya publication ya haraka.

Kwa installations zote, runtime DB user apewe SELECT/INSERT/UPDATE/DELETE kwenye database yake; CREATE/ALTER/INDEX zibaki kwa setup user tu inapowezekana. Script `initialize_production.php` na schema ziondolewe kwenye host baada ya setup ikiwa hazihitajiki tena; cron worker ibaki.

## 5. Email, messages, contribution na reports

- `storage/public-alerts.php` ya package tayari ina `https://elimutaifa.co.tz`.
- Main owner → **Account**: save personal recipient address, verify OTP, configure shared **System email sender** kwa Gmail App Password au Brevo API key. Usiweke kawaida Gmail password. Sender setup na OTP hutuma real email; fanya wewe mwenyewe wakati wa acceptance.
- Existing encrypted sender itafanya kazi baada ya DB + matching key migration ikiwa credential bado valid. Mfumo wa sasa wa setup una Gmail/Brevo; cPanel mailbox kuundwa pekee hakuiwezeshi moja kwa moja kama sender.
- Kwa sender ya domain kupitia Brevo, tengeneza mailbox halisi inayopokea replies na thibitisha sender/domain kwa DNS records wanazotoa. SPF iwe record moja yenye providers wote wanaohusika; weka DKIM/DMARC kulingana na provider. Usibuni DNS values. Replies huenda kwenye mailbox ya sender; haziingizwi moja kwa moja kwenye community chat.
- Logo ya Brevo: weka `ELIMUTAIFA_EMAIL_LOGO_URL` kwa public HTTPS brand image, mfano `https://elimutaifa.co.tz/assets/img/brand/rectangle.jpg` ikiwa bado ipo. Bila configuration header ya brand bado itaonekana. Gmail template ina CID image.
- Owners/admins walio allowed na email iliyoverify hupokea contribution alerts; roles/access restrictions zimehifadhiwa. Contributor mwenye email huandikishwa kupata updates kulingana na consent notice iliyopo, bila extra subscribe link; unsubscribe bado inaheshimiwa.

### Cron: lazima ili kutuma bila mtu kuwa online

cPanel → **Cron Jobs**: chagua `* * * * *` (kila dakika) ikiwa plan inaruhusu. Replace CPANELUSER/document root na PHP path halisi. Support atoe path, mfano EasyApache `/opt/cpanel/ea-php82/root/usr/bin/php` unaweza kutofautiana.

```sh
* * * * * /PATH/TO/PHP /home/CPANELUSER/public_html/scripts/send_admin_emails.php >> /home/CPANELUSER/elimutaifa-worker.log 2>&1
```

Usiweke `* * * * *` kwenye command field ikiwa cPanel ina separate schedule fields. Log iwe nje ya public_html; rotate/limit ukubwa. Ikiwa `flock` inapatikana, support aweke lock kuzuia overlapping workers. Usitengeneze public URL ya cron. Package hutumia cron mode, si request delivery, ili email isitegemee visitor.

Main owner → Notifications: hakiki daily/Friday settings na 07:00 EAT. Worker iendelee kila dakika; usiweke daily worker mara moja tu. Report kuchelewa inaweza catch up, lakini mfumo ukishindwa kabisa unahitaji external uptime monitoring. Cron haijawashwa na package yenyewe.

## 6. Domain, DNS na SSL

1. Domain iwe kwenye Route Africa cPanel. Pata origin IP halisi na DNS zone kutoka hosting; usitumie localhost/private IP. Tengeneza AutoSSL kwa `elimutaifa.co.tz` na `www.elimutaifa.co.tz` kabla ya proxy.
2. Cloudflare: Add domain → **Free plan**. Linganisha imported records na cPanel zone kabla ya kubadilisha nameservers. Registrar anaweza kuwa Route Africa; badilisha NS kwenda majina mawili halisi uliyopewa Cloudflare.
3. Rekodi: `A @ → ORIGIN_IP` na `CNAME www → elimutaifa.co.tz`, zote Proxied (orange cloud). AAAA iwepo tu ikiwa origin IPv6 halisi inafanya kazi. Mail/MX/SPF/DKIM/DMARC/verification records zihifadhiwe; mail/SMTP/IMAP/FTP hosts ziwe DNS only pale zinapotumika kwa protocols hizo. Usitumie apex iliyoproxyiwa kama mail server target.
4. Ikiwa DNSSEC tayari imewashwa, coordinate kuondoa old DS kabla ya nameserver change, kisha activate DNSSEC/DS mpya baada ya Cloudflare kuwa Active. Hifadhi zone backup; usibadilishe DNSSEC blindly.
5. Cloudflare → SSL/TLS → **Full (strict)**, origin certificate valid/unexpired inayolingana na domain. Washa Always Use HTTPS. Usitumie Flexible: redirect ya package na Secure cookies zinahitaji HTTPS mpaka origin. Kama hosting ina reverse proxy inayotoa HTTP kwa PHP, support arekebishe trusted HTTPS indication; usiamini forwarded headers kutoka arbitrary requests.
6. Package inaredirect HTTP na www kwenda apex HTTPS kwa 307, ikihifadhi query strings na POST. Baada ya cutover hakiki hakuna redirect loop na both hostnames zina certificate kabla ya redirect.

Cloudflare DNS records: [official guide](https://developers.cloudflare.com/dns/manage-dns-records/how-to/create-dns-records/). Mail: [email records](https://developers.cloudflare.com/dns/manage-dns-records/how-to/email-records/). TLS: [Full strict requirements](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/).

## 7. Free CDN & Edge Caching: usanidi wa mradi huu

Cloudflare CDN inatumika kupitia proxied DNS. Free CDN si hosting ya database wala guarantee ya speed/uptime; hosting plan bado inahitajika. Usitumie **Cache Everything** kwa domain nzima.

Tumia rules katika companion file `cloudflare-cache-rules.txt`. Rule ya kwanza ni **Eligible for cache** kwa public static assets pekee na Edge TTL **Use cache-control header if present, use default caching behavior if not**; Browser TTL **Respect origin**. Package ina `assets/.htaccess`: browser 1 hour, edge 7 days. Uploaded image cache inaheshimu existing origin headers.

Rule ya pili iwe **mwisho**: **Bypass cache** kwa requests zote zisizo eligible, ikiwemo admin cookies, non-GET/HEAD, APIs, results, selection, contribution, announcements, PDF endpoint, storage, scripts na PHP. Rule ya mwisho inayolingana ndiyo hushinda conflicting setting. Usiongeze rule ya Cache Everything baada yake.

Query strings ziheshimiwe (Standard/default cache key). Usitumie Ignore Query String: `?v=` inatenganisha asset versions; `year`, `cycle`, candidate searches na PDF preview flags si shared content. HTML/Home/announcements feed hubaki fresh kutoka origin. PDF ina `no-store` na inategemea publication/access; **usi-cache** `announcements/document.php`, hata download ikiwa public.

Ikiwa Route Africa ina Varnish/LiteSpeed cache, support aweke bypass sawa kwa dynamic routes, POST na session cookies. CDN bypass pekee haizuii origin caching.

Cloudflare proxy hubadilisha IP inayoonekana server-side. Omba support restore `REMOTE_ADDR` kupitia trusted `mod_remoteip`/server integration kwa Cloudflare IP ranges pekee; usisome `CF-Connecting-IP` blindly kwenye PHP. Bila hivyo visitors wanaweza kushare rate-limit bucket na 2FA source checks. Aache Pseudo IPv4 overwrite ikiwa hakuna sababu maalumu. Hakiki admin, AJAX na upstream errors bila turning off security ya app.

Rocket Loader na HTML/JS rewriting ziwe Off mwanzoni ili kuepuka kuvunja vanilla JS/chat/ads. Hakiki caching kabla ya kuongeza optimizations. Purge affected URLs baada ya deployment; builder hubadilisha versioned CSS/JS URLs, lakini static assets zisizo na version zinaweza kuhitaji purge. Browser cache ya zamani haiwezi kufutwa kwa Cloudflare purge pekee.

Marejeo: [Cache Rules settings](https://developers.cloudflare.com/cache/how-to/cache-rules/settings/), [default cache behavior](https://developers.cloudflare.com/cache/concepts/default-cache-behavior/), [rule order](https://developers.cloudflare.com/cache/how-to/cache-rules/order/), [restore visitor IPs](https://developers.cloudflare.com/support/troubleshooting/restoring-visitor-ips/restoring-original-visitor-ips/). Free-plan options zikibadilika, tumia settings zinazoonekana kwenye dashboard; configuration haijaapplyiwa kwenye account yako.

## 8. Checks kabla ya kufungua kwa watu

```sh
cd /home/CPANELUSER/public_html
/PATH/TO/PHP scripts/production_preflight.php
/PATH/TO/PHP scripts/healthcheck.php
```

Preflight husoma configuration na checks za filesystem/extensions tu; hai-connect DB wala kutuma email. Healthcheck hu-connect DB na kuangalia cycles; kwenye fresh install itaonyesha failure mpaka cycles/table setup ikamilike. Initializers si healthchecks.

- HTTP→HTTPS na www→apex zinahifadhi path/query; hakuna loops. Source-confirmation links/canonical/sitemap zina domain mpya.
- `/storage/database.php`, `/storage/two-factor-key.php`, `/vendor/autoload.php`, `/includes/content.php`, `/scripts/send_admin_emails.php`, `/.user.ini` na `/release-manifest.json` ziwe 403/404, kamwe 200 au PHP source.
- Admin login/2FA, logout, recovery flow, owner restrictions na blocked admin Messages access vifanye kazi; cookies ziwe Secure/HttpOnly. Hakuna development exception.
- All five result levels: landing, valid/invalid input, school browsing, source confirmation. Candidate identifiers zisipigwe screenshots/logged wazi. Verify current sources kutoka hosting bila kubadilisha published cycles.
- Form One na Form Five school browsing/cycle selectors; usitarajie Form Five index search.
- Announcements search/expand, image/video, PDF collapsed/expanded, no nested scrolling, Download PDF; draft/archived/expired PDF irudishe unavailable publicly.
- Contribution submission, owner/admin unread totals/read state, team chat, email queue/audit na subscriber unsubscribe. Tumia disposable test addresses zako, epuka broadcasting kwa real contributors kama acceptance test.
- Hakiki minute cron log, delivery after browser closed, provider setup, OTP na inbox/spam. Provider acceptance pekee si inbox delivery guarantee.
- Desktop + simu: navigation, cards, chats na PDF fallback links. Visual production checks bado hazijafanyika.

Kwa terminal yako/host, `curl -I https://elimutaifa.co.tz/assets/js/announcements.js` mara mbili: response inayocacheiwa inaweza kuonyesha `CF-Cache-Status: MISS` kisha `HIT` na `Age`. Admin/API/PDF requests **zisioneshe HIT**; DYNAMIC/BYPASS ni kawaida. Headers hizi zina maana tu baada ya DNS kuwa Proxied na Cloudflare Active. Usipaste private URL/tokens kwenye diagnostics.

## 9. Backups, updates na rollback

Backup kila siku database nzima, uploaded images/PDFs na matching encryption key. Keep encrypted copy nje ya hosting; mfano retention 7 daily + 4 weekly kulingana na storage/budget. Hii ni recommendation, automation yake haijawekwa. Test restore kwenye database/site tofauti. Usishare database/key pamoja kwenye public ZIP.

Kwa update: backup → maintenance/drain writes → stop cron → upload release bila ku-overwrite private configuration/uploads → required schema migration kwa setup user → checks → purge asset URLs → start cron → remove maintenance. Package ina generated `storage/development.php`, `email-delivery.php` na `public-alerts.php`; hakiki mabadiliko hayo kabla ya overwrite.

Rollback ya code pekee inaruhusiwa ikiwa schema bado compatible. Ikiwa DB restore inahitajika, preserve/reconcile writes mpya kwanza; kurudisha dump ya zamani kunaweza kupoteza contributions/messages. Restore DB na key yake kama pair. Usitumie old key kwa encrypted records mpya.

## 10. Troubleshooting na handover

| Tatizo | Cha kukagua |
| --- | --- |
| 500 baada ya upload | Error log binafsi, PHP extensions/version, `.htaccess` handler support, permissions; `php_flag` zimeondolewa kwenye package |
| Database connection failed | Prefix ya DB/user, host, privileges, config/env; usibadilishe driver kwenda SQLite |
| 2FA/sender decrypt failed | Matching key ya database, clocks na permissions |
| Redirect loop | Full strict, origin HTTPS na proxy ya hosting; usibadili Flexible kama workaround |
| SSL 525/526 | Origin certificate/chain/hostname/expiry, port 443 |
| Email haziji bila visitors | Cron path, PHP CLI, permissions, sender paused, recipient verification, delivery status/provider quotas |
| 413/upload rejected | PHP upload/post limit na reverse-proxy request limit; PDF max app 10 MB |
| CSS ya zamani | Asset version/purge, browser cache, origin cache |
| Visitors wengi rate-limited pamoja | Trusted original IP restoration server-side |
| PDF missing baada ya import | Protected uploaded documents hazijahama au relative paths/permissions si sahihi |

Handover ijumuishwe: hosting/domain owner, DNS zone export, SSL renewal status, PHP/cron path, DB backup location, private key backup, provider setup, recovery codes kwa owner, restore test date na list ya checks zilizopita. Secrets zisiwe ndani ya document hii.

## 11. Rebuild na mipaka ya uthibitisho

Locally: `C:\xampp\php\php.exe -d extension=zip scripts/build_deployment.php https://elimutaifa.co.tz`, kisha `scripts/verify_deployment.php ZIP_PATH https://elimutaifa.co.tz` kwa PHP yenye ZIP. SHA256 sidecar inathibitisha transfer integrity; ndani ya ZIP kuna per-file manifest.

Local checks/isolated tests hazithibitishi live Route Africa database, DNS, cron, SMTP, SSL, visual layout au upstream availability. Hakuna production deployment, account change, DNS change au real email iliyofanywa wakati wa kuandaa package. Tumia release verification report iliyoambatanishwa kwa matokeo halisi.
