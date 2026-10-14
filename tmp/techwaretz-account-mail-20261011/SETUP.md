# TechwareTz — Akaunti, oda, email na Google Sheets

## Kilichowekwa

- Wateja wanajisajili na kuingia kabla ya kutuma oda.
- Password hutunzwa kwa password_hash; login ina CSRF, session regeneration, inactivity expiry na rate limits.
- Kila oda huhusishwa na customer ID. Akaunti haipewi oda za zamani kwa kulinganisha email pekee.
- Database tofauti ya SQLite iko storage/techwaretz.sqlite. PDO MySQL pia inaweza kusanidiwa kupitia mfano wa config; MySQL bado haijajaribiwa.
- Email na Google Sheets zina outbox ya database: oda pamoja na kazi za notification huhifadhiwa kwenye transaction moja.
- Admin anaona oda, anabadilisha hatua na kurudia notification zilizokwama.
- Email inatumwa kwa mmiliki tu. Password na tracking token hazitumwi kwenye email au Sheet.
- Google Sheet imeundwa kwenye Drive yako. Link na jina la tab vimewekwa kwenye config ya local.

## Configuration ya siri

Faili storage/config.php tayari ina recipient na Sheet ID. Ongeza settings kutoka storage/config.example.php; usiibadilishe kwa mfano mzima bila kuhifadhi settings zilizopo. Faili hii imezuiwa kupitia HTTP na imewekwa kwenye .gitignore.

Usitume password au Google private key kwenye chat. Ziweke moja kwa moja kwenye configuration ya local. Environment variables zenye prefix TECHWARETZ_ zinaweza kutumiwa badala ya config.

### Email (SMTP)

Weka smtp_host, smtp_port, smtp_encryption (tls au ssl), smtp_user, smtp_password na mail_from. notify_email tayari imesanidiwa. mail_from iwe sender anayeruhusiwa na mtoa huduma wako. Kwa Gmail, tumia App Password inayotolewa na Google pale inapopatikana kwa akaunti yako; usitumie password ya kawaida ya email. Usizime TLS certificate verification.

PHPMailer imewekwa ndani ya lib/phpmailer pamoja na leseni yake; hakuna utegemezi wa vendor au secrets za ELIMUTAIFA. Settings za SMTP zilikidhi ukaguzi wa configuration tarehe 10 Oktoba 2026, lakini ukaguzi wa Google Sheets haukuthibitisha utumaji wa email halisi.

### Google sign-up na sign-in

Kuingia na kujisajili kupitia Google kunatumia OAuth client ya aina **Web application**, tofauti na service account ya Google Sheets. Credentials za local zimesanidiwa kwenye storage yenye ulinzi. Tarehe 11 Oktoba 2026, ruhusa halisi ya Google, code exchange na userinfo callback vimefika TechwareTz na kutambua akaunti ya email iliyopo; kukamilisha login kunahitaji kuunganisha akaunti hiyo kwa nenosiri lake.

Kwenye Google Cloud sanidi OAuth consent screen na unda Web application client. Weka Authorized redirect URI hii kwa local, bila kuongeza slash au kubadilisha host:

```text
http://localhost/techwaretz/google-auth.php
```

Ongeza `google_oauth_client_id`, `google_oauth_client_secret` na `google_oauth_redirect_uri` kutoka `storage/config.example.php` kwenye config binafsi bila kuondoa settings zilizopo. Environment variables zinazolingana ni `TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID`, `TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET` na `TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI`. Usitumie JSON key ya Sheets kama OAuth client secret, wala kutuma secret kwenye chat. Hosting inahitaji callback yake halisi ya HTTPS na setting inayolingana.

Kwa JSON ya **Web application OAuth client**, tumia utility hii ya CLI pekee ili kuhifadhi settings tatu za OAuth huku settings nyingine zikibaki. Usitumie service-account JSON ya Sheets. Hifadhi JSON kwenye sehemu binafsi yenye ulinzi, ikiwezekana nje ya document root; kwa Apache ya local, `storage/` lazima ibaki na `Require all denied` na JSON zake zipuuzwe na Git.

