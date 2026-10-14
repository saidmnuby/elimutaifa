# ELIMUTAIFA — Jinsi ya kufanya backup kwenye cPanel

Mwongozo wa mmiliki wa elimutaifa.co.tz · Route Africa · 11 Oktoba 2026

Backup ni nakala ya mfumo inayokusaidia kurejesha mafaili na data baada ya hitilafu, kufutwa au update yenye tatizo. Backup uliyo-download leo haiendelei kujisasisha; tengeneza mpya mara kwa mara.

## 1. Tengeneza backup kamili

1. Ingia cPanel kupitia akaunti yako ya Route Africa. Usihifadhi au kushirikisha link yenye `cpsess`; ni link ya session ya muda.
2. Kwenye **Files**, fungua **Backup Wizard**.
3. Bonyeza **Back Up**, kisha **Full Backup**.
4. Katika **Backup Destination**, chagua **Home Directory**. Hii huhifadhi nakala ndani ya hosting, nje ya folder ya tovuti.
5. Chagua **Do not send email notification of backup completion** ikiwa hutaki notification. Unaweza kuchagua email yako ikiwa unataka notification ya cPanel; hii ni tofauti na email worker ya ELIMUTAIFA.
6. Acha **Include integration links** bila tiki; inaweza kujumuisha credentials za akaunti za nje.
7. Bonyeza **Generate Backup** mara moja.
8. Bonyeza **Go Back**. Chini ya **Backups Available for Download**, utaona jina la faili na `[inprogress]` wakati backup ikiandaliwa.
9. Subiri, kisha refresh ukurasa. Usibonyeze Generate Backup tena wakati ile ya kwanza inaendelea.
10. Ikikamilika, `[inprogress]` itaondoka na faili litaonekana kuwa tayari ku-download. Bonyeza jina lake, mfano `backup-10.11.2026_08-01-33_elimutai.tar.gz`.
11. Angalia folder ya **Downloads** kwenye kompyuta yako. Hakikisha download imekamilika, faili lina ukubwa unaoeleweka na halina kiambishi cha download ya muda kama `.crdownload`.

Full Backup hujumuisha mafaili ya akaunti, databases na mipangilio ya cPanel. Kuhakikisha faili lime-downloadiwa pekee hakuthibitishi kuwa restore itafaulu; jaribio la restore kwenye mazingira tofauti ndilo uthibitisho bora.

## 2. Hifadhi nakala salama

- Tengeneza folder binafsi, mfano **ELIMUTAIFA Backups / 2026-10-11**. Hifadhi faili bila kubadilisha yaliyomo.
- Weka nakala nyingine kwenye external drive au hifadhi binafsi yenye ulinzi wa akaunti na 2FA. Usishirikishe kwa public link.
- Backup ina taarifa za watumiaji, mipangilio na secrets. Usiiweke `public_html`, Git, attachment ya public au ukurasa wa website.
- Andika tarehe, ukubwa na sababu ya backup, mfano “kabla ya update ya messages”.
- Nakala ya hosting pekee haitoshi ikiwa akaunti au server itapata tatizo. Hakikisha una nakala nje ya hosting.

## 3. Backup za sehemu unazoweza kurejesha kupitia cPanel

Katika **Backup Wizard → Back Up**, sehemu ya **Select Partial Backup** ina:

- **Home Directory**: download ya mafaili ya akaunti, ikiwemo code, uploads na configuration files.
- **Databases**: chagua na download database ya ELIMUTAIFA, kwa sasa **elimutai_portal**. Ikiwa jina litabadilika baadaye, hakiki connection configuration kwa faragha.
- **Email Forwarders & Filters**: hifadhi hizi ikiwa unazitumia.

Kwa nakala ya ELIMUTAIFA inayoweza kurejeshwa, hifadhi **Home Directory na database pamoja**, karibu na muda mmoja. Database pekee haina picha/PDF; mafaili pekee hayana accounts/content/settings za database. `storage/two-factor-key.php` inayolingana na database ni muhimu kwa 2FA na encrypted email settings; usiibadilishe na key mpya wakati wa restore.

## 4. Kurejesha baada ya tatizo

**Full Backup:** cPanel hii haisupport kurejesha full backup kupitia Backup Wizard. Wasiliana na Route Africa, waambie tarehe na jina la backup unayotaka kurejesha. Thibitisha kama restore itagusa akaunti nzima, databases, emails na mipangilio. Uliza kama kuna gharama kabla ya kuagiza restore.

**Partial Backup:** fungua **Backup Wizard → Restore**, chagua **Home Directory**, **Databases**, au **Email Forwarders & Filters**, kisha upload faili linalolingana. Restore inaweza kuandika juu ya data ya sasa. Kabla yake, hifadhi backup ya hali ya sasa na hakikisha umechagua database sahihi. Ikiwa huna uhakika, tumia msaada wa Route Africa.

Baada ya restore, hakiki homepage, login na 2FA, accounts/roles, announcements, picha/PDF na database. Hakiki pia sender, email outbox na cron kabla ya kuziruhusu kutuma: backup ya zamani inaweza kurudisha ujumbe uliokwisha kutumwa kwenye hali ya kusubiri.

## 5. Ratiba rahisi

- Kabla ya kila update kubwa, migration au restore: tengeneza backup mpya.
- Kila siku ikiwa kuna contributions/content mpya: hifadhi database na uploaded files mpya. Full Backup inaweza kutumika ikiwa ukubwa na nafasi vinaruhusu.
- Angalau kila wiki: Full Backup na nakala nje ya hosting.
- Hifadhi mfano nakala 7 za kila siku na 4 za kila wiki, kulingana na nafasi na mahitaji yako. Usifute nakala pekee iliyothibitishwa.
- Uliza Route Africa kama **JetBackup 5** inafanya backup kiotomatiki, mara ngapi, inahifadhi kwa siku ngapi na restore inafanywaje. Kuonekana kwa icon pekee hakuthibitishi kuwa automatic backups zimewashwa.

Mwongozo huu haujaweka automatic backups. Full Backup ya 11 Oktoba 2026 ilionekana **complete** kwenye cPanel na ika-downloadiwa, ukubwa bytes **84,470,345**. Restore yake bado haijajaribiwa.

## 6. Backup ikikwama

- Ikiwa `[inprogress]` inaendelea kwa muda mrefu, angalia nafasi ya hosting kupitia **Disk Usage** na uwasiliane na support. Usizalishe backup nyingi zinazofanana.
- Ikiwa download imekatika, jaribu ku-download tena kutoka kwenye orodha ya backup iliyokamilika.
- Ikiwa hakuna nafasi, kwanza hakikisha nakala iliyopo imehifadhiwa salama nje ya hosting. Usifute database, configuration files au uploaded content ili kupata nafasi.
- Support ikiomba password au backup kupitia njia isiyo salama, omba njia yao rasmi ya kushughulikia restore. Usipost backup kwenye public link.
