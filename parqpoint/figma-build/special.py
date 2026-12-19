import json,re
B='/tmp/claude-0/s/259923150895/scratchpad/'
S=json.load(open(B+'specs/raw.json'))
C=lambda s: json.load(open(B+f'content/{s}.json'))
cl=lambda t: re.sub(r'\s+',' ',t).strip()
CTA={'t':'cta','h2':'Klaar om te parkeren?','p':'Vul je reisgegevens in en zie direct wat het kost. Boeken doe je in twee minuten.'}

# diensten: services as alternating feature rows
d=C('diensten')['blocks']; rows=[]; cur=None
for b in d:
    if b['t']=='h2':
        if cur: rows.append(cur)
        cur={'s':cl(b['x']),'ps':[],'li':[],'cta':None}
    elif cur:
        if b['t'] in('p','h5'): cur['ps'].append(cl(b['x']))
        elif b['t']=='li': cur['li'].append(cl(b['x']))
        elif b['t']=='a' and not cur['cta']: cur['cta']=cl(b['x'])
if cur: rows.append(cur)
svc=[r for r in rows[:5]]
imgs=['valet','shuttle','cruise','service','garage']
icons=['key','bus','ship','droplet','bolt']
sp=S['diensten']
cmp=[]; d2=C('diensten')['blocks']; on=False; col=None
for b in d2:
    if b['t']=='h2': on=('Vergelijk' in b['x']); continue
    if on and b['t']=='h3': col={'s':cl(b['x']),'best':'','items':[]}; cmp.append(col)
    elif on and col and b['t']=='li':
        x=cl(b['x'])
        if x.startswith('Beste voor'): col['best']=x.split(':',1)[1].strip()
        else: col['items'].append(x[0].upper()+x[1:])
faq=[s for s in sp['secs'] if s['t']=='faq'][0]
sp['secs']=[{'t':'rows','h2':'Vijf manieren om zorgeloos te reizen','items':[dict(r,img=imgs[i],icon=icons[i]) for i,r in enumerate(svc)]},
  {'t':'compare','h2':'Vergelijk onze services','cols':cmp},{'t':'reviews'},faq,CTA]

# over
o=C('over')['blocks']
def after(h,n=3):
    i=next(k for k,b in enumerate(o) if cl(b['x']).startswith(h)); return o[i+1:i+1+n]
sp=S['over']
story=[cl(b['x']) for b in after('Hoe Parq Point begon',4) if b['t']=='p']
team=[]
i=next(k for k,b in enumerate(o) if b['x'].startswith('De mensen achter'))
for b in o[i+1:]:
    if b['t']=='h2': break
    if b['t']=='h3': team.append({'n':cl(b['x']),'r':'','q':''})
    elif b['t']=='p' and team:
        x=cl(b['x'])
        if x.startswith('“') or x.startswith('"'): team[-1]['q']=x
        else: team[-1]['r']=x
team[1]['r']='Medeoprichter'; team[4]['r']=team[4]['r'] or 'Security Department Head'
secs=sp['secs']
get=lambda name: next(s for s in secs if s.get('h2','').startswith(name))
quote=next(cl(b['x']) for b in o if b['t']=='h3' and b['x'].startswith('"'))
sp['secs']=[
 {'t':'story','h2':'Hoe Parq Point begon','kicker':story[0],'ps':story[1:3],'quote':story[3] if len(story)>3 else '',
  'timeline':[{'s':'2021','x':'Parq Point wordt opgericht bij Rotterdam The Hague Airport'},{'s':'2023','x':'Eerste shuttle- en valetservice van start'},{'s':'2025','x':'Uitbreiding naar meerdere luchthavens'}]},
 {'t':'mission','h2':'Onze missie: parkeren dat rust geeft','p':cl(after('Onze missie',1)[0]['x']),
  'stats':[{'n':'8.500+','l':'Tevreden reizigers per jaar'},{'n':'98%','l':'Beveelt ons aan'},{'n':'2','l':'Luchthavens, binnenkort meer'}],'quote':quote.strip('"')},
 dict(get('Waar we voor staan'),icons=['badge-check','shield','clock','globe','user-check']),
 {'t':'team','h2':'De mensen achter Parq Point','items':team},
 dict(get('Onze ambitie'),img='garage'),
 dict(get('Waarom reizigers'),tone='surface',icons=['phone','euro','check']),
 {'t':'reviews'}, get('Voor wie'), CTA]

