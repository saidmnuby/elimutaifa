from pathlib import Path
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor, white
from reportlab.lib.styles import ParagraphStyle
from reportlab.platypus import Paragraph, Table, TableStyle
from reportlab.lib.enums import TA_LEFT

ROOT=Path(r'C:\xampp\htdocs\elimutaifa')
OUT=ROOT/'output/pdf/ElimuTaifa_Tathmini_2026-10-10.pdf'
OUT.parent.mkdir(parents=True,exist_ok=True)
W,H=595.28,841.89
navy=HexColor('#0B2141'); green=HexColor('#09834A'); grey=HexColor('#526172'); light=HexColor('#EEF5F2')
c=canvas.Canvas(str(OUT),pagesize=(W,H))
c.setTitle('ELIMUTAIFA | Tathmini ya bidhaa na utayari wa launch')
c.setAuthor('ELIMUTAIFA - Utafiti na Mipango')
styles={
'body':ParagraphStyle('body',fontName='Helvetica',fontSize=10.5,leading=15,textColor=navy,spaceAfter=9),
'small':ParagraphStyle('small',fontName='Helvetica',fontSize=8.5,leading=12,textColor=grey),
'head':ParagraphStyle('head',fontName='Helvetica-Bold',fontSize=15,leading=20,textColor=green),
'cell':ParagraphStyle('cell',fontName='Helvetica',fontSize=9,leading=13,textColor=navy),
}
y=0
def para(text,kind='body',width=499):
 global y
 p=Paragraph(text,styles[kind]); _,h=p.wrap(width,700); p.drawOn(c,48,y-h); y-=h+10
def head(text):
 global y
 y-=9; para(text,'head')
def page(n,label,title):
 global y
 c.setFillColor(navy); c.rect(0,H-94,W,94,fill=1,stroke=0)
 c.drawImage(str(ROOT/'assets/img/brand/circle_logo.png'),48,H-76,50,50,mask='auto')
 c.setFillColor(white); c.setFont('Helvetica-Bold',18); c.drawString(111,H-47,'ElimuTaifa')
 c.setFont('Helvetica',9); c.drawString(111,H-65,'UTAFITI NA MIPANGO  /  10 OKTOBA 2026')
 c.setFillColor(green); c.rect(0,H-98,W,4,fill=1,stroke=0)
 c.setStrokeColor(HexColor('#D8E2DE')); c.line(48,49,W-48,49)
 c.setFillColor(grey); c.setFont('Helvetica',8); c.drawString(48,34,'Tathmini ya local | Si uthibitisho wa production'); c.drawRightString(W-48,34,f'{n} / 4')
 y=H-126; para(label.upper(),'small');
 p=Paragraph(title,ParagraphStyle('title',fontName='Helvetica-Bold',fontSize=25,leading=30,textColor=navy)); _,h=p.wrap(499,100);p.drawOn(c,48,y-h);y-=h+21
def table(rows,widths):
 global y
 data=[[Paragraph(str(x),styles['cell']) for x in row] for row in rows]
 t=Table(data,colWidths=widths,hAlign='LEFT')
 t.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),light),('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),9),('RIGHTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),9),('BOTTOMPADDING',(0,0),(-1,-1),9),('LINEBELOW',(0,0),(-1,-1),.5,HexColor('#D8E2DE'))]))
 _,h=t.wrap(499,700);t.drawOn(c,48,y-h); y-=h+15

page(1,'01 / Uamuzi mkuu','Tathmini ya bidhaa na<br/>utayari wa launch')
para('<b>ELIMUTAIFA ina msingi wa bidhaa yenye manufaa. Utayari wa production yenye msongamano mkubwa bado haujathibitishwa.</b> Pendekezo ni majaribio ya watumiaji wachache baada ya kuthibitisha hosting, backups na huduma kuu.')
table([['Eneo','Hali ya sasa'],['Thamani kwa watumiaji','Matumizi yanaeleweka; mahitaji na impact bado yapimwe.'],['Uwezo wa bidhaa','Huduma kuu na administration vipo; si kila integration imekamilika.'],['Usalama','Udhibiti muhimu upo kwenye code; production ihakikiwe.'],['SEO','Msingi upo; articles binafsi na domain configuration zinahitaji kazi.'],['Msongamano','Load capacity na resource limits hazijathibitishwa.'],['Launch','Majaribio yenye masharti kabla ya kampeni kubwa.']],[145,354])
head('Msingi na mipaka ya tathmini')
para('Tathmini imetokana na README, nyaraka za mradi, code iliyochaguliwa na checks chache za local tarehe 10 Oktoba 2026. Haijumuishi security audit kamili, majaribio ya watumiaji au uthibitisho wa production.')
para('ELIMUTAIFA ni jukwaa huru. Halihusiani rasmi na Serikali, NECTA, TAMISEMI au taasisi nyingine za chanzo. Taarifa za nje zithibitishwe kwa taasisi husika.','small')
c.showPage()

