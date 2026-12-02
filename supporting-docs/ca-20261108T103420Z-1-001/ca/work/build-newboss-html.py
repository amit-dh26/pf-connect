from pathlib import Path
from html import escape
from itertools import groupby
from html.parser import HTMLParser
import re

source = Path('work/newboss-guide.txt').read_text(encoding='utf-8-sig')
source = source.replace('https://www.esic.gov.in/', 'https://esic.gov.in/attachments/publicationfile/3b9a4d32c47716a9e040817343e38d46.pdf')
pages = source.split('\n---\n')

def inline(s):
    return re.sub(r'\*\*(.*?)\*\*', r'<strong>\1</strong>', escape(s))

def kind(line):
    if not line: return 'empty'
    if line.startswith('~'): return 'code'
    if line.startswith('- '): return 'bullet'
    if re.match(r'^\d+\. ', line): return 'number'
    if line.startswith('['): return 'source'
    if ' | ' in line: return 'table'
    return 'text'

def render(page, index):
    parts = [f'<section id="step-{index}">']
    for type_, group in groupby(page.splitlines(), key=kind):
        lines = list(group)
        if type_ == 'empty':
            continue
        if type_ == 'table':
            rows = [line.split(' | ') for line in lines]
            header = ''.join(f'<th scope="col">{escape(cell)}</th>' for cell in rows[0])
            parts.append('<div class="table"><table><thead><tr>' + header + '</tr></thead><tbody>')
            for row in rows[1:]:
                parts.append('<tr>' + ''.join(f'<td>{escape(cell)}</td>' for cell in row) + '</tr>')
            parts.append('</tbody></table></div>')
        elif type_ == 'code':
            parts.append('<pre><code>' + escape('\n'.join(line[1:] for line in lines)) + '</code></pre>')
        elif type_ in ('bullet','number'):
            tag = 'ul' if type_ == 'bullet' else 'ol'
            parts.append(f'<{tag}>')
            for line in lines:
                value = line[2:] if type_ == 'bullet' else line.split('. ', 1)[1]
                parts.append(f'<li>{inline(value)}</li>')
            parts.append(f'</{tag}>')
        elif type_ == 'source':
            parts.append('<ul class="sources">')
            for line in lines:
                label, *urls = line.split(' | ')
                id_ = label[1]
                second = {'1':'Installation','2':'Deployment','3':'Fixed precision','4':'ESIC employer portal guide','5':'Runtime distribution'}.get(id_)
                links = [f'<a href="{escape(url, quote=True)}">{escape(name)}</a>' for url,name in zip(urls,[label,second])]
                parts.append('<li>' + ' / '.join(links) + '</li>')
            parts.append('</ul>')
        else:
            for line in lines:
                if line.startswith('# '):
                    tag = 'h1' if index == 1 else 'h2'
                    parts.append(f'<{tag}>{escape(line[2:])}</{tag}>')
                elif line.startswith('## '):
                    tag = 'h2' if index == 1 else 'h3'
                    parts.append(f'<{tag}>{escape(line[3:])}</{tag}>')
                elif line.startswith('> '):
                    parts.append(f'<p class="subtitle">{escape(line[2:])}</p>')
                else:
                    value = inline(line)
                    value = value.replace('companion NewBoss inventory', '<a href="NewBoss-inventory.md">companion NewBoss inventory</a>')
                    parts.append(f'<p>{value}</p>')
    return '\n'.join(parts + ['</section>'])

style = """
:root{color-scheme:light;font-family:system-ui,'Segoe UI',sans-serif;color:#18232f;background:#f3f5f7;line-height:1.57}
*{box-sizing:border-box}
main{max-width:900px;margin:32px auto;background:#fff;padding:42px 58px 55px;border:1px solid #dce2e7}
h1,h2,h3{color:#101923;line-height:1.18;letter-spacing:-.015em}
h1{font-size:2.25rem;margin:0 0 8px}h2{font-size:1.63rem;margin:0 0 18px}h3{font-size:1.14rem;margin:23px 0 10px}
p{margin:0 0 13px}.subtitle{color:#41586b;font-size:1.16rem;margin-bottom:23px}
section + section{margin-top:35px;border-top:1px solid #dce2e7;padding-top:30px}
nav{margin:0 0 27px;font-size:.92rem}nav a{display:inline-block;margin:3px 13px 3px 0}
a{color:#18527c;text-underline-offset:3px}
ul,ol{padding-left:1.45em;margin:0 0 17px}li{margin:0 0 7px}
.table{overflow-x:auto;margin:17px 0}
table{border-collapse:collapse;width:100%;font-size:.94rem}th,td{text-align:left;border:1px solid #d9dfe4;padding:8px 11px}th{background:#e5eef5;color:#162938}tbody tr:nth-child(even){background:#f8fafc}
pre{padding:12px 15px;background:#f1f4f7;border:1px solid #dce2e7;white-space:pre-wrap;overflow-wrap:anywhere;font-size:.9rem}
.sources{font-size:.94rem}
@media(max-width:680px){main{margin:0;padding:26px 18px;border:0}h1{font-size:1.8rem}}
@media print{html{background:#fff;font-size:10.5pt}main{border:0;margin:0;padding:0;max-width:none}nav{display:none}section + section{break-before:page;border:0;padding:0;margin:0}h1,h2,h3{break-after:avoid}tr,pre{break-inside:avoid}a{color:#16405b}}
@page{size:letter;margin:.72in}
"""
labels = ['Scope', 'Setup', 'Database', 'Migration', 'Modules', 'Cutover', 'Windows']
nav = '<nav aria-label="Contents">' + ''.join(f'<a href="#step-{i}">{i}. {label}</a>' for i,label in enumerate(labels,1)) + '</nav>'
content = '\n'.join(render(page, i) for i,page in enumerate(pages,1))
html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rebuilding NewBoss with Laravel and MySQL</title><style>' + style + '</style></head><body><main>' + nav + content + '</main></body></html>'
class Check(HTMLParser):
    def __init__(self):
        super().__init__()
        self.sections = []
        self.links = []
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'section':
            self.sections.append(attrs['id'])
        elif tag == 'a':
            self.links.append(attrs['href'])
check = Check()
check.feed(html)
assert len(check.sections) == 7
assert all(target[1:] in check.sections for target in check.links if target.startswith('#'))
assert sum(url.startswith('https://') for url in check.links) == 12
path=Path('outputs/NewBoss-rebuild-reference.html')
path.write_text(html, encoding='utf-8')
print(f'{path.resolve()} | {len(check.sections)} sections | {len(check.links)} links | {path.stat().st_size} bytes')