```powershell
& C:\xampp\php\php.exe C:\xampp\htdocs\techwaretz\setup-google-auth.php --configure "C:\xampp\htdocs\techwaretz\storage\google-oauth-client.json"
& C:\xampp\php\php.exe C:\xampp\htdocs\techwaretz\setup-google-auth.php --status
```

Callback iliyopo kwenye config hutumika tu ikiwa imesajiliwa sawasawa ndani ya JSON; ikiwa haipo au ni tupu, default ni `http://localhost/techwaretz/google-auth.php`. Baada ya kuhamisha project, callback inaweza kuwekwa wazi kwa kuongeza `--redirect-uri "http://localhost/techwaretz/google-auth.php"` kwenye `--configure`; nayo lazima ilingane na URI iliyosajiliwa. Utility haibuni callback kutoka Host header wala kuchagua URI ya kwanza ya JSON. Inafanya atomic replacement ndani ya storage yenye ulinzi, bila kuchapisha secret; ikishindwa, haifuti au kutruncate config ya awali. Environment overrides zina kipaumbele na huripotiwa bila kuonyesha thamani.

`--status` hurudisha booleans pekee bila mtandao, database au email; kupitia HTTP utility hurudisha 404. Ukaguzi huu hauhakikishi kwamba Google imekubali secret au kwamba login halisi imefaulu. `tests/setup-google-auth.php` hutumia config na OAuth credentials bandia pekee, pamoja na ukaguzi wa callback, preservation, lock na failed updates. Kwa server tofauti na Apache, block storage kwa usanidi wake badala ya kuitegemea `.htaccess`; utility hii inalenga setup ya Apache ya sasa.

Server hubadilisha authorization code kwa PKCE na kusoma Google userinfo; utambulisho huhusishwa na Google `sub`. Email inayofanana na akaunti iliyopo haiunganishi akaunti moja kwa moja wala kuhamisha oda. Baada ya Google kuthibitisha utambulisho, akaunti ya password inayostahili inaweza kuunganishwa kupitia uthibitisho wa server-session unaoisha baada ya dakika kumi. Mteja lazima aingie kwa nenosiri la akaunti hiyo hiyo na achague wazi checkbox ya kuunganisha Google. Kuangalia ukurasa au kujaribu nenosiri lisilo sahihi hakuongezi muda wa uthibitisho. Login ya kawaida bila checkbox huondoa ombi la kuunganisha; Google identity nyingine iliyopo haiandikwi juu yake. Password, OTP na oda hubaki kwa customer ID ileile. Google sign-up inahitaji ridhaa ya kujisajili. Akaunti mpya ya Google bado lazima ithibitishe email kwa OTP ya TechwareTz kabla ya kutuma oda.

### Google Sheets — ruhusa ya server

Muunganisho wa Google Drive wa chat umetumika kuunda Sheet. Server ya PHP inahitaji ruhusa yake binafsi ili isawazishe oda hata chat ikiwa imefungwa.

1. Kwenye Google Cloud project yako, enable Google Sheets API.
2. Unda service account maalumu ya TechwareTz na credentials zake za JSON. Hakuna domain-wide delegation inayohitajika.
3. Weka key file kwenye sehemu yenye ulinzi, ikiwezekana nje ya Apache document root. Weka absolute path yake kwenye google_service_account_file.
4. Mmiliki ashare Sheet hii pekee kwa email ya service account kwa Editor. Usifanye Sheet kuwa public.
5. google_sheet_id na google_sheet_tab tayari vimewekwa. Tab inaitwa Orders.

#### Ukaguzi na kuweka key ya local

`setup-sheets.php` ni utility ya command line pekee; kupitia HTTP hurudisha 404. Haiunganishi database, kuunda oda au kutuma email. `--status` hukagua settings na key bila mtandao na bila kuonyesha siri:

```powershell
& C:\xampp\php\php.exe C:\xampp\htdocs\techwaretz\setup-sheets.php --status
```