page(2,'02 / Bidhaa na watumiaji','Thamani na uwezo uliopo')
head('Tatizo linaloshughulikiwa')
para('Kuunganisha matokeo, selection na taarifa za elimu katika sehemu moja kunaweza kupunguza ugumu wa kutafuta taarifa. Manufaa yatathibitishwa pale mtumiaji anapopata taarifa sahihi, anaelewa hatua inayofuata na anafikia chanzo cha uthibitisho.')
head('Huduma na mipaka')
table([['Uwezo','Maelezo'],['Matokeo','Modules za ACSEE, CSEE, FTNA, PSLE na SFNA zipo. Mafanikio hutegemea chanzo na parser.'],['Selection','Form One na Form Five ni modules tofauti. Form Five ina school browsing; independent index search haijakamilika.'],['Content na jamii','Matangazo, contribution na administration ya content vipo.'],['Usimamizi','Examination cycles, roles, accounts na sponsors/ads vina workflows zake.'],['Admission','Imeahirishwa; isiwasilishwe kama huduma iliyotekelezwa.']],[135,364])
head('Vipimo vya majaribio ya watumiaji')
para('1. Mafanikio ya kumaliza kutafuta matokeo au selection bila msaada.<br/>2. Uelewa wa mwaka na awamu iliyochaguliwa.<br/>3. Uwezo wa kufikia chanzo na kuelewa hatua inayofuata.<br/>4. Sehemu wanazokwama, makosa yanayojirudia na kurudi kutumia huduma.')
para('<b>Impact bado ni dhana inayopimwa.</b> Hakuna takwimu zilizokaguliwa zinazothibitisha matumizi ya kitaifa, ongezeko la ufaulu au ukuaji wa brand. Idadi ya features pekee haitoshi kuthibitisha manufaa.','small')
c.showPage()

page(3,'03 / Hatari na ushahidi','Usalama, SEO na uendeshaji')
head('Usalama: msingi upo, uthibitishaji ubaki')
para('Code iliyokaguliwa ina password verification, session regeneration, CSRF tokens, owner checks na integration ya 2FA. Upstream requests zina host allowlist, TLS verification na timeouts. Storage ina sheria ya kukataa direct web access. Huu si uthibitisho kwamba kila endpoint au hosting imesanidiwa kwa usahihi.')
para('<b>Checks za production:</b> role boundaries; CSRF rejection; HTTPS na session cookies; kuzuia secrets/backups kufikiwa; na kutoweka matokeo binafsi katika shared cache.')
head('SEO: kikwazo kilichothibitishwa')
para('Matangazo binafsi yana 301 redirect kwenda /announcements/#announcement-... badala ya kurasa kamili za kila article. Kipaumbele ni URL za kudumu zenye content, title, canonical na source links. URL za GitHub zilizowekwa kama deployment placeholders zibadilishwe kwa pamoja na kuhakikiwa online.')
para('Google inahitaji crawler access, HTTP 200 na content inayoweza ku-indexiwa. Kutimiza masharti hakuhakikishi indexing au ranking. Content iongeze msaada wa hatua za kufuata, maana ya taarifa na deadlines zilizothibitishwa. [1, 2]')
head('Uendeshaji na utegemezi')
para('Muundo wa source ukibadilika, parsers zinaweza kuhitaji marekebisho. Cache na timeouts husaidia lakini haziondoi utegemezi wa chanzo. Hosting ipimwe kwa concurrent requests, latency, errors na resource limits; backup ipimwe kwa restore halisi.')
para('Nyaraka za Form Five zinaeleza kwamba masharti ya kutumia/kuchapisha tena taarifa za source bado yanahitaji review kabla ya public deployment. Hili ni jambo la kufuatilia, si hitimisho la ukiukaji.')
head('Checks zilizofanywa')
para('<b>PASS:</b> marejeo 481 ya assets, forms na navigation katika grouped modules.<br/><b>PASS:</b> syntax ya includes/admin_auth.php, includes/result_request.php na announcements/index.php.<br/><b>Mazingira:</b> PHP CLI 8.2.12; curl, DOM, mbstring, OpenSSL, PDO MySQL na PDO SQLite zinapatikana.','small')
c.showPage()

page(4,'04 / Mpango wa hatua','Vipaumbele vya kuelekea launch')
table([['Kipaumbele','Hatua','Kigezo cha kukubali'],['Kabla ya launch','Hosting, HTTPS, domain URLs, cron na crawler access.','Checks zipite kwenye hosting halisi.'],['Kabla ya launch','Results/selection, invalid input na source failure states.','Majaribio yanayowakilisha kila module yapite.'],['Kabla ya launch','Backup ya database na media; restore tofauti.','Data na media virejeshwe na vikaguliwe.'],['Kabla ya kampeni','Pima msongamano na upgrade path.','Latency, errors na limits virekodiwe; uwezo unaokubalika uamuliwe.'],['Awamu inayofuata','Articles binafsi na sitemap.','Kila article iwe URL yake inayofikika na canonical sahihi.'],['Majaribio ya bidhaa','Watumiaji wachache wafanye kazi halisi.','Rekodi mafanikio, vikwazo na marekebisho yanayohitajika.']],[106,191,202])
head('Mambo ambayo hayajathibitishwa')
para('Mwonekano wa mobile/desktop; live source retrieval; production security; load capacity; backup restore; na GSC indexing. Healthcheck inayoweza kuanzisha database haikuendeshwa. Hakuna mabadiliko ya application, database au deployment yaliyofanywa katika tathmini.')
head('Marejeo ya ushahidi')
para('Mradi: README.md; docs/production-optimization.md; docs/form-five.md; announcements/index.php:30; includes/admin_auth.php; includes/result_request.php; storage/.htaccess; tests/grouped_routes.php.','small')
para('[1] <link href="https://developers.google.com/search/docs/essentials/technical" color="#09834A">Google Search technical requirements</link><br/>[2] <link href="https://developers.google.com/search/docs/fundamentals/creating-helpful-content" color="#09834A">Creating helpful, reliable, people-first content</link><br/>Vyanzo vya Google vilikaguliwa tarehe 10 Oktoba 2026.','small')
c.save()
print(OUT)
