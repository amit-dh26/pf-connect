from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.opc.constants import RELATIONSHIP_TYPE as RT
import re

d = Document()
d.core_properties.title = 'Rebuilding NewBoss with Laravel and MySQL'
d.core_properties.author = ' '
s = d.sections[0]
s.page_width, s.page_height = Inches(8.5), Inches(11)
s.left_margin = s.right_margin = Inches(.85)
s.top_margin, s.bottom_margin = Inches(.75), Inches(.72)
for name, size in [('Normal',11), ('Title',30), ('Subtitle',14), ('Heading 1',23),
                   ('Heading 2',14), ('List Bullet',11), ('List Number',11)]:
    st = d.styles[name]
    st.font.name = 'Calibri'
    st.font.size = Pt(size)
    st.font.color.rgb = RGBColor(0,0,0)
    st.paragraph_format.space_after = Pt(8 if name == 'Normal' else 6)
    st.paragraph_format.line_spacing = 1.12
for name in ['List Bullet','List Number']:
    d.styles[name].paragraph_format.space_after = Pt(6)
d.styles['Title'].paragraph_format.space_after = Pt(12)
d.styles['Subtitle'].paragraph_format.space_after = Pt(20)
d.styles['Heading 1'].paragraph_format.space_before = Pt(0)
d.styles['Heading 1'].paragraph_format.space_after = Pt(14)
d.styles['Heading 2'].paragraph_format.space_before = Pt(12)

def rich(p, value):
    for i, piece in enumerate(re.split(r'\*\*(.*?)\*\*', value)):
        if piece:
            p.add_run(piece).bold = bool(i % 2)

def table(rows):
    widths = {2:[2.2,4.6],3:[1.32,3.25,2.23]}[len(rows[0])]
    t = d.add_table(rows=0, cols=len(widths))
    t.alignment = WD_TABLE_ALIGNMENT.CENTER
    t.autofit = False
    pr = t._tbl.tblPr
    borders = OxmlElement('w:tblBorders')
    for edge in ['top','left','bottom','right','insideH','insideV']:
        el = OxmlElement('w:'+edge)
        for k,v in [('val','single'),('sz','6'),('color','D9D9D9')]:
            el.set(qn('w:'+k),v)
        borders.append(el)
    pr.append(borders)
    margins = OxmlElement('w:tblCellMar')
    for edge in ['top','bottom','left','right']:
        el = OxmlElement('w:'+edge)
        el.set(qn('w:w'), '85' if edge in ['top','bottom'] else '110')
        el.set(qn('w:type'),'dxa')
        margins.append(el)
    pr.append(margins)
    for col,w in zip(t.columns,widths):
        col.width= Inches(w)
    for i, values in enumerate(rows):
        row = t.add_row()
        prop = row._tr.get_or_add_trPr()
        prop.append(OxmlElement('w:cantSplit'))
        if not i:
            prop.append(OxmlElement('w:tblHeader'))
        for cell,value,w in zip(row.cells,values,widths):
            cell.width = Inches(w)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            p = cell.paragraphs[0]
            p.paragraph_format.space_after = Pt(0)
            p.paragraph_format.line_spacing = 1.06
            run = p.add_run(value)
            run.font.size = Pt(10.5)
            if not i:
                run.bold = True
                shd=OxmlElement('w:shd')
                shd.set(qn('w:fill'),'E1EBF4')
                cell._tc.get_or_add_tcPr().append(shd)
    p=d.add_paragraph()
    p.paragraph_format.space_after=Pt(0)
    p.paragraph_format.line_spacing=Pt(5)
    p.add_run(' ').font.size=Pt(4)

def link(p, label, url):
    el=OxmlElement('w:hyperlink')
    el.set(qn('r:id'), p.part.relate_to(url, RT.HYPERLINK, is_external=True))
    r=OxmlElement('w:r')
    pr=OxmlElement('w:rPr')
    color=OxmlElement('w:color')
    color.set(qn('w:val'),'194D77')
    pr.append(color)
    r.append(pr)
    tx=OxmlElement('w:t')
    tx.text=label
    r.append(tx)
    el.append(r)
    p._p.append(el)

lines = Path('work/newboss-guide.txt').read_text(encoding='utf-8-sig').splitlines()
i=0
while i<len(lines):
    line=lines[i]
    i+=1
    if not line:
        continue
    if line=='---':
        d.add_page_break()
    elif line.startswith('# '):
        d.add_paragraph(line[2:], 'Title' if i==1 else 'Heading 1')
    elif line.startswith('## '):
        d.add_paragraph(line[3:], 'Heading 2')
    elif line.startswith('> '):
        d.add_paragraph(line[2:], 'Subtitle')
    elif line.startswith('~'):
        p=d.add_paragraph()
        p.paragraph_format.space_after=Pt(0)
        p.paragraph_format.line_spacing=Pt(12)
        p.paragraph_format.left_indent=Inches(.15)
        run=p.add_run(line[1:])
        run.font.name='Consolas'
        run.font.size=Pt(9.5)
    elif line.startswith('['):
        label,*urls=line.split(' | ')
        p=d.add_paragraph()
        p.paragraph_format.space_after=Pt(4)
        link(p,label,urls[0])
        if len(urls)>1:
            p.add_run('  /  ')
            link(p,{'[1]':'Installation','[2]':'Deployment','[3]':'Fixed precision','[4]':'ESIC','[5]':'Runtime distribution'}[label[:3]],urls[1])
    elif ' | ' in line:
        rows=[line.split(' | ')]
        while i<len(lines) and ' | ' in lines[i]:
            rows.append(lines[i].split(' | '))
            i+=1
        table(rows)
    elif line.startswith('- '):
        rich(d.add_paragraph(style='List Bullet'), line[2:])
    elif re.match(r'^\d+\. ',line):
        p=d.add_paragraph()
        p.paragraph_format.left_indent=Inches(.23)
        p.paragraph_format.first_line_indent=Inches(-.23)
        p.paragraph_format.tab_stops.add_tab_stop(Inches(.23))
        rich(p,line.replace('. ','.\t',1))
    else:
        rich(d.add_paragraph(),line)

p=s.footer.paragraphs[0]
p.alignment=WD_ALIGN_PARAGRAPH.RIGHT
p.paragraph_format.space_after=Pt(0)
r=p.add_run()
r.font.size=Pt(9)
f=OxmlElement('w:fldSimple')
f.set(qn('w:instr'),'PAGE')
r._r.addnext(f)
out=Path('outputs/NewBoss-rebuild-reference.docx')
d.save(out)
print(out.resolve())