# contact
sp=S['contact']; c=C('contact')['blocks']
sp['intro']=cl(next(b['x'] for b in c if b['t']=='p'))
sp['h1']='Contact'
sp['secs']=[{'t':'contact','h2':'Vragen? We helpen je graag.','p':sp['intro'],
  'items':[{'icon':'map-pin','s':'Parkeerlocatie','x':'Marconistraat 18, Rotterdam'},{'icon':'plane','s':'Valet-afgifte','x':'Kiss&Ride van Rotterdam Airport'},
  {'icon':'phone','s':'Bel of app','x':'085-0043457'},{'icon':'mail','s':'E-mail','x':'info@parqpoint.nl'},{'icon':'clock','s':'Bereikbaar','x':'Dagelijks 05:00 – 23:00'}]},
  dict(next(s for s in sp['secs'] if s['t']=='cards'),icons=['shield','euro','phone','bolt'],tone='surface'), CTA]
sp['intro']='Vraag over je reservering, een aankomsttijd of een speciale wens? Bel, app of mail ons — we reageren snel, ook buiten kantooruren.'

# tarieven
sp=S['tarieven']; sp['h1']='Tarieven'; sp['intro']='Vul je reisgegevens in en zie direct wat het kost. Geen toeslagen achteraf: wat je ziet is wat je betaalt.'
sp['secs']=[{'t':'pricing','h2':'Wat je betaalt','items':[
 {'s':'Shuttle parkeren','price':'Prijs per reis','x':'Overdekt parkeren, gratis shuttle binnen 10 minuten naar de terminal.','li':['Beveiligd terrein','Gratis shuttle','Elektrisch laden mogelijk']},
 {'s':'Valet parkeren','price':'v.a. €8,50 /dag','x':'Rijd tot de terminal, wij parkeren je auto en hij staat klaar bij terugkomst.','li':['Afgifte bij Kiss&Ride','24/7 beschikbaar','Overdekt tegen toeslag'],'hl':True},
 {'s':'Extra services','price':'v.a. €10','x':'Wassen, APK, accu-check of een volle tank — geregeld terwijl jij weg bent.','li':['Wasbeurt €100','APK €40','Tankbeurt €10 + brandstof']}],
 'note':'Gratis annuleren tot 24 uur voor vertrek. Prijzen per reis worden live berekend in de boekingsmodule.'},
 {'t':'faq','h2':'Veelgestelde vragen over tarieven','items':[
 {'q':'Zijn er verborgen kosten?','a':'Nee. Wat je ziet bij het boeken is wat je betaalt. Geen toeslagen achteraf, geen onduidelijke berekeningen.'},
 {'q':'Kan ik gratis annuleren?','a':'Ja, tot 24 uur voor aankomst kun je gratis wijzigen of annuleren.'},
 {'q':'Hoe ver van tevoren moet ik boeken?','a':'Voor Rotterdam is het 12 uur van tevoren en voor Brussel 24 uur van tevoren.'}]}, CTA]
sp['flag']='Prijzen per luchthaven ontbreken op de huidige site — invullen door Parq Point.'

# groupon
sp=S['groupon']; sp['intro']='Heb je een Groupon-voucher gekocht? Wissel hem hier in voor je parkeerplaats. Vragen? Bel ons direct op 085-0043457.'
sp['secs']=[{'t':'voucher','h2':'Voucher inwisselen','steps':[{'s':'Vul je vouchercode in','x':'De code staat op je Groupon-voucher.'},{'s':'Kies je reisdata','x':'Vertrek- en terugkomstdatum, plus je vluchttijden.'},{'s':'Ontvang je bevestiging','x':'Je krijgt direct een bevestiging per e-mail.'}]}, CTA]
sp['flag']='Inwisselflow is een voorstel — huidige pagina bevat alleen een telefoonnummer.'

# reservering
sp=S['reservering']; sp['h1']='Reserveer je parkeerplaats'; sp['hero']='booking'
sp['intro']='Rotterdam, Brussel, Eindhoven en Schiphol. Kies je luchthaven en reisdata en zie direct de prijs.'
secs=sp['secs']
sp['secs']=[{'t':'bookflow'},dict(secs[0],icons=['shield','euro','mail','bolt'],tone='surface')]+[s for s in secs[1:] if s['t']!='cards' or 'Zo werkt' in s.get('h2','') or 'veilig' in s.get('h2','')]

