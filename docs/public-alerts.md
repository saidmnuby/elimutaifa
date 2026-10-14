# Taarifa za matokeo na selection kwa contributors

Contribution yenye email sahihi inaunganisha mtumiaji na taarifa mpya moja kwa moja, bila checkbox au email ya kuthibitisha. Form inaeleza matumizi ya email kabla ya Send. Simu pekee au contact tupu haiingizi mtumiaji kwenye taarifa za email. Usajili unaweza kuhifadhiwa hata sender akiwa paused; delivery inasubiri huduma ya email. Chaguo la awali la kuacha taarifa halibadilishwi na contribution nyingine. Subscribers wa pending wanaotoa contribution mpya huwashwa moja kwa moja, na confirmation emails zao za zamani hazitumwi tena. Links za zamani za confirmation zinaendelea kusaidiwa kwa pending records zilizobaki.

Usajili unahusu ACSEE, CSEE, FTNA, PSLE, SFNA, Form One na Form Five. Mfumo unatambua cycles zilizochapishwa na kuthibitishwa ndani ya ElimuTaifa; haujui kuwa source imetoa taarifa mpaka owner aichunguze na kuichapisha hapa. Existing/inherited exam mappings zisizo na live verification hazitangazwi. Mappings zilizokuwepo wakati wa contribution au usajili hazitumwi kama mpya. Hakuna matokeo binafsi ya mwanafunzi yanayotumwa.

Taarifa huandaliwa wakati owner anahifadhi/publicisha cycle na kwenye minute worker `scripts/send_admin_emails.php`. Email hupitia sender iliyopo. Sender akiwa paused hakuna email zinazotumwa; worker hukamata cycles zilizochapishwa wakati huduma ilikuwa offline. Drafts, suspended na archived cycles hazitangazwi. Publication hukaguliwa tena kabla ya delivery. Kila subscriber/cycle hutaarifiwa mara moja; marker inabaki baada ya outbox cleanup. Editing source au republishing cycle ileile haianzishi email nyingine. Failed/interrupted delivery inafuata non-retry behavior iliyopo.

Kila update ina link ya **Acha kupata taarifa**, inayohitaji kubonyeza kitufe kwenye ukurasa ili link scanners zisibadili usajili. Unsubscribe huondoa email kwenye rekodi ya subscription na huzuia queued deliveries; haiwezi kuondoa email iliyokwisha tumwa au contact ya contribution iliyohifadhiwa kwa review. Hakuna backfill ya contributors wa zamani iliyotekelezwa; mabadiliko yanatumika kwa contribution mpya. Confirmation request inaruhusiwa mara moja kwa email katika saa 24, pamoja na submission rate limit iliyopo.

## URL na deployment

`storage/public-alerts.php` ina base URL ya local `http://localhost/elimutaifa`. Links hizo ni kwa testing kwenye kompyuta hii; watumiaji wa mbali wanahitaji domain halisi. Tumia HTTPS URL kwenye hosting. `ELIMUTAIFA_PUBLIC_BASE_URL` inaweza ku-override config. Builder wa InfinityFree huweka domain uliyopitisha kwenye package pekee. Muundo wa config uko `storage/public-alerts.example.php`. Host header ya request haitumiki kutengeneza links za email.

Subscription records zinahifadhiwa kwenye protected `app_settings`; tokens hazionyeshwi kwenye reports. Sender wa system lazima awe configured na enabled. Request-delivery mode hupitia publication hooks kwa hosting bila cron; minute worker inapendekezwa ili kupata catch-up na delivery ya pending emails bila kutegemea request nyingine. Bulk capacity na provider quotas zinategemea hosting na sender; hii haitoi dhamana ya inbox delivery.

Majaribio: `php tests/public_alerts.php`, `php tests/contribution_email.php`, `php tests/email_template.php`, na cycle regression tests. Tumia data ya mfano; usitumie publication halisi kama test ya email.
