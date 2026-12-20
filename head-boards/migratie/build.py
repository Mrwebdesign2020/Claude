import json,re,sys
from bs4 import BeautifulSoup, Comment
d=json.load(open(sys.argv[1]))['data']['collectionByIdentifier']['products']['nodes']
DROP_SENT=[r'Wilt u de stof thuis ervaren\?.*$', r'Benieuwd naar de prijsopgave.*?prijsindicatie\.\s*', r'Vraag een offerte aan.*?\.\s*']
def clean(html):
    s=BeautifulSoup(html or '','html.parser')
    for t in s.find_all(['meta','script','style']): t.decompose()
    for c in s.find_all(string=lambda x:isinstance(x,Comment)): c.extract()
    # drop shipping / lead time blocks
    for t in list(s.find_all(['p','div','li','span','strong','br'])):
        if t.decomposed if hasattr(t,'decomposed') else False: continue
        txt=t.get_text(' ',strip=True)
        if re.search(r'Verzendinformatie|Levertijd',txt) and len(txt)<80:
            par=t.find_parent('p') or t
            par.decompose()
    # bare text nodes with Levertijd
    for x in list(s.find_all(string=re.compile('Levertijd'))):
        x.replace_with('')
    for x in list(s.find_all(string=True)):
        new=str(x)
        for pat in DROP_SENT: new=re.sub(pat,'',new,flags=re.S)
        if new!=str(x): x.replace_with(new)
    # paragraph-level cleanup of sample / price CTAs
    for t in list(s.find_all('p')):
        txt=t.get_text(' ',strip=True)
        if re.match(r'(Bestel een stofstaaltje|Benieuwd naar de prijsopgave)',txt):
            if 'bestaat' in txt:
                m=re.search(r'(Het [^.]*?bestaat[^.]*?\.)',txt); t.clear(); t.append(m.group(1))
            else:
                t.decompose()
            continue
        if 'bestaat' in txt and (t.find('a') or re.search(r'staal|offerte|hier ',txt,re.I)):
            m=re.search(r'(Het [^.]*?bestaat[^.]*?\.)',txt); t.clear(); t.append(m.group(1))
    # header paragraphs (only a bold label ending in ':') followed by another header or nothing
    def is_head(t):
        return t is not None and t.name=='p' and re.fullmatch(r'[^:]{1,40}:',t.get_text(' ',strip=True) or '') is not None
    for t in list(s.find_all('p')):
        if is_head(t):
            nxt=t.find_next_sibling(['p','table','ul'])
            if nxt is None or is_head(nxt): t.decompose()
    for x in list(s.find_all(string=re.compile(r'^\s*•\s*$'))): x.replace_with('')
    for t in s.find_all(True):
        for k in list(t.attrs):
            if k.startswith('data-') or k in ('style','height','width','class'): del t.attrs[k]
    # unwrap wrapper divs
    for t in s.find_all('div'): t.unwrap()
    # remove empty paragraphs / trailing br
    changed=True
    while changed:
        changed=False
        for t in s.find_all(['p','strong','span','em']):
            if not t.get_text(strip=True).replace('\xa0','') and not t.find(['img','table','a']):
                t.replace_with(' ' if t.name in ('strong','span','em') and t.get_text()!='' else ''); changed=True
    out=str(s)
    out=re.sub(r'(<br/?>\s*){2,}','<br/>',out)
    out=re.sub(r'^\s*(<br/?>\s*)+','',out); out=re.sub(r'(<br/?>\s*)+$','',out)
    # leftover junk like "stof of ." after removing links
    out=re.sub(r'\s+',' ',out).strip().replace('H et ','Het ').replace('Desgined','Designed')
    return out
def cats(title):
    t=title.lower()
    if 'van der valk' in t: return ['Hotelsuites']
    if re.search(r'eetkamer|entreebank|\bbar\b',t): return ['Eetkamerbanken']
    if re.search(r'\bhal\b',t): return ['Hoofdborden']
    return ['Slaapkamers','Hoofdborden']
arts=[]
for n in d:
    if n['status']!='ACTIVE': continue
    imgs=[m for m in n['media']['nodes'] if m and m.get('image')]
    body=clean(n['descriptionHtml'])
    a={'blogId':'gid://shopify/Blog/132706271575','title':n['title'],'handle':n['handle'],
       'author':{'name':'Head-Boards'},'body':body,'tags':cats(n['title']),'isPublished':True,
       'publishDate':n['publishedAt']}
    if imgs: a['image']={'url':imgs[0]['image']['url'],'altText':n['title']}
    rest=[m['id'] for m in imgs[1:13]]
    if rest:
        a['metafields']=[{'namespace':'custom','key':'highlights_heading','type':'single_line_text_field','value':'Impressie van dit project'},
                         {'namespace':'custom','key':'highlights_images','type':'list.file_reference','value':json.dumps(rest)}]
    arts.append(a)
json.dump(arts,open(sys.argv[2],'w'),ensure_ascii=False,indent=1)
print(len(arts))