# auto-service -> prices
a=C('auto-service')['blocks']; items=[];cur=None
for b in a:
    if b['t']=='h2':
        if 'Andere' in b['x']: break
        cur={'s':cl(b['x']),'x':'','li':[],'price':'','more':[]}; items.append(cur)
    elif cur:
        x=cl(b['x'])
        if b['t']=='li': cur['li'].append(x)
        elif b['t'] in('p','h5'):
            if '€' in x[:4] or x.startswith('Prijs op') or x.startswith('Gratis bij'): 
                if not cur['price']: cur['price']=x
            elif not cur['x']: cur['x']=x
            elif b['t']=='p' and not x.startswith('Ideaal') and len(cur['more'])<1 and b['t']!='h5': cur['more'].append(x)
sp=S['auto-service']; sp['intro']='Parkeren is pas het begin. Laat je auto wassen, keuren of tanken terwijl jij op reis bent — en kom terug bij een auto die klaarstaat.'
icons=['droplet','badge-check','bolt','wrench','euro']
sp['secs']=[{'t':'prices','h2':'Kies wat je auto nodig heeft','items':[dict(it,icon=icons[i]) for i,it in enumerate(items)]},{'t':'related'},{'t':'reviews'},CTA]

# legal
def legal(slug):
    bl=C(slug)['blocks']; arts=[];cur=None
    for b in bl:
        if b['t']=='h2': break
        x=cl(b['x'])
        if b['t']=='h1': continue
        m=re.match(r'^(Artikel \d+\.?.*?|\d+\. [^?.]*[?.]?)(\s|$)(.*)',x) if b['t']=='p' else None
        if b['t']=='p' and (x.startswith('Artikel ') or re.match(r'^\d+\. ',x)):
            if slug=='privacybeleid':
                mm=re.match(r'^(\d+\. .*?(?:\?|gegevens|derden|Cookies|rechten|Klachten|privacybeleid))\s(.*)$',x)
                h,rest=(mm.group(1),mm.group(2)) if mm else (x,'')
            else: h,rest=x,''
            cur={'h':h,'items':[rest] if rest else []}; arts.append(cur)
        elif cur: cur['items'].append(('• ' if b['t']=='li' else '')+x)
        else:
            arts.append({'h':'','items':[x]}); cur=arts[-1]
    return arts
for slug in ['algemene-voorwaarden','privacybeleid']:
    sp=S[slug]; sp['h1']='Algemene voorwaarden' if slug=='algemene-voorwaarden' else 'Privacybeleid'
    arts=legal(slug)
    sp['intro']='Laatst bijgewerkt: 29 januari 2026' if slug=='privacybeleid' else 'Van toepassing op alle reserveringen bij Parq Point.'
    sp['secs']=[{'t':'legal','arts':arts},CTA]
# sitemap
sm=C('sitemap')['blocks']; gr=[];cur=None
for b in sm:
    if b['t']=='h2': cur={'h':cl(b['x']),'items':[]}; gr.append(cur)
    elif b['t']=='li' and cur: cur['items'].append(cl(b['x']).replace('voorwarden','voorwaarden'))
gr=[g for g in gr if g['items']]
sp=S['sitemap']; sp['intro']='Alle pagina’s van parqpoint.nl op één plek.'
sp['secs']=[{'t':'links','groups':[{'h':'Locaties','items':gr[0]['items'][:5]},{'h':'Diensten','items':gr[1]['items']},{'h':'Over Parq Point','items':[x for x in gr[0]['items'][5:] if x!='Sitemap']}]},CTA]
S['algemene-voorwaarden']['h1']='Algemene voorwaarden'
# ensure cta at end, drop duplicate 'cta' types, add faq/cta
for k,sp in S.items():
    if not sp['secs'] or sp['secs'][-1]['t']!='cta': sp['secs'].append(CTA)
    if k=='parkeren-dusseldorf-airport': sp['soon']=True; sp['cta']='Binnenkort beschikbaar — neem contact op'
json.dump(S,open(B+'specs/specs.json','w'),ensure_ascii=False)
print(len(json.dumps(S,ensure_ascii=False)))
for k in ['diensten','over','auto-service','privacybeleid']:
    print(k, json.dumps(S[k]['secs'][0],ensure_ascii=False)[:600])
