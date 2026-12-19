import json, re, sys, os
B='/tmp/claude-0/s/259923150895/scratchpad/'
AIRPORT={'parkeren-rotterdam-airport':('RTM','Rotterdam The Hague Airport','rtm'),
 'parkeren-schiphol':('AMS','Amsterdam Schiphol','ams'),
 'parkeren-eindhoven-airport':('EIN','Eindhoven Airport','ein'),
 'parkeren-brussel-airport-zaventem':('BRU','Brussels Airport Zaventem','bru'),
 'parkeren-dusseldorf-airport':('DUS','Düsseldorf Airport','dus')}
SERVICE={'shuttle-parkeren':('Shuttle','—','shuttle'),'shuttle-parking-rotterdam-airport':('Shuttle','RTM','shuttle'),
 'shuttle-parkeren-schiphol':('Shuttle','AMS','shuttle'),'shuttle-parkeren-zaventem':('Shuttle','BRU','shuttle'),
 'valet-parkeren':('Valet','—','valet'),'valet-parking-rotterdam-airport':('Valet','RTM','valet'),
 'valet-parkeren-schiphol':('Valet','AMS','valet'),'valet-parking-eindhoven-airport':('Valet','EIN','valet'),
 'valet-parking-zaventem':('Valet','BRU','valet'),'cruise-terminal-rotterdam-parkeren':('Cruise','RTM','cruise'),
 'auto-service':('Extra services','—','service'),'diensten':('Diensten','—','diensten')}
GROUP={**{k:'Locaties' for k in AIRPORT},**{k:'Diensten' for k in SERVICE},
 'over':'Info','contact':'Info','tarieven':'Info','reservering':'Info','groupon':'Info',
 'algemene-voorwaarden':'Juridisch','privacybeleid':'Juridisch','sitemap':'Juridisch'}

def clean(t): return re.sub(r'\s+',' ',t).strip()
def item(b): return {'s':clean(b.get('s','')),'x':clean(b['x'])}

def groups(blocks):
    pre=[];gs=[];cur=None
    for b in blocks:
        if b['t']=='h2':
            cur={'h2':clean(b['x']),'b':[]};gs.append(cur)
        elif cur is None: pre.append(b)
        else: cur['b'].append(b)
    return pre,gs

def faq_from(g, d):
    items=[];q=None
    for b in g['b']:
        if b['t']=='summary':
            q={'q':clean(b['x']),'a':''};items.append(q)
        elif q and b['t'] in('p','li'):
            x=item(b); txt=(x['s']+' '+x['x']).strip() if x['s'] else x['x']
            q['a']=(q['a']+(' ' if q['a'] else '')+txt)
    if not items and d['faq']:
        items=[{'q':clean(f['q']),'a':clean(f['a'])} for f in d['faq']]
    for i in items:
        if not i['a']: i['a']='Neem contact met ons op, dan rekenen we het direct voor je uit.'
    return items[:8]

def generic(g, idx):
    h=g['h2']; bl=g['b']; hl=h.lower()
    ps=[clean(b['x']) for b in bl if b['t'] in('p','h5')]
    lis=[item(b) for b in bl if b['t']=='li']
    h3=[i for i,b in enumerate(bl) if b['t']=='h3']
    cta=next((clean(b['x']) for b in bl if b['t']=='a'),None)
    if 'reizigers zeggen' in hl: return {'t':'reviews'}
    if hl.startswith('klaar om') or hl.startswith('binnenkort parkeren'):
        return {'t':'cta','h2':h,'p':ps[0] if ps else ''}
    if 'veelgestelde' in hl: return None  # handled by caller
    if 'andere parkeerservices' in hl: return {'t':'related'}
    # h3 groups
    if h3:
        intro=[clean(b['x']) for b in bl[:h3[0]] if b['t'] in('p',)]
        items=[];stats=[]
        for k,i in enumerate(h3):
            end=h3[k+1] if k+1<len(h3) else len(bl)
            body=' '.join(clean(b['x']) for b in bl[i+1:end] if b['t'] in('p','li'))
            t=clean(bl[i]['x'])
            if re.match(r'^[\d.,]+[+%]?$|^\d+ luchthavens',t): stats.append({'n':t,'l':body})
            else: items.append({'s':t,'x':body})
        sec={'t':'cards','h2':h,'intro':intro,'items':items,'cta':cta}
        if stats and not items:
            sec={'t':'prose','h2':h,'ps':intro,'stats':stats,'bullets':lis}
        elif stats: sec['stats']=stats
        if lis and not stats: sec['bullets']=lis
        if stats and items: 
            # prose part + stats; cards after
            sec={'t':'prose','h2':h,'ps':intro,'bullets':lis,'stats':stats}
        return sec
    if lis:
        intro=[];after=[]
        first=next(i for i,b in enumerate(bl) if b['t']=='li')
        intro=[clean(b['x']) for b in bl[:first] if b['t'] in('p','h5')]
        after=[clean(b['x']) for b in bl[first:] if b['t'] in('p','h5')]
        isstep=re.search(r'hoe werkt|zo werkt|stappen',hl)
        if isstep and len(lis)>=3: return {'t':'steps','h2':h,'intro':intro,'items':lis,'after':after}
        if sum(1 for l in lis if l['s'])>=2: return {'t':'checks','h2':h,'intro':intro,'items':lis,'after':after,'cta':cta}
        return {'t':'prose','h2':h,'ps':intro+after[:0],'bullets':lis,'after':after,'cta':cta}
    return {'t':'prose','h2':h,'ps':ps,'cta':cta}

def build(slug):
    d=json.load(open(B+f'content/{slug}.json'))
    bl=d['blocks']; pre,gs=groups(bl)
    h1=clean(next(b['x'] for b in bl if b['t']=='h1'))
    intro=next((clean(b['x']) for b in pre if b['t']=='p'),'')
    cta=next((clean(b['x']) for b in pre if b['t']=='a'),'Boek je parkeerplaats')
    secs=[]; faq=None
    for i,g in enumerate(gs):
        if 'veelgestelde' in g['h2'].lower():
            faq={'t':'faq','h2':g['h2'],'items':faq_from(g,d)}; secs.append(faq); continue
        s=generic(g,i)
        if s: secs.append(s)
    return d,h1,intro,cta,secs

meta=json.load(open(B+'tools/meta.json')) if os.path.exists(B+'tools/meta.json') else {}
out={}
for slug in GROUP:
    d,h1,intro,cta,secs=build(slug)
    desc=meta.get(slug,'')
    if not intro: intro=desc
    sp={'slug':slug,'group':GROUP[slug],'h1':h1,'intro':intro,'cta':cta,'secs':secs}
    if slug in AIRPORT:
        code,name,img=AIRPORT[slug]; sp['hero']='photo'; sp['code']=code; sp['img']=img; sp['crumb']='Locaties · '+name
    elif slug in SERVICE:
        kind,code,img=SERVICE[slug]; sp['hero']='split'; sp['code']=code; sp['img']=img; sp['crumb']='Diensten · '+kind
    else:
        sp['hero']='plain'; sp['crumb']=GROUP[slug]
    out[slug]=sp
json.dump(out,open(B+'specs/raw.json','w'),ensure_ascii=False,indent=1)
for k,v in out.items(): print(k, [s['t'] for s in v['secs']])
