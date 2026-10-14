# ELIMUTAIFA — Mwongozo wa uendeshaji na kutatua matatizo

**Domain:** https://elimutaifa.co.tz  
**Hosting:** Route Africa / cPanel  
**Tarehe ya hali iliyoandikwa:** 12 Oktoba 2026  
**Kwa:** Main owner na msimamizi anayepewa jukumu la kiufundi

> **Sasisho la 12 Oktoba — email:** Sender `info@elimutaifa.co.tz` sasa inafanya kazi kupitia Route Africa SMTP. Login, report ya siku/wiki, verification OTP, contribution alerts na shukrani zimepimwa kwa utumaji halisi. Login/contribution zinatumwa mwisho wa request; cron imewashwa kwa reports saa 06:00 Tanzania na foleni inayobaki. Emails 25 za zamani zimetumwa kwa idhini ya owner. Ukaguzi wa mwisho: pending 0, sent 191, failed 15 za zamani na cancelled 9. Failed hazijarudiwa; cancelled zimetokana na ukaguzi wa ruhusa/wapokeaji. Worker ilitoka kwa exit 0. Haya yanachukua nafasi ya maelezo ya zamani hapa yanayosema SMTP imeharibika au cron imesimamishwa. Angalia [kumbukumbu ya majaribio](email-live-tests-20261012.md). Kufika Inbox kwa kila aina mpya bado kunahitaji owner kuthibitisha. Cloudflare bado imeahirishwa; nameservers ni za Route Africa.

Hifadhi document hii kwenye kompyuta yako. Haina passwords, API keys au recovery codes. Hali ya mfumo inaweza kubadilika baada ya tarehe hii; andika mabadiliko mwisho wa document. Mwongozo huu unakusaidia kufanya kazi za kawaida mwenyewe na kujua lini uombe msaada.

## Yaliyomo