Baada ya mmiliki kupakua service-account JSON, ihifadhi kwenye sehemu binafsi yenye ulinzi. Usiiweke kwenye chat, Drive ya umma, repository au folder ya kawaida ya website. Kwa local Apache, `storage/google-service-account.json` ndani ya TechwareTz imezuiwa kupitia HTTP na JSON zote za storage zimepuuzwa na Git; kwa hosting tumia sehemu nje ya document root. Utility inakubali absolute path ya faili iliyopo, huthibitisha JSON na RSA key, na huhifadhi path pekee huku settings nyingine zikibaki:

```powershell
& C:\xampp\php\php.exe C:\xampp\htdocs\techwaretz\setup-sheets.php --configure "C:\xampp\htdocs\techwaretz\storage\google-service-account.json"
& C:\xampp\php\php.exe C:\xampp\htdocs\techwaretz\setup-sheets.php --check-access
```

`--check-access` huomba OAuth token na kusoma metadata ya Sheet tu. Haichapishi token/key, haisomi taarifa za wateja, wala kuthibitisha uwezo wa kuandika. Environment variables za `TECHWARETZ_GOOGLE_*` zina kipaumbele kuliko config. Uthibitisho wa utumaji unahitaji oda iliyohifadhiwa kusawazishwa, kisha reference yake kukaguliwa kwenye Sheet.

`tests/setup-sheets.php` hutumia credentials bandia na config za muda pekee. Haitumii config halisi, database, email au Google.

Hali ya usanidi wa local tarehe 10 Oktoba 2026: Google Sheets API imewashwa kwenye project `techwaretz-orders`. Service account `techwaretz-orders-sync@techwaretz-orders.iam.gserviceaccount.com` imepewa Editor kwenye Sheet ya oda pekee, bila majukumu ya ziada ya Cloud. Key iliyotolewa na mmiliki imehakikiwa na path yake imewekwa kwenye config binafsi. OAuth na tab `Orders` vimethibitishwa. Oda moja iliyokuwa pending imesawazishwa; usomaji wa row yake kutoka Google umethibitisha columns zote 15 zinalingana na database, bila nakala ya reference. Ukaguzi huu ulitumia Sheets pekee; haukutuma email.

HTTP HEAD kwenye Apache ya local imethibitisha 403 kwa key na `storage/config.php`, na 404 kwa utility ya CLI `setup-sheets.php`. Yaliyomo kwenye faili za siri hayakuombwa kupitia HTTP.

Worker hutumia scope ya spreadsheets, OAuth token endpoint ya Google na Sheets API pekee. Inatumia RAW ili maandishi yanayoanza na '=' yasiwe formulas. Inatafuta reference ya oda kabla ya append, na kusasisha row yake wakati hatua inapobadilika. Sheet hii iwe ya oda pekee; usibadilishe column A au kuingiza rows zilizofanana.

References: https://developers.google.com/identity/protocols/oauth2/service-account and https://developers.google.com/workspace/sheets/api/reference/rest/v4/spreadsheets.values/append

## Notification delivery na retries

Baada ya oda kuhifadhiwa, server hujaribu kazi za notification zilizosanidiwa. Hitilafu hubaki kwenye outbox na zina backoff. Admin anaweza kutumia Retry pending notifications. Kwa retry za kujitegemea, sanidi hosting scheduler/Task Scheduler kuendesha PHP worker.php kwa muda unaotaka; scheduler haijawekwa kwenye kompyuta hii.

Worker huchukua lock moja ili kuzuia Sheets append zinazoshindana. Email ina stable Message-ID, lakini SMTP acknowledgement ikipotea baada ya provider kupokea ujumbe, retry inaweza kutoa nakala; delivery ni at-least-once, si guarantee ya exactly-once. Status ya Google Sheets husawazishwa na worker baada ya admin kuibadilisha.

## Admin

Weka admin_hash kwenye config kwa hash ya password unayochagua, au TECHWARETZ_ADMIN_HASH environment variable. Hakuna default password. Nenosiri halijawekwa kwa akaunti halisi ya mmiliki. Usitumie credentials za tests kwenye mazingira halisi.

