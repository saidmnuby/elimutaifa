from pathlib import Path
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor, white
from reportlab.lib.utils import ImageReader
from reportlab.platypus import Paragraph
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from pypdf import PdfReader

ROOT=Path('C:/xampp/htdocs/elimutaifa')
OUT=ROOT/'output/pdf/ELIMUTAIFA_Ripoti_Ukaguzi_2026-10-08.pdf'
OUT.parent.mkdir(parents=True,exist_ok=True)
pdfmetrics.registerFont(TTFont('Arial','C:/Windows/Fonts/arial.ttf'))
pdfmetrics.registerFont(TTFont('ArialBold','C:/Windows/Fonts/arialbd.ttf'))
NAVY=HexColor('#031B4E'); GREEN=HexColor('#058249'); INK=HexColor('#1F2937'); MUTED=HexColor('#617087'); BG=HexColor('#EAEFF7')
W,H=595.28,841.89
c=canvas.Canvas(str(OUT),pagesize=(W,H))
c.setTitle('ELIMUTAIFA | Ripoti ya ukaguzi wa mfumo - 8 Oktoba 2026')
c.setAuthor('ELIMUTAIFA AI AGENT')
def text(s,x,y,size=11,color=INK,bold=False):
 c.setFillColor(color);c.setFont('ArialBold' if bold else 'Arial',size);c.drawString(x,y,s)
def para(s,x,y,width=499,size=11,color=INK,bold=False):
 style=ParagraphStyle('p',fontName='ArialBold' if bold else 'Arial',fontSize=size,leading=size*1.48,textColor=color)
 p=Paragraph(s,style);_,height=p.wrap(width,700);p.drawOn(c,x,y-height);return y-height
def frame(n,label):
 c.setFillColor(NAVY);c.rect(0,H-108,W,108,fill=1,stroke=0)
 c.drawImage(ImageReader(str(ROOT/'assets/img/brand/email-logo.png')),44,H-83,58,58,mask='auto')
 text('ELIMUTAIFA',117,H-48,22,white,True);text('AI AGENT  /  RIPOTI YA UKAGUZI',118,H-71,9,HexColor('#B9C9E6'))
 c.setFillColor(GREEN);c.rect(0,H-112,W,4,fill=1,stroke=0)
 text(label,48,692,10,GREEN,True)
 c.setStrokeColor(HexColor('#D7E0EC'));c.line(48,48,W-48,48)
 text('8 Oktoba 2026  |  Mfumo wa local (XAMPP)',48,31,8,MUTED)
 text(f'{n} / 3',W-76,31,8,MUTED)
def title(s):text(s,48,657,25,NAVY,True)
def box(x,y,w,h,fill):c.setFillColor(fill);c.roundRect(x,y,w,h,9,fill=1,stroke=0)

frame(1,'01  /  HALI YA MFUMO');title('Mfumo unafikika kwenye local')
para('Ukaguzi wa kwanza umeonyesha kuwa sehemu zilizopimwa zinafanya kazi. Kuna mambo matatu ya kufuatilia kabla ya kuthibitisha matumizi yote ya mfumo.',48,632,size=12)
for x,num,label in [(48,'184','Faili za PHP zimepita'),(219,'7','Vipimo vimepita'),(390,'4','Kurasa zimejibu vizuri')]:
 box(x,477,157,92,BG);text(num,x+16,529,28,GREEN,True);text(label,x+16,499,9,INK)
text('Kilichothibitishwa',48,443,16,NAVY,True)
y=416
for h,b in [
 ('Code haina makosa ya syntax yaliyogunduliwa','Faili 184 zilizokaguliwa zimepita ukaguzi wa namna code ilivyoandikwa. Hili pekee halithibitishi kuwa kila feature inafanya kazi.'),
 ('Database imefikiwa','Muunganiko wa MySQL umefanikiwa na majedwali sita yaliyokaguliwa yanasomeka.'),
 ('Kurasa nne zimejibu HTTP 200','Home, ACSEE, Form One na ukurasa wa kuingia admin zimepatikana. HTTP 200 inaonyesha ukurasa umejibu; haithibitishi kila kitendo ndani yake.')]:
 text(h,48,y,12,GREEN,True);y=para(b,48,y-12,size=11)-23
box(48,91,499,74,NAVY)
para('<b>Muhimu:</b> Ripoti hii inahusu mfumo kwenye kompyuta ya local. Hali ya tovuti ya umma (production) haijathibitishwa.',64,148,467,11,white)
c.showPage()

