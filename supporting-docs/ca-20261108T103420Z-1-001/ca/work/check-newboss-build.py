from pathlib import Path
from PIL import Image, ImageOps
from pypdf import PdfReader
import re, sqlite3

root=Path('work/newboss-build-render')
pages=sorted(root.glob('page-*.png'))
assert len(pages)==8, pages
pdf=PdfReader('outputs/NewBoss-build-guide.pdf')
assert len(pdf.pages)==8
for i,p in enumerate(pdf.pages,1):
    t=p.extract_text()
    assert f'{i:02d}  /  08' in t, t[-200:]
    assert '\u25a0' not in t
    assert len(t)>650
    if i==8:
        assert len(p['/Annots'])>=6
canvas=Image.new('RGB',(1200,1692),'#d4dce4')
for i,p in enumerate(pages):
    im=Image.open(p).convert('RGB')
    im.thumbnail((291,825))
    canvas.paste(im,(i%4*300+4,i//4*845+6))
canvas=canvas.crop((0,0,1200,1270))
canvas.save(root/'contact.png')

schema=Path('outputs/NewBoss-schema.sql').read_text()
seed=Path('outputs/NewBoss-sample-data.sql').read_text()
assert schema.count('CREATE TABLE ')==35
translated=re.sub(r'^SET NAMES.*?;\s*','',schema,flags=re.M)
translated=re.sub(r'\bENUM\([^)]*\)','TEXT',translated)
translated=re.sub(r'\bBIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY\b','INTEGER PRIMARY KEY AUTOINCREMENT',translated)
translated=re.sub(r'\b(BIGINT|SMALLINT|INT) UNSIGNED\b','INTEGER',translated)
translated=re.sub(r',\n    INDEX \([^\n]*\)','',translated)
translated=re.sub(r'\) ENGINE=InnoDB[^;]*;',');',translated)
db=sqlite3.connect(':memory:')
db.execute('PRAGMA foreign_keys = ON')
db.create_function('DAYOFMONTH',1,lambda d:int(d[-2:]))
db.executescript(translated)
db.executescript(seed.replace('START TRANSACTION;','BEGIN;'))
counts=tuple(db.execute(f'SELECT count(*) FROM {t}').fetchone()[0] for t in ['companies','employees','payroll_runs','statutory_rule_versions'])
assert counts==(2,3,1,0), counts
assert not db.execute('PRAGMA foreign_key_check').fetchall()
try:
    db.execute("""INSERT INTO employment_periods(company_id,employee_id,establishment_id,starts_on)
                  VALUES(1,201,11,'2025-01-01')""")
except sqlite3.IntegrityError:
    pass
else:
    raise AssertionError('cross-company assignment was accepted')
print('PDF verified: eight rendered pages, page numbers, reference links and selectable text.')
print('Schema checked using a SQLite compatibility translation: 35 tables, seed totals and company isolation.')