## Database na legacy

Schema huanzishwa kwa dedicated TechwareTz database pekee. migrate-legacy.php huingiza legacy JSON requests bila kuzifuta, bila kuzifunga kwenye email ya akaunti mpya na bila kutuma notifications. Script hii imeingiza ombi moja la zamani la majaribio. Backup database kabla ya deployment au kubadilisha DSN. Kubadilisha SQLite kwenda MySQL hakuhamishi rekodi moja kwa moja.

## Checks

tests/backend.php hutumia in-memory SQLite na mock transports: hakuna email au Google writes. tests/http.ps1 inalenga 127.0.0.1:8094 pekee, kwa server yenye TECHWARETZ_DB_DSN inayoelekea storage/http-tests.sqlite na integrations zilizozimwa. Test server ina test-only owner password na isitumike kwa huduma halisi. Test fixtures ni tofauti na database ya local website.

`tests/google-auth.php` hukagua OAuth state, PKCE, ridhaa, utambulisho, kuzuia automatic email linking, password, pending proof expiry, explicit connection, OTP, ownership na rollback. Hutumia SQLite ya kumbukumbu na majibu bandia ya Google; haisomi config binafsi wala kutumia mtandao, email au database halisi. Endesha kwa `& C:\xampp\php\php.exe C:/xampp/htdocs/techwaretz/tests/google-auth.php`.

Kabla ya public launch: configure HTTPS, owner credentials, SMTP na Google runtime credentials kwa hosting; test delivery kwa idhini; finalize retention na contact details. Email verification ya OTP imejengwa na inahitajika kabla ya oda; utumaji wake halisi unahitaji ukaguzi tofauti wa SMTP. Password recovery bado haijajengwa. Akaunti haipewi rekodi nyingine kwa kufanana email.

## Fomu ya mradi

`request.php` ina hatua za kukusanya requirements, maswali yanayofuata aina ya website na review ya majibu kabla ya kutuma. Draft inawekwa kwenye browser ya mteja; kuhifadhi draft hakutumi oda au email. Oda inahitaji login pamoja na email iliyothibitishwa. Majibu ya ziada yanahifadhiwa kwenye order JSON iliyopo; muhtasari unaosomeka hutumwa kwenye column iliyopo ya Project details, kwa hiyo hakuna mabadiliko ya columns za Google Sheet yanayohitajika.

## Muonekano wa email

Email za oda kwa mmiliki na OTP kwa mteja zinatumia kadi ya HTML yenye rangi za TechwareTz, pamoja na plain-text AltBody. Email ya oda ina reference, muda wa EAT, status, mawasiliano na requirements zote zinazotumwa na fomu. Maandishi ya mteja yana escaping; password, tracking code na taarifa za ndani haziongezwi. OTP ina tarakimu sita, expiry dakika 10 na maelekezo ya usalama kwa EN/SW; code haipo kwenye subject au preheader.

Previews za taarifa bandia pekee: previews/order-email.html na previews/otp-email.html. Zimekaguliwa kwenye browser ya desktop na simu; huu si uthibitisho wa delivery au rendering ndani ya Gmail/Outlook. Recipients, outbox na OTP verification rules hazijabadilishwa. Hakuna email ya majaribio iliyotumwa kwa ukaguzi huu.

Google Auth Platform branding imehifadhiwa tarehe 11 Oktoba 2026 kwa idhini ya mmiliki ya User Data Policy. Web OAuth client ya local imesanidiwa, na mawasiliano halisi ya Google hadi callback yamethibitishwa. Kuingia kwa customer session baada ya kuunganisha akaunti iliyopo ni ukaguzi tofauti unaohitaji nenosiri la mmiliki wa akaunti hiyo.

Vipimo vya tests/email-templates.php vimepita checks 137, ikiwemo MIME multipart/alternative yenye HTML na plain text kwa email zote mbili. PHPMailer preSend imetumika bila kutuma ujumbe. Backend na OTP regression tests pia zimepita kwenye SQLite ya kumbukumbu na mock transports.
