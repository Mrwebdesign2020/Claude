import sys,re,html,os,glob,json
from html.parser import HTMLParser
BLOCK=('h1','h2','h3','h4','h5','h6','p','li','summary','td','th')
class P(HTMLParser):
    def __init__(s):
        super().__init__(); s.depth=0; s.inmain=False; s.mdepth=None; s.out=[]; s.cur=None; s.buf=''; s.skip=0; s.strong=None; s.sbuf=''
    def handle_starttag(s,t,a):
        a=dict(a); cls=a.get('class') or ''
        if t in('script','style','svg','noscript'): s.skip+=1
        if t=='div' and not s.inmain and a.get('data-elementor-type') in ('wp-page','single-page','single-post','single','page'):
            s.inmain=True; s.mdepth=s.depth
        if t=='div': s.depth+=1
        if not s.inmain or s.skip: return
        if s.cur is None:
            if t in BLOCK: s.cur=t; s.buf=''; s.sbuf=''; s.strong=None
            elif t=='a' and 'elementor-button' in cls: s.cur='a'; s.buf=''; s.sbuf=''
            elif t=='span' and 'elementor-icon-list-text' in cls: s.cur='span'; s.buf=''; s.sbuf=''
        elif t in('strong','b') and s.strong is None and not s.buf.strip(): s.strong='open'
        if t=='br' and s.cur: s.buf+=' '
    def handle_endtag(s,t):
        if t in('script','style','svg','noscript'): s.skip-=1
        if t=='div':
            s.depth-=1
            if s.inmain and s.depth==s.mdepth: s.inmain=False
        if t in('strong','b') and s.strong=='open': s.strong=s.buf
        if s.cur==t:
            txt=re.sub(r'\s+',' ',s.buf).strip()
            if txt:
                st=None
                if isinstance(s.strong,str) and s.strong.strip() and len(s.strong.strip())<len(txt):
                    st=re.sub(r'\s+',' ',s.strong).strip().rstrip(':').strip()
                    rest=txt[len(re.sub(r'\s+',' ',s.strong).strip()):].strip().lstrip(':').strip()
                    s.out.append({'t':'li' if t=='span' else t,'x':rest,'s':st})
                else: s.out.append({'t':'li' if t=='span' else t,'x':txt})
            s.cur=None; s.strong=None
    def handle_data(s,d):
        if s.cur and not s.skip: s.buf+=d
src=sys.argv[1]; dst=sys.argv[2]; os.makedirs(dst,exist_ok=True)
for f in sorted(glob.glob(os.path.join(src,'*.html'))):
    raw=open(f,encoding='utf-8',errors='ignore').read()
    p=P(); p.feed(raw)
    seen=[]; keys=set()
    for o in p.out:
        k=(o['t'],o['x'],o.get('s'))
        if k in keys and o['t'] not in ('li',): continue
        keys.add(k); seen.append(o)
    faq=[]
    for m in re.finditer(r'<script type="application/ld\+json"[^>]*>(.*?)</script>',raw,re.S):
        try: j=json.loads(m.group(1))
        except Exception: continue
        def walk(x):
            if isinstance(x,dict):
                if x.get('@type')=='Question': faq.append({'q':x.get('name'),'a':re.sub(r'\n+',' \n',x.get('acceptedAnswer',{}).get('text',''))})
                for v in x.values(): walk(v)
            elif isinstance(x,list):
                for v in x: walk(v)
        walk(j)
    title=re.search(r'<title>([^<]*)',raw)
    json.dump({'slug':os.path.basename(f)[:-5],'title':html.unescape(title.group(1)) if title else '','blocks':seen,'faq':faq},open(os.path.join(dst,os.path.basename(f)[:-5]+'.json'),'w'),ensure_ascii=False,indent=0)
    print(os.path.basename(f), len(seen), 'faq',len(faq))
