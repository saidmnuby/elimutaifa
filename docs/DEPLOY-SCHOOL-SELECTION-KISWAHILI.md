# Update ya School Search na Selections — 12 Oktoba 2026

Hii ni update ya ELIMUTAIFA iliyopo Route Africa, si installation mpya. Ina layout za mobile kwa levels zote za results, Form One/Form Five, buttons za School search/Index search na Form Five index search. School search ndiyo default. Haina database dump, passwords, SMTP settings, accounts au uploads. Haihitaji ku-import database; inategemea cycle tables zilizopo tayari kwenye mfumo live.

## 1. Backup kwanza

Katika cPanel → Backup Wizard tengeneza Full Backup na u-download. Mwongozo wa kina: docs/backup-cpanel-kiswahili.md kwenye project yako. Hifadhi nakala ya mafaili ya sasa ya results, selection, assets, includes na script zinazobadilishwa kabla ya overwrite. Manifest kwenye package ina orodha ya mafaili.

## 2. Upload na extract

1. Fungua cPanel → File Manager → Home, yaani `/home/elimutai`. Usianzie ndani ya public_html.
2. Upload ZIP ya `elimutaifa-school-selection-update-...zip` kwenye Home.
3. Chagua ZIP → Extract. Destination iwe `/home/elimutai`. ZIP ina folder `public_html`, hivyo mafaili yataingia katika tovuti iliyopo. Kubali overwrite ya mafaili ya update. Hakikisha domain hii kweli inatumia `/home/elimutai/public_html` katika cPanel → Domains; ikiwa document root ni tofauti, hamisha yaliyomo ndani ya folder la package la public_html kwenda root hiyo.
4. Hakikisha hakuna `/public_html/public_html/`. Faili mpya iwe `/home/elimutai/public_html/includes/form_five_directory.php`.
5. Usibadilishe database.php, email.php, two-factor-key.php, database au root .htaccess. Package haijajumuisha hizo. .htaccess ndogo ndani ya scripts/includes/storage inazuia access ya public.
6. Permissions za kawaida: folders 755, files 644; storage lazima iandikike na PHP ya akaunti. Usitumie 777.

## 3. Form Five directory na cron

Package ina directory kamili ya links 6,309 ya selection ya kwanza 2026. Haina records za wanafunzi. Hutumika tu kama URL, mwaka wa CSEE/intake na verified_at ya cycle live vinafanana na localhost. Ikiwa havifanani au directory imezeeka, ijenge kwenye hosting. School search itaendelea kupatikana wakati directory inaandaliwa.

Katika cPanel → Terminal, thibitisha PHP:

```sh
command -v php
php -v
```

Inahitaji PHP 8.2+ pamoja na curl, dom na pdo_mysql. Kisha:

```sh
cd /home/elimutai/public_html
php scripts/build_form_five_directory.php --budget=20
```

`READY: 6309 schools.` au JSON yenye `"complete":true` inaonyesha directory tayari. Idadi inaweza kubadilika source ikisasishwa. Ikiwa `"complete":false`, rudia command hiyo mpaka complete. Progress huhifadhiwa; usiongeze `--refresh` kila mara. Published cycle not found: owner aangalie cycle Published/default; usiendeshe seed/migration bila kukagua data iliyopo.

Katika cPanel → Cron Jobs, chagua Every 5 Minutes (minute `*/5`, sehemu nyingine zote `*`). Command ikiwa `command -v php` imeonyesha `/usr/local/bin/php` ni:

```sh
/usr/local/bin/php /home/elimutai/public_html/scripts/build_form_five_directory.php --budget=20 >> /home/elimutai/form-five-directory.log 2>&1
```

Ikiwa path ya PHP ni tofauti, tumia path hiyo kamili. Omitting --cycle husasisha default Published cycle pekee. Kwa cycle nyingine Published, ongeza cron tofauti na `--cycle=KEY_HALISI`, kutoka cycle management; usikisie key. Usiondoe cron za emails/reports zilizopo. Script huzuia runs kugongana; directory mpya hujengwa baada ya siku moja na ya zamani inaweza kutumika hadi siku saba. Log iko nje ya public_html; ikague na ipunguze ikikua. Cron inahitajika ili index search isiache kufanya kazi directory ikizeeka.

## 4. Ukaguzi baada ya upload

- Refresh kwa Ctrl+F5; kama Cloudflare caching ipo, purge URLs za CSS/JS zilizobadilishwa. Usicache HTML ya search au candidate responses.
- Fungua results za ACSEE/CSEE/FTNA/PSLE/SFNA: School search iwe default; kubadili Index search kuonyeshe form hiyo pekee.
- Kwenye simu, cards za juu zibaki, kila candidate awe na card yake, search ibaki chini na ionekane keyboard ikipanda. Scroll hadi candidate wa mwisho. Jaribu pia desktop.
- Fungua `/selection/form-one/` na `/selection/form-five/`. Jaribu shule na index inayojulikana; taarifa za mwanafunzi huyo zilingane na source rasmi. Index ya Form Five isionyeshe wanafunzi wengine.
- Badilisha cycle na ujaribu index isiyopatikana: ujumbe wa kutopatikana usiwe uthibitisho wa kutopangiwa. Directory isiyokuwa tayari na source failure zina ujumbe tofauti.
- Thibitisha login, announcements na emails bado vinafanya kazi. Update hii haibadilishi SMTP au email cron.

## 5. Tatizo na kurudisha nyuma

HTTP 500: soma cPanel → Errors, thibitisha PHP version/extensions na kwamba mafaili yote yame-extract. Usionyeshe errors kwa visitors. Directory build failed: kagua log, subiri source ipatikane kisha rudia command; progress itarudi pale ilipoishia. Usifute cycles au data ili kujaribu kutatua.

Kurudi nyuma: restore mafaili yaliyobadilishwa kutoka backup ya kabla ya update; kwa mafaili mapya tumia manifest kutambua yaliyoongezwa. Sitisha cron hii mpya ikiwa unarudisha mfumo wa zamani. Usirestore database ya zamani bila sababu ya database yenyewe, kwa sababu unaweza kupoteza contributions/messages mpya.

## Hali ya validation kabla ya package

PHP syntax ya mafaili ndani ya package imekaguliwa. Isolated directory tests na localhost HTTP test ya mwanafunzi mmoja zilipita; school/index zinalingana pia kwa jaribio la user. Keyboard ya simu halisi na production bado vinahitaji ukaguzi baada ya upload. Package haijadeployiwa moja kwa moja.
