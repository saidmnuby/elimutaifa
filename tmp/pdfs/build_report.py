from pathlib import Path
import re, html
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib import colors
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4
import pypdfium2 as pdfium
from pypdf import PdfReader
root=Path('C:/xampp/htdocs/elimutaifa')
out=root/'output/pdf/ELIMUTAIFA_AI_AGENT_Report_2026-10-08.pdf'
styles=getSampleStyleSheet()
styles.add(ParagraphStyle(name='BodySW',fontName='Helvetica',fontSize=9.5,leading=14,spaceAfter=8,textColor=colors.HexColor('#243447')))
styles.add(ParagraphStyle(name='CellSW',parent=styles['BodySW'],fontSize=8.7,leading=12,spaceAfter=0))
styles['Heading1'].textColor=colors.HexColor('#0b5563');styles['Heading1'].fontSize=15
styles['Heading2'].textColor=colors.HexColor('#0b5563');styles['Heading2'].spaceBefore=12

def clean(s):
 s=s.replace('—','-').replace('–','-')
 return html.escape(s).replace('`','')
def p(s,style='BodySW'): return Paragraph(clean(s),styles[style])
source=(root/'docs/ai-agent-health-2026-10-08.md').read_text(encoding='utf-8')
lines=source.splitlines(); story=[p('ELIMUTAIFA AI AGENT','Title'),p('RIPOTI YA UKAGUZI WA MFUMO WA LOCAL','Heading1'),p('8 Oktoba 2026 | XAMPP | Ukaguzi wa kwanza'),Spacer(1,8)]
i=2
while i<len(lines):
 line=lines[i].strip()
 if not line: i+=1;continue
 if line.startswith('|'):
  rows=[]
  while i<len(lines) and lines[i].strip().startswith('|'):
   cells=[x.strip() for x in lines[i].strip().strip('|').split('|')]
   if not all(re.fullmatch(r'[- :]+',c) for c in cells): rows.append([p(c,'CellSW') for c in cells])
   i+=1
  table=Table(rows,colWidths=[112,387],repeatRows=1,hAlign='LEFT')
  table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),colors.HexColor('#dceef0')),('VALIGN',(0,0),(-1,-1),'TOP'),('ROWBACKGROUNDS',(0,1),(-1,-1),[colors.white,colors.HexColor('#f4f7f9')]),('LEFTPADDING',(0,0),(-1,-1),8),('RIGHTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),7),('LINEBELOW',(0,0),(-1,0),.6,colors.HexColor('#0b5563'))]))
  story.extend([table,Spacer(1,10)]);continue
 if line.startswith('## '): story.append(p(line[3:],'Heading2'))
 elif line.startswith('- '): story.append(Paragraph('&#8226; '+clean(line[2:]),styles['BodySW']))
 else: story.append(p(line))
 i+=1

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#d6dfe5'));canvas.line(48,40,547,40)
 canvas.setFont('Helvetica',8);canvas.setFillColor(colors.HexColor('#637485'))
 canvas.drawString(48,27,'ELIMUTAIFA | Local system review | 08.10.2026')
 canvas.drawRightString(547,27,f'Ukurasa {doc.page}')
doc=SimpleDocTemplate(str(out),pagesize=A4,rightMargin=48,leftMargin=48,topMargin=42,bottomMargin=55,title='ELIMUTAIFA AI AGENT - Ripoti ya ukaguzi',author='ELIMUTAIFA')
doc.build(story,onFirstPage=footer,onLaterPages=footer)
pdf=pdfium.PdfDocument(str(out))
for n,page in enumerate(pdf):
 page.render(scale=1.3).to_pil().save(str(root/f'tmp/pdfs/report-page-{n+1}.png'))
text=''.join(page.extract_text() for page in PdfReader(out).pages)
assert all(x in text for x in ['184','481','200','Mipaka ya ukaguzi','Hatua inayofuata'])
print(f'Created and text verified: {len(pdf)} pages')

