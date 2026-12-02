from pathlib import Path
from xml.sax.saxutils import escape
from reportlab.lib import colors
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas
from reportlab.platypus import Paragraph, Table, TableStyle, Preformatted
import json
data = json.loads(Path('work/newboss-pdf-content.json').read_text(encoding='utf-8-sig'))
for name, file in [('Body','calibri.ttf'),('Strong','calibrib.ttf'),('Mono','consola.ttf')]:
    pdfmetrics.registerFont(TTFont(name, 'C:/Windows/Fonts/'+file))
pdfmetrics.registerFontFamily('Body', normal='Body', bold='Strong')
def color(code): return colors.HexColor(code)
navy,ink,muted,teal,edge,light = map(color,['#102940','#202B36','#4D6071','#176878','#D7E2EA','#F3F7F9'])
W,H=A4
M=48
WIDTH=W-2*M
c=canvas.Canvas('outputs/NewBoss-build-guide.pdf', pagesize=A4)
c.setTitle('NewBoss development handoff')
c.setSubject('MySQL schema, Laravel development prompts and Windows client rollout')
defs={
 'p':('Body',11.1,15.1,ink), 'h':('Strong',14.1,17.2,navy),
 'prompt':('Body',11.2,15.2,ink), 'check':('Body',10.5,14.2,muted),
 'title':('Strong',33,35,navy), 'tag':('Strong',10.2,13,teal),
 'cell':('Body',10.1,12.8,ink), 'cellhead':('Strong',10.5,13,navy),
 'mono':('Mono',9.1,13,ink),
}
style={k:ParagraphStyle(k,fontName=f,fontSize=s,leading=l,textColor=co) for k,(f,s,l,co) in defs.items()}
for number, page in enumerate(data, 1):
    c.bookmarkPage(f'page{number}')
    c.addOutlineEntry(page['title'], f'page{number}', 0, False)
    c.setStrokeColor(edge)
    c.line(M,42,W-M,42)
    c.setFillColor(muted)
    c.setFont('Body',9)
    c.drawString(M,28,'NEWBOSS  /  DEVELOPMENT HANDOFF')
    c.drawRightString(W-M,28,f'{number:02d}  /  {len(data):02d}')
    y=H-51
    def item(obj,pad=0,fill=None,gap=9):
        global y
        w,h=obj.wrap(WIDTH-2*pad,y)
        if y-h-2*pad<56:
            raise RuntimeError(f'Page {number} overflow at y={y:.0f} height={h:.0f}')
        if fill:
            c.setFillColor(fill)
            c.roundRect(M,y-h-2*pad,WIDTH,h+2*pad,5,fill=1,stroke=0)
        obj.drawOn(c,M+pad,y-h-pad)
        y-=h+2*pad+gap
    item(Paragraph(escape(page['tag']),style['tag']),gap=6)
    item(Paragraph(escape(page['title']),style['title']),gap=20)
    for typ,val,*rest in page['blocks']:
        if typ=='table':
            rows=[[Paragraph(escape(cell),style['cellhead' if ix==0 else 'cell']) for cell in row] for ix,row in enumerate(val)]
            t=Table(rows,colWidths=[169,WIDTH-169])
            t.setStyle(TableStyle([
                ('BACKGROUND',(0,0),(-1,0),color('#E4EFF4')),
                ('ROWBACKGROUNDS',(0,1),(-1,-1),[colors.white,light]),
                ('BOX',(0,0),(-1,-1),.55,edge),('INNERGRID',(0,0),(-1,-1),.45,edge),
                ('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),9),
                ('RIGHTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),6),
                ('BOTTOMPADDING',(0,0),(-1,-1),6)]))
            item(t,gap=13)
        elif typ in ('wire','code'):
            if typ=='wire':
                item(Paragraph(escape(val),style['h']),gap=5)
                val='\n'.join(rest[0])
            assert all(pdfmetrics.stringWidth(line,'Mono',9.1) < WIDTH-20 for line in val.splitlines())
            item(Preformatted(val,style['mono']),pad=10,fill=light,gap=12)
        elif typ=='link':
            line=f'<a color="#176878" href="{escape(rest[0])}">{escape(val)}</a>'
            if len(rest)>1:
                second='Migrations' if val.startswith('[1]') else 'Runtime distribution'
                line+=f' &nbsp; / &nbsp; <a color="#176878" href="{escape(rest[1])}">{second}</a>'
            item(Paragraph(line,style['p']),gap=4)
        elif typ=='prompt':
            item(Paragraph(escape(val),style['prompt']),pad=12,fill=light,gap=8)
        elif typ=='check':
            item(Paragraph('<b>Done when</b> &nbsp;'+escape(val),style['check']),gap=14)
        else:
            item(Paragraph(escape(val),style[typ]),gap=7 if typ=='h' else 12)
    print(f'page {number}: content ends at {y:.0f}')
    c.showPage()
c.save()