frame(2,'02  /  MATOKEO YA UKAGUZI');title('Ukaguzi umeonyesha nini?')
para('PHP 8.2.12 inalingana na hitaji la project la PHP 8.2+. Extensions zinazohitajika zinapatikana, zikiwemo cURL, DOM, PDO na viunganishi vya MySQL na SQLite.',48,632,size=11)
y=549
rows=[('Navigation na routes','Viungo 481 vya mafaili, forms na navigation vimepita ukaguzi.'),('Ukurasa wa Home','Cards za Selection, viungo vya sehemu za ukurasa na labels zimepita.'),('Ulinzi wa development','Mipaka ya local, muda wa ruhusa na ulinzi wa host/proxy vimepita.'),('Monitoring ya content','Mabadiliko ya maudhui yanaondoa uhalali wa review ya zamani; source links zimepimwa.'),('Monitoring ya mitihani','Uchaguzi wa source, mipaka ya links na utunzaji wa taarifa wakati source inashindwa vimepita kwa data ya mfano.'),('Navigation ya Selection','Hali ya browsing na uchujaji wa input vimepita.'),('Vipimo vya jumla','Validation, source allow-list, database ya majaribio, content feed na sitemap vimepita.')]
for i,(h,b) in enumerate(rows):
 ph=Paragraph(b,ParagraphStyle('cell',fontName='Arial',fontSize=10,leading=14,textColor=INK));_,hh=ph.wrap(307,100)
 height=max(52,hh+20)
 box(48,y-height,499,height-3,BG if i%2==0 else HexColor('#F7F9FC'))
 para(h,60,y-12,155,10,NAVY,True);ph.drawOn(c,228,y-12-hh);y-=height
para('<b>Namna vipimo vilivyofanywa:</b> Vipimo saba vilitumia code na mazingira ya majaribio yanayohusika. Majibu ya mfano ya sources za mitihani hayathibitishi hali ya sasa ya NECTA/TETEA.',48,y-20,size=10,color=MUTED)
c.showPage()

frame(3,'03  /  UFUATILIAJI NA HATUA ZINAZOFUATA');title('Mambo ya kufuatilia')
y=625
items=[('01','Ruhusa za kuhifadhi mafaili','PHP ya command line imeripoti kuwa storage na uploads/content haziandikiki. Upload kupitia Apache bado haijajaribiwa; kwa sasa hili ni jambo la kuchunguza, si hitimisho kuwa uploads zimeshindwa.'),('02','Anuani ya zamani kwenye mwongozo','README na HTTP tests bado zinatumia /get-results-faster/, wakati project hii imekaguliwa kupitia /elimutaifa/. Zisawazishwe ili setup na vipimo visipotoshe.'),('03','Huduma zilifanya recovery wakati wa kuanza','Logs zinaonyesha shutdown isiyokamilika na recovery ya Apache/MariaDB. Database ilifikiwa baadaye; hakuna uthibitisho wa uharibifu wa data. Fuatilia kama hali hii inajirudia.')]
for num,h,b in items:
 text(num,48,y,15,GREEN,True);text(h,83,y,12,NAVY,True);y=para(b,83,y-13,464,10.5)-22
text('Hatua zinazopendekezwa',48,y,15,NAVY,True)
y=para('1. Jaribu kuandika faili ya mfano na upload kupitia Apache kwenye local.<br/>2. Sahihisha anuani kwenye mwongozo na HTTP tests.<br/>3. Kagua Results, Selection na Admin kupitia browser, kwenye simu na desktop.',48,y-15,size=10.5)-22
text('Bado haijathibitishwa',48,y,14,NAVY,True)
y=para('Login halisi, uploads, kutuma email, forms za POST, redirects kupitia HTTP, mwonekano wa kurasa, sources za sasa za NECTA/TETEA, uhalali wa sasa wa content/cycles, production na kurejesha backup.',48,y-13,size=10)-15
para('<b>Chanzo:</b> docs/ai-agent-health-2026-10-08.md. Ukaguzi: 8 Oktoba 2026, takribani 02:58-03:04 EAT. Muunganiko wa kwanza ulishindwa; ukaguzi uliofuata umefanikiwa. Chanzo cha kushindwa kwa awali hakijatengwa. Hakuna monitoring ya saa 24 iliyowashwa.',48,y,size=9,color=MUTED)
c.save()
doc=PdfReader(OUT)
assert len(doc.pages)==3
print(str(OUT)); print('Pages:',len(doc.pages))
