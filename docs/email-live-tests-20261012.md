# Majaribio ya email — 12 Oktoba 2026

> **Tatizo bado lipo kwa Gmail:** owner ameripoti bounce mpya ya login iliyotumwa 12 Oktoba 2026 saa 01:56:29 EAT. Route Africa ilikubali SMTP, lakini MailBaby ikaikataa baadaye kwa `550 200 rSPAM`. Jedwali hapa chini linathibitisha application/SMTP acceptance pekee, si delivery. DNS ya authoritative ns1.radns.net na Google 8.8.8.8 zote zina SPF yenye `include:spf-c.mailbaby.net`. Ukurasa wa MailBaby SPF Details unaonyesha syntax/lookup/authentication Passed, huku spam tests zikionyesha SPF failure history, sender flags na DBL_SPAM. Sababu mahsusi za kila reputation flag bado zinahitaji review ya MailBaby/Route Africa; usibadili template au DNS kwa kubahatisha.

Sender wa mfumo ni `info@elimutaifa.co.tz`, kupitia SMTP ya Route Africa. Password na OTP hazijawekwa kwenye hati hii.

## Matokeo yaliyothibitishwa

| Jaribio | Matokeo ya mfumo |
| --- | --- |
| Report ya siku | Emails 2 zenye hali `sent` |
| Report ya wiki | Emails 2 zenye hali `sent` |
| Login halisi ya owner | Emails 2 zenye hali `sent`; login na 2FA zilionekana kwenye dashboard |
| Contribution kupitia fomu ya tovuti | Contribution #16 ilipokelewa; alerts kwa staff zilitumwa papo hapo |
| Shukrani kwa contributor | SMTP ilikubali email 1; jaribio la kurudia shukrani lilizuiwa |
| Verification OTP | Email halisi ilitumwa kwa email iliyothibitishwa ya main owner; challenge ya majaribio ilithibitishwa kwenye database ya muda pekee |
| Foleni ya zamani | Kwa idhini ya owner, emails 25 zilitumwa, hakuna failure mpya kwenye batches; failed za zamani hazikurudiwa |

OTP ya majaribio haibadili verification au password ya akaunti halisi. Jaribio la shukrani lilitumia database ya muda ili kutovunja kikomo cha shukrani moja kwa email kwa siku. Contributions #15 na #16 zimeachwa zikiwa zimeandikwa wazi kuwa majaribio.

SMTP kukubali email na hali `sent` si uthibitisho wa Inbox. Owner anahitaji kuangalia Inbox/Spam na ujumbe wowote wa delivery failure. User alithibitisha kupokea login kwenye Gmail kabla ya majaribio haya; kupokea kila aina mpya hakujathibitishwa bado.

## Utumaji wa papo hapo

Hosting sasa ina maboresho ya `includes/admin_email.php` na `includes/contribution_email.php`. `storage/email-delivery.php` ina `return ['mode'=>'request'];`. Login, alerts za contribution na shukrani zinashughulikiwa mwisho wa request kwa keys za request hiyo pekee. Cron bado inahitajika kwa reports na foleni inayobaki. Report time iliyokaguliwa ni **06:00 Africa/Dar_es_Salaam**.

Backup za kabla ya mabadiliko zipo nje ya public_html:

- `/home/elimutai/email-instant-before-20261012.tar.gz` — faili mbili za PHP.
- `/home/elimutai/email-delivery-before-20261012.php` — delivery mode ya awali.
- `/home/elimutai/cron-before-resume-20261012.txt` — cron kabla ya kurudishwa.

Kifurushi `deployment/email-instant-20261012.zip` kilihakikiwa hosting kwa SHA-256: `3dd563f0ae667a4e040b1550bf71d4a64e570a0791d09c767d04c6253df02b2e`.

PHP lint ya faili mbili ilipita hosting. Local isolated tests zilizopita: admin_email, contribution_staff, contribution_email, email_verification na notifications. Tests hizo hazikutuma email halisi; utumaji halisi ulipimwa tofauti hosting kama jedwali linavyoonyesha.

## Cron na hali ya mwisho

### Jaribio tofauti la email ya kawaida kupitia Webmail

Barua moja ya plain text yenye subject `Jaribio la barua ya kawaida - 12 Oktoba` ilitumwa kupitia Roundcube kwenda Gmail ya owner. NDR mpya ilionekana kwenye Inbox ya sender: `550 200 rSPAM`, MailBaby queue ID `1a12d4382690007797`. Hivyo ordinary outbound email bado haijafanya kazi kwa recipient huyu. Ujumbe wa awali wa kawaida uliwekewa Not Spam, na ukurasa ukathibitisha flag; hiyo haikuzuia rejection ya jaribio jipya.

Public DNS checks: ns2.radns.net ina SPF ileile yenye MailBaby include; Google DNS ina DKIM public record ya default._domainkey na DMARC `p=none`. Uwepo wa DKIM public key si uthibitisho kwamba ujumbe huu ulisainiwa au signature ilipita. cPanel Email Deliverability Manage ilikwama Loading hata baada ya reload moja, hivyo validation yake haijathibitishwa. Hakuna DNS, password, mailbox permissions au application configuration iliyobadilishwa kwenye jaribio hili. Block ya MailBaby inahitaji provider review/retest; hakuna mafanikio ya Gmail yanayodaiwa.

Cron ya dakika moja imerudishwa, ikihifadhi cron nyingine kama zilivyokuwa. Worker halisi iliendesha kwa `flock`, ikatoa `Sent: 0; failed: 0` baada ya foleni kutumwa, na exit code 0. Ratiba ina daily na weekly enabled, saa 06:00 EAT. Ukaguzi wa mwisho: sent 191, failed 15 za zamani, cancelled 9, pending 0. Cancellation inaheshimu ukaguzi wa wapokeaji na ruhusa. Kuendesha cron na worker kwa mafanikio hakuthibitishi report ya saa 06:00 ya kesho kabla haijafika saa hiyo.