1. [Hali ya sasa](#1-hali-ya-sasa)
2. [Akaunti na sehemu za usimamizi](#2-akaunti-na-sehemu-za-usimamizi)
3. [Ratiba ya ukaguzi](#3-ratiba-ya-ukaguzi)
4. [Backup](#4-backup)
5. [Kurejesha mfumo](#5-kurejesha-mfumo)
6. [Domain na DNS](#6-domain-na-dns)
7. [HTTPS na SSL](#7-https-na-ssl)
8. [Cloudflare na caching](#8-cloudflare-na-caching)
9. [Emails na cron](#9-emails-na-cron)
10. [Database na mafaili](#10-database-na-mafaili)
11. [Update na deployment](#11-update-na-deployment)
12. [Matatizo na suluhisho](#12-matatizo-na-suluhisho)
13. [Usalama na msaada](#13-usalama-na-msaada)
14. [Kumbukumbu za mabadiliko](#14-kumbukumbu-za-mabadiliko)

## 1. Hali ya sasa

| Sehemu | Hali iliyothibitishwa |
| --- | --- |
| Domain na hosting | Zimenunuliwa; domain imeactivateiwa |
| Application | Imewekwa kwenye `/home/elimutai/public_html` |
| Database na data | Data ya mfumo wa awali imehamishwa; counts za tables 15 zililingana wakati wa migration |
| Picha, PDF na encryption key | Zimehamishwa pamoja na data |
| HTTPS | Certificate iliwekwa kupitia Let's Encrypt; homepage na admin login zilifunguka kwa HTTPS |
| Login, 2FA na modules | Mtumiaji alithibitisha checks zake zimepita |
| Full Backup | Imekamilika na ime-downloadiwa tarehe 11 Oktoba 2026; restore bado haijajaribiwa |
| Automatic backups | Hazijawekwa na sisi; ratiba/retention ya JetBackup ya hosting bado haijathibitishwa |
| System emails | Route Africa SMTP imeongezwa live; TLS ya mail.elimutaifa.co.tz:465 imepita. Password/authentication na inbox test bado vinahitaji main owner. Gmail ilikuwa na hostname mismatch |
| Email cron | **Imesimamishwa** kwa comment; usiiwashe kabla ya kurekebisha SMTP na kukagua outbox |
| Reports | Muda uliokubaliwa ni **06:00 asubuhi Tanzania**, kila siku na Ijumaa; hazitumwi cron ikiwa imesimama |
| Cloudflare | Domain imeongezwa kwenye **Free plan**; DNS imeandaliwa, ikiwemo rekodi za techwaretz zilizokosekana kwenye scan |
| Cloudflare activation | Nameservers zimehifadhiwa Route Africa tarehe 11 Oktoba 2026: `dion.ns.cloudflare.com` na `ines.ns.cloudflare.com`. Cloudflare inaonyesha inasubiri propagation; CDN, Full (strict) na Cache Rules bado zinahitaji kukamilishwa/kuthibitishwa |
| Mfumo wa kompyuta ya ndani | Migration lock iliwekwa kuzuia local writes baada ya kuhamisha data; usiwashe local na production kama mifumo miwili ya kuingiza data |

Form Five ina school browsing; independent index search yake bado haijatekelezwa. Admission development imeahirishwa. ELIMUTAIFA ni mfumo huru; taarifa za nje zithibitishwe kwenye taasisi iliyozitoa.

## 2. Akaunti na sehemu za usimamizi

| Sehemu | Unaitumia kufanya nini? |
| --- | --- |
| Route Africa client area | Malipo, renewal, domain, nameservers na support tickets |
| cPanel | Mafaili, databases, SSL, cron, backups na server errors |
| ELIMUTAIFA Admin | Accounts/roles, content, messages, contributions, sources na notifications |
| Cloudflare | DNS baada ya activation, CDN, cache, edge SSL na ulinzi wa web traffic |

Ingia kupitia tovuti rasmi na bookmarks zako. Link ya cPanel yenye `cpsess` ni ya session ya muda; si bookmark ya kudumu wala link ya kutuma kwa watu. Password mpya, 2FA codes na recovery codes ziwekwe kwenye password manager binafsi.

## 3. Ratiba ya ukaguzi

**Kila siku:** fungua homepage, hakiki admin login inapohitajika, contributions/messages mpya na nafasi ya hosting. Emails zikitarajiwa, hakiki inbox/spam na hali ya delivery; kutokea kwa notification kwenye admin hakuthibitishi email imetumwa.

**Kila wiki:** tengeneza backup nje ya hosting, angalia errors na disk usage, hakiki PDF/picha na results/selection pages. Usitumie taarifa binafsi za wanafunzi kwenye screenshots za support.

**Kila mwezi:** hakiki tarehe za renewal ya domain/hosting, certificate expiry, owner/admin access na ukubwa wa logs/backups. Jaribu restore kwenye mazingira tofauti mara kwa mara ukiwa na msaada wa kiufundi.

## 4. Backup

Backup ya leo haijisasishi yenyewe. Tengeneza mpya kabla ya update, migration au restore.

### Full Backup kupitia cPanel

1. Fungua **cPanel → Files → Backup Wizard**.
2. Chagua **Back Up → Full Backup**.
3. **Backup Destination:** chagua **Home Directory**.
4. Chagua notification ya email yako au **Do not send email notification of backup completion**. Notification ya cPanel ni tofauti na worker ya emails ya ELIMUTAIFA.
5. Acha **Include integration links** bila tiki; inaweza kujumuisha credentials za akaunti za nje.
6. Bonyeza **Generate Backup** mara moja.
7. Bonyeza **Go Back**. `[inprogress]` ina maana bado inaandaliwa.
8. Subiri kisha refresh. Ikikamilika, bonyeza jina la faili ku-download.
9. Hakikisha download imekamilika kwenye **Downloads**, si faili la muda kama `.crdownload`.
10. Hifadhi nakala kwenye external drive au hifadhi binafsi yenye ulinzi. Usishirikishe public link.

Backup iliyotengenezwa katika session hii: `backup-10.11.2026_08-01-33_elimutai.tar.gz`, bytes **84,470,345**, kwenye folder ya Downloads. Ukubwa wa backup mpya unaweza kutofautiana.

### Partial Backup

**Backup Wizard → Back Up → Select Partial Backup**:

- **Home Directory:** mafaili, uploads na configurations.
- **Databases:** download database ya ELIMUTAIFA, kwa sasa `elimutai_portal`.
- **Email Forwarders & Filters:** ikiwa unazitumia, hifadhi pia.

Hifadhi Home Directory na database karibu na muda mmoja. Database pekee haina picha/PDF. Mafaili pekee hayana accounts/content/settings za database. Encryption key inayolingana na database inahitajika kwa 2FA na email credentials.

Pendekezo: database/uploads kila siku yenye data mpya, Full Backup kila wiki na kabla ya update kubwa. Retention mfano nakala 7 za kila siku na 4 za kila wiki kulingana na nafasi. Hakikisha una nakala nje ya server kabla ya kuondoa backups za zamani. Icon ya JetBackup haithibitishi automatic backups zimewashwa; uliza support ratiba, retention na restore cost.

Mwongozo wa backup pekee: [backup-cpanel-kiswahili.md](backup-cpanel-kiswahili.md).

## 5. Kurejesha mfumo

Restore inaweza kupoteza data iliyoingizwa baada ya tarehe ya backup. Hifadhi hali ya sasa kwanza na andika muda unaotaka kurudisha.

**Full Backup:** cPanel haisupport restore yake kupitia Backup Wizard. Omba Route Africa wafanye restore; thibitisha kama itaandika juu ya akaunti nzima, databases, emails na mipangilio, na kama kuna gharama.

**Partial Backup:** **Backup Wizard → Restore → Home Directory / Databases / Email Forwarders & Filters**. Upload faili linalolingana na aina hiyo. Usifanye kwenye production kama huna uhakika wa database na mafaili yatakayoandikwa juu.

Kabla ya restore, zuia writes na simamisha email cron kwa msaada wa kiufundi. Database na `storage/two-factor-key.php` virejeshwe kama pair; usitengeneze key mpya. Baada ya restore, jaribu homepage, login/2FA, permissions, content, media, contributions na sources. Kagua outbox kabla ya kuwasha worker: backup ya zamani inaweza kufanya ujumbe uliokwisha kutumwa uonekane pending tena.

## 6. Domain na DNS

Domain ni jina; hosting ndiyo sehemu inayohifadhi mfumo; DNS ndiyo maelekezo yanayopeleka jina kwenye server. Status ya **Active** kwa registrar haithibitishi kila DNS record iko sahihi.

Taarifa za session hii:

```text
Domain: elimutaifa.co.tz
Origin IP: 62.212.70.43
Nameservers za awali: ns1.radns.net na ns2.radns.net
Cloudflare nameservers zilizotolewa:
dion.ns.cloudflare.com
ines.ns.cloudflare.com
```

Majina ya Cloudflare hapo juu ni ya zone iliyoandaliwa sasa. Ukifuta na kuongeza zone upya, hakiki majina mapya kwenye dashboard.

### Kukamilisha nameservers

1. Hakiki rekodi zote za cPanel zimelinganishwa na Cloudflare, ikiwemo custom subdomains, MX, SPF, DKIM, DMARC na verification records.
2. Hakiki DNSSEC/DS kwenye registrar. Ikiwa old DS ipo, coordinate kuiondoa kabla ya kubadilisha nameservers; DS ya zamani inaweza kufanya domain ishindwe kutatuliwa.
3. Route Africa → **My Domains → elimutaifa.co.tz → Nameservers**.
4. Tumia custom nameservers mbili halisi kutoka Cloudflare, kisha save baada ya kuthibitisha mpango wa mabadiliko.
5. Cloudflare → **I updated my nameservers**. Subiri dashboard ionyeshe Active; tofauti za DNS cache zinaweza kuchelewesha kuonekana kwa kila mtumiaji.
6. Baada ya activation, hakiki website, subdomains na email. Rekodi mpya za authoritative DNS zitasimamiwa Cloudflare; kubadilisha cPanel zone pekee hakutoshi.
7. DNSSEC mpya iwekwe kwa DS inayotolewa na Cloudflare baada ya activation ikiwa registrar inasupport; usitumie old DS.

Usibadilishe nameservers kwa kubahatisha ili kutatua tatizo la email. Kurudisha majina ya awali pia kunahitaji zone sahihi na DNSSEC inayolingana.

## 7. HTTPS na SSL

HTTPS husimba mawasiliano kati ya browser na server. Certificate ya domain iliwekwa kupitia **cPanel → Let's Encrypt SSL** baada ya DNS kufanya kazi. `.htaccess` ya application inaelekeza HTTP na www kwenda HTTPS ya apex kwa redirect 307 inayohifadhi request method na query strings.

Certificate ikikaribia expiry, fungua **Let's Encrypt SSL / SSL/TLS** ukague status na auto-renew. Automatic renewal hutegemea domain validation, DNS na hosting kufanya kazi; usidhani inafanikiwa bila kuangalia.

Browser ikionyesha certificate warning, usiipuuze. Hakiki domain spelling, saa ya kifaa, expiry na certificate coverage. Cloudflare ikitumika, kuna certificate ya edge na origin; zote zinahitaji hali sahihi. Tumia **Full (strict)**, si Flexible.

## 8. Cloudflare na caching

Cloudflare ni nyongeza ya DNS/CDN; database na PHP hubaki Route Africa. Hatua hizi bado zinahitaji kukamilishwa kwenye dashboard.

### DNS iliyoandaliwa

- Apex na www: Proxied kwa website.
- Mail, FTP, cPanel, webmail, webdisk, calendars/contacts na service hosts: DNS only.
- `mail-direct` imeongezwa kama A record kwenda origin IP; `mail` ni CNAME yake. MX imeelekezwa `mail.elimutaifa.co.tz` ili email isiende kwenye apex iliyoproxyiwa.
- Calendar/contact SRV targets za apex zimeelekezwa kwenye DNS-only cpcalendars/cpcontacts; ports na priorities zimehifadhiwa.
- Rekodi 21 za techwaretz zilizokosekana kwenye scan ziliimportiwa DNS only. Orodha ilikuwa na records 48 baada ya kuongeza mail-direct.
- SPF/DKIM/DMARC zimehifadhiwa. SPF bado inahitaji ukaguzi kulingana na huduma halisi za kutuma; usibadili policy kwa kubahatisha.

### SSL na cache settings

1. **SSL/TLS → Full (strict)**; origin certificate iwe valid.
2. Washa **Always Use HTTPS** baada ya kukagua redirects.
3. **Caching → Cache Rules:** tumia expressions/settings katika [cloudflare-cache-rules.txt](cloudflare-cache-rules.txt).
4. Rule ya kwanza icache public CSS, JS, fonts na picha tu ndani ya `/assets/` na `/uploads/content/`, kwa GET/HEAD zisizo na admin cookie.
5. Rule ya pili iwe mwisho: **Bypass cache** kwa requests nyingine zote.
6. Browser TTL iheshimu origin; Edge TTL iheshimu cache-control. Default cache key ihifadhi query strings.
7. Usitumie Cache Everything kwa website nzima, Ignore Query String, au cache ya PDF endpoint. Admin, APIs, results, selection, contributions, HTML na sessions zibypass cache.
8. Rocket Loader na rewriting nyingine ziwe Off mwanzoni.
9. Omba Route Africa kurejesha original visitor IP server-side kutoka trusted Cloudflare IP ranges. Bila hivyo rate limits zinaweza kuwachukulia visitors wengi kama IP moja. Usibadilishe PHP kuamini forwarded headers kutoka kila mtu.

Kwa terminal ya mwenye uwezo wa kiufundi:

```sh
curl -I https://elimutaifa.co.tz/assets/js/announcements.js
```

Jaribu mara mbili baada ya Cloudflare kuwa Active/Proxied. Static asset inaweza kuonyesha MISS kisha HIT. Dynamic/admin/API/PDF zisirudishe HIT. Hii si check ya kuonyesha secrets.

Baada ya update, purge URLs za assets zilizoathirika kupitia **Caching → Purge Cache**. Purge haiwezi kufuta browser cache ya kila visitor. Usitumie kufuta database kama suluhisho la CSS ya zamani.

## 9. Emails na cron

Cron ni ratiba ya server inayowasha worker bila kutegemea mtu kufungua website. Mtu asiwe online bado anaweza kupokea email ikiwa cron, sender na recipient settings zinafanya kazi.

### Hali ya tatizo la sasa

TCP connection kwenda Gmail port 587 ilifanikiwa, lakini STARTTLS ilirudisha:

```text
Peer certificate subjectAltName did not match expected name smtp.gmail.com
```

Authentication haikufikiwa kwenye diagnostic hiyo. Route Africa wanahitaji kukagua outbound SMTP routing/redirection na certificate inayorudishwa. Usizime TLS verification, usibadilishe App Password kama suluhisho la certificate mismatch bila ushahidi.

Ujumbe wa support wa kunakili:

> Hosting yangu hm105 inashindwa kutuma kupitia smtp.gmail.com:587. STARTTLS inarudisha “Peer certificate subjectAltName did not match expected name smtp.gmail.com”. Naomba mkague outbound SMTP routing/redirection ili Gmail SMTP ifanye kazi kwa certificate verification.

### Kukagua TLS

**cPanel → Terminal**, paste command moja hii:

```sh
openssl s_client -starttls smtp -connect smtp.gmail.com:587 -servername smtp.gmail.com -verify_hostname smtp.gmail.com -verify_return_error </dev/null
```

`Verify return code: 0 (ok)` inaonyesha certificate verification imepita kwenye connection hiyo. Bado haitoshi kuthibitisha authentication au email delivery. Error ya hostname/chain ina maana tatizo bado lipo.

### Sender na recipients

Main owner hufungua **Admin → Account → System email sender → Change system sender**. Kwa mailbox ya hosting, chagua **Route Africa SMTP**, weka **info@elimutaifa.co.tz** na password ya mailbox (si ya cPanel). Mfumo unatumia `mail.elimutaifa.co.tz`, port **465**, **SSL/TLS** na authentication. Bonyeza **Test connection**, halafu kagua notification inbox na Spam. Password iwekwe kwenye form salama, isiandikwe kwenye chat. Password huhifadhiwa kwa usimbaji na settings hubadilika tu test ikikubaliwa.

Outlook ni ya kusoma/kujibu emails; website hutuma kwa SMTP bila Outlook kuwa wazi. TLS ya endpoint hii ilipita ukaguzi kutoka hosting tarehe 11 Oktoba 2026. Hii haithibitishi password au delivery. Gmail inahitaji Google 2-Step Verification na App Password. Brevo inahitaji verified sender na **API key**, si SMTP key. Provider acceptance si guarantee ya inbox placement.

Patch ya SMTP imehifadhi backup ya files tatu zilizobadilishwa katika `/home/elimutai/smtp-before-20261011.tar.gz`, nje ya public_html. Hii ni backup ya code tu; si ya database au sender settings. Mwongozo wa ziada upo `docs/admin-email.md`.

Owner/admin kila mmoja ahifadhi notification email yake na afanye verification ya OTP katika Account. Kubadili address kunahitaji verification mpya. Huu ni utaratibu wa account notifications; usichanganye na contributors kuingizwa kwenye information updates kupitia contribution flow.

### Kukagua na kurudisha cron

```sh
crontab -l
```

Kwa sasa line ya worker ina comment `# PAUSED SMTP TLS mismatch:`. Cron hiyo haiendeshi worker. Command iliyotumika kabla ya pause ni:

```sh
* * * * * /usr/bin/flock -n /home/elimutai/elimutaifa-worker.lock /usr/local/bin/php /home/elimutai/public_html/scripts/send_admin_emails.php >> /home/elimutai/elimutaifa-worker.log 2>&1
```

Katika cPanel Cron Jobs yenye schedule fields tofauti, weka `*` kila field ya dakika/saa/siku/mwezi/siku ya wiki; **Command** ianze `/usr/bin/flock`, bila zile nyota tano. Hakikisha kuna worker mmoja tu, si line mbili zinazofanana.

**Usiiwashe bado.** Kwanza TLS ipite, sender authentication/test ifaulu, na failed/pending/processing outbox ikaguliwe. Worker ilipojaribiwa iliripoti sent 0, failed 9 katika run hiyo; old failed records pia zilikuwepo. Failed emails hazirudiwi automatically. Kuchochea resend bila kuchunguza provider acceptance kunaweza kutuma duplicates. Usireset outbox yote kwa SQL.

Log ipo `/home/elimutai/elimutaifa-worker.log`, nje ya public_html. Support/developer anaweza kukagua kwa faragha:

```sh
tail -n 30 /home/elimutai/elimutaifa-worker.log
```

Usipost log bila kukagua na kuficha email addresses/tokens. Reports zimepangwa 06:00 EAT kwa chaguo lako, ingawa defaults zinazotajwa kwenye nyaraka za zamani zinaweza kuwa tofauti. Cron isimamapo, checks zinazotegemea worker pia hazifanyi kazi.

## 10. Database na mafaili

```text
Document root: /home/elimutai/public_html
Database: elimutai_portal
Database user: elimutai_etapp
Database host: localhost
PHP CLI: /usr/local/bin/php
```

Paths muhimu ndani ya public_html:

| Path | Maana |
| --- | --- |
| `storage/database.php` | Connection ya database; ina password binafsi |
| `storage/two-factor-key.php` | Encryption key ya 2FA na sender credentials |
| `uploads/content/` | Picha za content |
| `storage/content-documents/` | PDF zilizohifadhiwa kwa ulinzi |
| `.htaccess` | Redirects, routing na protection |
| `.user.ini` | PHP upload/session/error settings |
| `scripts/send_admin_emails.php` | Email/notification worker ya CLI |

Usishirikishe configuration files au kuweka ZIP/SQL/key kwenye public_html. Secrets permissions zilipangwa 600, mafaili ya kawaida 644 na directories kwa kawaida 755 kulingana na ownership. Usitumie 777 kutatua permission error.

Database connection ikishindwa, hakiki jina kamili lenye prefix, user assignment, privileges, host na password kwa faragha. Usibadili driver kwenda SQLite ili kuficha tatizo la MySQL. Usirun initialization/import scripts kwenye database yenye data kwa majaribio.

## 11. Update na deployment

1. Andika kinachobadilika na hifadhi backup ya sasa.
2. Jaribu code locally/kwenye mazingira tofauti kwanza. Hifadhi unrelated changes.
3. Weka maintenance inayodhibiti writes na simamisha cron ikiwa update inagusa data/worker.
4. Upload package halali; extract contents kwenye document root bila kuunda nested folder ya ziada.
5. Usioverwrite database config, matching encryption key, uploaded content au private settings kwa mfano wa package.
6. Schema migration ifanywe kwa script iliyokaguliwa na backup iliyopo; si initializer ya mfumo mpya.
7. Hakiki PHP version/extensions, permissions, redirects na protected paths.
8. Jaribu login/2FA, roles, messages, contributions, results/selection, images/PDF na download.
9. Purge affected static assets Cloudflare ikitumika.
10. Rudisha cron tu ikiwa sender/outbox ziko tayari; ondoka maintenance baada ya checks.
11. Andika tarehe, release na matokeo.

Checks za kiufundi zilizopo:

```sh
cd /home/elimutai/public_html
/usr/local/bin/php scripts/production_preflight.php
/usr/local/bin/php scripts/healthcheck.php
```

Preflight hukagua environment/filesystem. Healthcheck huconnect database na inaweza kupita kwenye initialization/migration logic ya app; kagua scripts kabla ya kuzirun baada ya code changes. Checks hizi si ushahidi wa real email delivery, mobile layout au restore success.

Rollback ya code inafaa ikiwa database schema bado compatible. Restore ya database ya zamani inahitaji kuhifadhi/reconcile data mpya kwanza. Usifute contributions/messages mpya ili kurudisha code.

## 12. Matatizo na suluhisho

| Tatizo | Kagua kwanza | Epuka |
| --- | --- | --- |
| Website haifunguki | Domain/hosting renewal, DNS, server status, kifaa/network nyingine | Kubadili kila DNS record kwa pamoja |
| Domain Active lakini haipatikani | Nameservers, DNSSEC/DS, A/CNAME na propagation | Kudhani invoice paid ndiyo DNS imekamilika |
| 500 / blank page | cPanel Errors, private error log, PHP extensions, .htaccess na permissions | Kuonyesha errors/secrets kwa visitors |
| Database connection failed | Config, prefix, user privileges na huduma ya MySQL | Kufuta database au kuinitialize upya |
| SSL warning / 525 / 526 | Certificate expiry/hostname/chain, origin HTTPS, Full strict | Flexible au kuzima certificate verification |
| Too many redirects | HTTP/www redirects, HTTPS indication ya hosting, Cloudflare SSL mode | Kuondoa security rules kiholela |
| 502 / 504 / timeout | Hosting load, resource limits, origin errors na upstream source | Kurudia submissions nyingi zinazoweza kuunda duplicates |
| 403 | Route/access rules, owner/admin permission, security protection | Kufungua storage/includes/scripts kwa public |
| 404 baada ya update | Folder structure, grouped routes na .htaccess | Kufuta redirects za zamani bila mpango |
| CSS/picha za zamani | Asset versions, browser cache, Cloudflare purge na origin cache | Kufuta data ya database |
| PDF haionekani | Published content, file path, upload success na document protection | Kuweka private storage public |
| Upload inakataa / 413 | App limit ya PDF 10 MB, PHP post/upload limits na hosting limits | Kuongeza limits bila kujua ukubwa/ruhusa |
| Results hazipatikani | Level/year/index sahihi, published cycle na original source | Kutangaza matokeo hayajatoka kwa source failure pekee |
| Selection haipatikani | Cycle/year/round/source; Form Five ni school browsing kwa sasa | Kuahidi Form Five independent index search |
| Login / 2FA inakataa | Saa ya simu automatic, credentials na recovery code binafsi | Kutuma codes/passwords kwa support kwenye public chat |
| 2FA baada ya restore imeharibika | Database na matching encryption key | Kutengeneza key mpya kwa database ya zamani |
| Email haiji | Sender, verified recipient, cron, outbox, log na Spam | Kubonyeza Send mara nyingi |
| TLS hostname mismatch | Outbound SMTP routing/certificate kupitia support | Kuzima TLS verification |
| Duplicate email | Worker duplicates, manual resend, restored outbox na provider history | Kureset failed/pending zote |
| Visitors wengi rate-limited | Original visitor IP restoration baada ya proxy | Kuamini kila forwarded header kwenye PHP |
| Backup inakwama | Disk Usage, completion status na support | Kuzalisha full backups nyingi zinazofanana |

Ukiomba msaada, andika muda wa Tanzania, ukurasa ulioathirika, error halisi, hatua zilizosababisha tatizo na mabadiliko ya mwisho. Ficha candidate IDs, email addresses, passwords, tokens na cPanel session URL kwenye screenshots.

## 13. Usalama na msaada

Hifadhi recovery codes nje ya website kwa faragha. Usizime 2FA ili kutatua tatizo bila mpango wa kurejesha access. Owner protections, CSRF na session security zibaki. Source publication ni uamuzi tofauti na source verification; usipublish taarifa kwa sababu check imepita pekee.

Ukihisi account imevamiwa: tumia kifaa salama, wasiliana na hosting kupitia njia rasmi, hifadhi ushahidi na log kwa faragha, badili credentials zilizoathirika kupitia huduma zake, kagua accounts/cron/files/DNS na restore kutoka nakala iliyothibitishwa inapohitajika. Usifute ushahidi kwa haraka.

**Route Africa:** domain activation, renewal, server/DNS/SSL, outbound SMTP, backup/restore, resource limits na trusted Cloudflare IP restoration.

**Developer wa ELIMUTAIFA:** PHP/database migrations, roles, parser/source retrieval, outbox reconciliation, application errors na feature changes.

**Cloudflare support/docs:** zone activation, edge SSL, DNS proxy na Cache Rules. Usipe mtu credentials zote ikiwa jukumu lake linahitaji sehemu moja tu.

Marejeo rasmi:

- [Kuongeza domain Cloudflare](https://developers.cloudflare.com/fundamentals/manage-domains/add-site/)
- [Full strict SSL](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/)
- [Cloudflare Cache Rules](https://developers.cloudflare.com/cache/how-to/cache-rules/settings/)
- [Mwongozo wa kiufundi wa deployment](deployment-elimutaifa.co.tz.md)
- [Email module](admin-email.md) — maelezo ya module; live SMTP ya Route Africa ina tatizo lililoandikwa hapo juu.

## 14. Kumbukumbu za mabadiliko

| Tarehe EAT | Kilichobadilishwa | Backup iliyotumika | Check/matokeo | Aliyefanya |
| --- | --- | --- | --- | --- |
| 2026-10-11 | Data/application kuhamishwa; HTTPS; full backup; Cloudflare DNS kuandaliwa | Full backup ya 11 Oktoba | Login/modules user-confirmed; SMTP TLS failed; nameservers pending | Owner pamoja na Codex |
|  |  |  |  |  |

**Vitu vinavyobaki:** DNSSEC/nameserver cutover, Cloudflare Full strict/cache rules na live verification, SMTP repair/outbox review/cron resume, automatic backup policy na restore test, pamoja na ukaguzi mpana wa production. Hati hii haimaanishi hatua hizo zimekamilika.
