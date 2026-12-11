"""Turns a saved HTML file into readable text lines (scripts/styles dropped)."""
import html, re, sys
from html.parser import HTMLParser

class P(HTMLParser):
    def __init__(self):
        super().__init__(); self.out=[]; self.skip=0
    def handle_starttag(self, tag, attrs):
        if tag in ('script','style','noscript','svg'): self.skip+=1
        if tag in ('p','div','li','tr','br','h1','h2','h3','h4','h5','h6','section','article','td','th','dd','dt'): self.out.append('\n')
        if tag=='a':
            href=dict(attrs).get('href')
            if href and (href.endswith('.pdf') or 'download' in href.lower()): self.out.append(f' [LINK {href}] ')
    def handle_endtag(self, tag):
        if tag in ('script','style','noscript','svg') and self.skip: self.skip-=1
    def handle_data(self, data):
        if not self.skip: self.out.append(data)

raw=open(sys.argv[1],'rb').read().decode('utf-8','replace')
p=P(); p.feed(raw)
text=''.join(p.out)
lines=[re.sub(r'\s+',' ',l).strip() for l in text.split('\n')]
print('\n'.join(l for l in lines if l))
