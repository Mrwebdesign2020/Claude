// args: figma, spec, opts {page, x}
const H={rtm:'3a922b05e40f4dd2cfe0ab9d5b2c00c4b6f82e9a',ams:'8e30869404f39c01c9c85c1dff4bd336be540157',ein:'619969f7c1953ae17b87815c9f7caf8478c7304a',bru:'068135afb7933aefb1ecd30ca17fdc9fb8d947b0',dus:'6243fd30e52053c6a1fe567d2d3ef16442eb92e1',garage:'75c2d196d34ecbb92f53a73914482b14a254c453',shuttle:'803023f0dfd4f64a52126e8da245dc8d7e2caa11',valet:'009bc069f01dfdf05c556cd8bab24ad4f05b191e',cruise:'504485a51adf1cbf61fedc7cc7896d98a5fe9572',service:'ab87d3bebfb11b92b70854e42d352b2478f43f0f',diensten:'54a047bcf4f0322bd3bc6e20ec53af0def73d7a1',kr:'67063255ff04bba7f3f92b9d0f33378efdb2a05b',europoint:'b28cf05e013a1ab1a090eef15577c88899899d45',shuttle2:'1970c2c1bfd1ed9dd092ef85002ba56965dfda36',barrier:'81e55f3e823049c204ceac2bd2ab52fb867e098f',valet2:'8da423636ae7bb031bd6897e034028ced885dae2',wash:'e7d782e584acedef4e99fc35633b4bde810c5d95'};
const vars={}; for (const v of await figma.variables.getLocalVariablesAsync()) vars[v.name]=v;
const vn=n=>Object.keys(vars).find(k=>k.endsWith(n));
const P=n=>figma.variables.setBoundVariableForPaint({type:'SOLID',color:{r:0,g:0,b:0}},'color',vars[vn(n)]);
const W=o=>({type:'SOLID',color:{r:1,g:1,b:1},opacity:o});
const styles={}; for (const s of await figma.getLocalTextStylesAsync()) styles[s.name]=s;
const sty=n=>styles[Object.keys(styles).find(k=>k===n)||Object.keys(styles).find(k=>k.endsWith(n))];
await Promise.all([["Geist","Medium"],["Geist","Regular"],["Geist","SemiBold"],["Geist","Bold"],["Geist Mono","Medium"]].map(([family,style])=>figma.loadFontAsync({family,style}).catch(()=>0)));
for (const s of Object.values(styles)) await figma.loadFontAsync(s.fontName).catch(()=>0);
const get=id=>figma.getNodeByIdAsync(id);
const [btnSet,tagSet,featC,svcC,stepC,faqSet,hdrC,ftrC,widC,revC,ctaC,trustC,bfC,board,scrimV,scrimL]=await Promise.all(['3:128','3:135','4:43','4:51','4:37','4:77','16:314','16:315','18:329','18:330','18:331','18:332','4:11','3:2','6:61','11:314'].map(get));
const iconComp={}; for (const c of board.findAll(n=>n.type==='COMPONENT'&&n.name.startsWith('icon/'))) iconComp[c.name.slice(5)]=c;
const SV=scrimV.fills, SL=scrimL.fills;
const page=figma.root.children.find(p=>p.name===opts.page)||(()=>{const p=figma.createPage();p.name=opts.page;return p;})();
await figma.setCurrentPageAsync(page);
for (const n of page.children.filter(n=>n.name===`Desktop — ${spec.h1}`||n.name===`Notitie — ${spec.h1}`)) n.remove();

const AL=(dir,props={})=>{const f=figma.createAutoLayout(dir,props);f.fills=[];return f;};
const add=(p,c,fill=true)=>{p.appendChild(c); if(fill) try{c.layoutSizingHorizontal='FILL';}catch(e){} return c;};
const T=async(p,str,style,color,o={})=>{const t=figma.createText(); await t.setTextStyleIdAsync(sty(style).id); t.characters=String(str||' '); t.fills=[typeof color==='number'?W(color):P(color)]; p.appendChild(t); if(o.w){t.resize(o.w,t.height);t.textAutoResize='HEIGHT';} else if(o.hug){t.textAutoResize='WIDTH_AND_HEIGHT';} else {t.layoutSizingHorizontal='FILL';t.textAutoResize='HEIGHT';} if(o.align) t.textAlignHorizontal=o.align; return t;};
const setP=(inst,map)=>{const keys=Object.keys(inst.componentProperties);const o={};for(const [k,v] of Object.entries(map)){const key=keys.find(x=>x.split('#')[0]===k);if(key)o[key]=v;}inst.setProperties(o);};
const icon=(name,color,size=24)=>{const i=(iconComp[name]||iconComp['check']).createInstance();i.resize(size,size);for(const v of i.findAll(n=>'strokes' in n)) if(v.strokes.length) v.strokes=[typeof color==='number'?W(color):P(color)];return i;};
const btn=(type,size,label,arrow=true)=>{const i=btnSet.children.find(v=>v.name===`Type=${type}, Size=${size}`).createInstance();setP(i,{Label:label,Arrow:arrow});return i;};
const tag=(tone,text)=>{const i=tagSet.children.find(v=>v.name===`Tone=${tone}`).createInstance();setP(i,{Text:text});return i;};
const img=(key,w,h,r=24)=>{const x=figma.createRectangle();x.name='img/'+key;x.resize(w,h);x.cornerRadius=r;x.fills=[{type:'IMAGE',imageHash:H[key]||H.garage,scaleMode:'FILL'}];return x;};
const hideEmpty=inst=>{for(const t of inst.findAll(n=>n.type==='TEXT')) if(!t.characters.trim()) t.visible=false;};
const spacer=c=>{const sp=AL('VERTICAL',{name:'Spacer'});add(c,sp);return sp;};
const eqRow=row=>{const ks=row.children.filter(k=>k.type==='FRAME'&&k.name!=='Spacer'&&k.children.length);if(!ks.length)return;const mx=Math.max(...ks.map(k=>k.height));for(const k of ks){k.resize(k.width,mx);k.primaryAxisSizingMode='FIXED';k.layoutSizingHorizontal='FILL';const sp=k.children.find(n=>n.name==='Spacer');if(sp)sp.layoutSizingVertical='FILL';}};
const eqH=g=>{for(const r of g.children) eqRow(r);};
const short=(s,n=260)=>s&&s.length>n?s.slice(0,s.lastIndexOf(' ',n))+'…':(s||'');

const root=AL('VERTICAL',{name:`Desktop — ${spec.h1}`});
root.resize(1440,100); root.primaryAxisSizingMode='AUTO'; root.counterAxisSizingMode='FIXED'; root.fills=[P('neutral/white')]; root.x=opts.x||0; root.y=0;
page.appendChild(root);
add(root,hdrC.createInstance());
let num=0, tone=0;
const nextTone=()=>(tone++%2===0)?'white':'surface';
const SEC=(t,name)=>{const s=AL('VERTICAL',{name,itemSpacing:56,paddingTop:112,paddingBottom:112,paddingLeft:80,paddingRight:80});s.fills=[t==='blue'?P('brand/blue-600'):t==='surface'?P('neutral/surface'):t==='ink'?P('brand/blue-900'):P('neutral/white')];add(root,s);return s;};
const numTile=(p,dark)=>{num++;const r=AL('HORIZONTAL',{itemSpacing:12,counterAxisAlignItems:'CENTER'});const b=AL('HORIZONTAL',{primaryAxisAlignItems:'CENTER',counterAxisAlignItems:'CENTER'});b.resize(32,32);b.primaryAxisSizingMode='FIXED';b.counterAxisSizingMode='FIXED';b.cornerRadius=8;b.fills=[P('brand/yellow-400')];r.appendChild(b);return {r,b,p,dark};};
const head=async(p,o)=>{const h=AL('VERTICAL',{name:'Heading',itemSpacing:20});add(p,h); if(o.w){h.layoutSizingHorizontal='FIXED';h.resize(o.w,10);h.primaryAxisSizingMode='AUTO';}
  if(o.num!==false){const n=numTile();h.appendChild(n.r);await T(n.b,String(num).padStart(2,'0'),'Label/Mono','neutral/ink',{hug:true});if(o.kicker) await T(n.r,o.kicker,'Label/Mono',o.dark?0.7:'neutral/muted',{hug:true});}
  else if(o.tag) h.appendChild(tag(o.dark?'Dark':'Light',o.tag));
  await T(h,o.h2,o.size||'Heading/H2',o.dark?'neutral/white':'neutral/ink');
  for(const x of (o.intro||[])) await T(h,x,'Body/Large',o.dark?0.8:'neutral/text');
  return h;};
const check=async(p,s,x,dark)=>{const r=AL('HORIZONTAL',{itemSpacing:14});add(p,r);const c=AL('HORIZONTAL',{primaryAxisAlignItems:'CENTER',counterAxisAlignItems:'CENTER'});c.resize(28,28);c.primaryAxisSizingMode='FIXED';c.counterAxisSizingMode='FIXED';c.cornerRadius=14;c.fills=[dark?W(0.12):P('brand/blue-50')];c.appendChild(icon('check',dark?'brand/yellow-400':'brand/blue-600',16));r.appendChild(c);
  const col=AL('VERTICAL',{itemSpacing:2});add(r,col); if(s) await T(col,s,'Body/Strong',dark?'neutral/white':'neutral/ink'); if(x) await T(col,x,s?'Body/Small':'Body/Default',dark?0.8:'neutral/text'); return r;};
const grid=async(p,items,cols,gap,fn)=>{const g=AL('VERTICAL',{itemSpacing:gap,name:'Grid'});add(p,g);for(let i=0;i<items.length;i+=cols){const row=AL('HORIZONTAL',{itemSpacing:gap});add(g,row);for(let j=0;j<cols;j++){const it=items[i+j];if(it){const n=await fn(it,i+j,row);if(n.parent!==row)add(row,n);}else{const sp=AL('VERTICAL');add(row,sp);}}}return g;};
const card=(fill='neutral/white',pad=32,gap=16)=>{const c=AL('VERTICAL',{itemSpacing:gap,paddingTop:pad,paddingBottom:pad,paddingLeft:pad,paddingRight:pad});c.cornerRadius=24;c.fills=[P(fill)];if(fill==='neutral/white'){c.strokes=[P('neutral/line')];c.strokeWeight=1;}return c;};
const iconTile=(name,dark)=>{const b=AL('HORIZONTAL',{primaryAxisAlignItems:'CENTER',counterAxisAlignItems:'CENTER'});b.resize(56,56);b.primaryAxisSizingMode='FIXED';b.counterAxisSizingMode='FIXED';b.cornerRadius=16;b.fills=[dark?P('brand/yellow-400'):P('brand/blue-50')];b.appendChild(icon(name,dark?'neutral/ink':'brand/blue-600',26));return b;};
const field=async(p,label,ph,h=56,ic)=>{const f=AL('VERTICAL',{itemSpacing:8});add(p,f);await T(f,label,'Body/Strong','neutral/ink');const i=AL('HORIZONTAL',{itemSpacing:10,paddingLeft:16,paddingRight:16,counterAxisAlignItems:h>60?'MIN':'CENTER',paddingTop:h>60?16:0});add(f,i);i.resize(i.width,h);i.counterAxisSizingMode='FIXED';i.cornerRadius=12;i.fills=[P('neutral/white')];i.strokes=[P('neutral/line')];i.strokeWeight=1;if(ic)i.appendChild(icon(ic,'neutral/muted',20));await T(i,ph,'Body/Default','neutral/muted');return f;};
const POOL={Locaties:['garage','barrier','kr','europoint'],Diensten:spec.img==='valet'?['kr','valet2','garage']:spec.img==='cruise'?['cruise','shuttle','barrier']:spec.img==='service'?['wash','garage','service']:['shuttle2','barrier','garage'],Info:['garage','europoint'],Juridisch:['garage']}[spec.group]||['garage'];
let poolI=0; const ICONS=['shield','bus','key','clock','euro','badge-check','bolt','user-check','cctv','map-pin','check','plane'];
let proseCount=0;

// ---------- HERO ----------
if(spec.hero==='photo'){
  const s=AL('VERTICAL',{name:'Hero',paddingLeft:16,paddingRight:16,paddingTop:0,paddingBottom:16});add(root,s);
  const pn=AL('VERTICAL',{name:'Hero panel',itemSpacing:28,paddingTop:200,paddingBottom:48,paddingLeft:64,paddingRight:64});add(s,pn);pn.cornerRadius=24;pn.clipsContent=true;pn.fills=[P('brand/blue-900')];
  const im=img(spec.img,1408,800,0); pn.appendChild(im); im.layoutPositioning='ABSOLUTE';
  const s1=figma.createRectangle();s1.name='Scrim';s1.fills=SV;pn.appendChild(s1);s1.layoutPositioning='ABSOLUTE';
  const s2=figma.createRectangle();s2.name='Scrim left';s2.fills=SL;pn.appendChild(s2);s2.layoutPositioning='ABSOLUTE';
  await T(pn,spec.crumb,'Label/Mono',0.75);
  const row=AL('HORIZONTAL',{itemSpacing:32,counterAxisAlignItems:'CENTER'});add(pn,row);
  const code=AL('VERTICAL',{primaryAxisAlignItems:'CENTER',counterAxisAlignItems:'CENTER',itemSpacing:2});code.resize(152,152);code.primaryAxisSizingMode='FIXED';code.counterAxisSizingMode='FIXED';code.cornerRadius=24;code.fills=[P('brand/yellow-400')];row.appendChild(code);
  await T(code,'GATE','Label/Mono','neutral/ink',{hug:true}); await T(code,spec.code,'Data/Number','neutral/ink',{hug:true});
  const cc=AL('VERTICAL',{itemSpacing:16});add(row,cc); await T(cc,spec.h1,'Heading/H1','neutral/white',{w:900}); await T(cc,spec.intro,'Body/Large',0.88,{w:720});
  const tags=AL('HORIZONTAL',{itemSpacing:8});pn.appendChild(tags);
  if(spec.soon){tags.appendChild(tag('Yellow','Binnenkort beschikbaar'));tags.appendChild(tag('Dark','Alternatief tijdens sluiting Eindhoven'));}
  else for(const t of ['24/7 beveiligd','Shuttle & valet','Gratis annuleren tot 24 uur']) tags.appendChild(tag('Dark',t));
  const sp=AL('VERTICAL');sp.resize(10,24);pn.appendChild(sp);
  if(spec.soon){const b=AL('HORIZONTAL',{itemSpacing:12});pn.appendChild(b);b.appendChild(btn('Accent','L','Houd mij op de hoogte'));b.appendChild(btn('Outline on dark','L','Bel 085 004 3457',false));}
  else {const w=widC.createInstance();add(pn,w);}
  for(const r of [im,s1,s2]){r.resize(pn.width,pn.height);r.x=0;r.y=0;r.constraints={horizontal:'STRETCH',vertical:'STRETCH'};}
  const tr=trustC.createInstance(); const tw=AL('HORIZONTAL',{primaryAxisAlignItems:'CENTER',paddingTop:24,paddingBottom:8});add(root,tw);tw.appendChild(tr);
} else if(spec.hero==='split'){
  const s=AL('VERTICAL',{name:'Hero',itemSpacing:56,paddingTop:56,paddingBottom:72,paddingLeft:80,paddingRight:80});add(root,s);
  const row=AL('HORIZONTAL',{itemSpacing:72,counterAxisAlignItems:'CENTER'});add(s,row);
  const l=AL('VERTICAL',{itemSpacing:24});add(row,l);
  await T(l,spec.crumb,'Label/Mono','neutral/muted');
  const tg=AL('HORIZONTAL',{itemSpacing:8});l.appendChild(tg);
  if(spec.code&&spec.code!=='—') tg.appendChild(tag('Yellow',spec.code+(spec.code==='RTM'?' · Rotterdam':spec.code==='AMS'?' · Schiphol':spec.code==='EIN'?' · Eindhoven':' · Brussel')));
  tg.appendChild(tag('Light',spec.img==='valet'?'v.a. €8,50 per dag':spec.img==='shuttle'?'Binnen 10 min. bij de terminal':spec.img==='cruise'?'Lang parkeren + transfer':'Geregeld tijdens je reis'));
  await T(l,spec.h1,'Heading/H1','neutral/ink'); await T(l,spec.intro,'Body/Large','neutral/text');
  const b=AL('HORIZONTAL',{itemSpacing:12});l.appendChild(b);b.appendChild(btn('Primary','L',spec.cta));b.appendChild(btn('Outline','L','Bel 085 004 3457',false));
  const ch=AL('HORIZONTAL',{itemSpacing:24});l.appendChild(ch);
  for(const t of ['24/7 beveiligd','Gratis annuleren','Elektrisch laden']){const r=AL('HORIZONTAL',{itemSpacing:8,counterAxisAlignItems:'CENTER'});r.appendChild(icon('check','brand/blue-600',18));await T(r,t,'Body/Small','neutral/text',{hug:true});ch.appendChild(r);}
  const fr=figma.createFrame();fr.name='Visual';fr.resize(580,560);fr.cornerRadius=24;fr.clipsContent=true;fr.fills=[];row.appendChild(fr);
  const im=img(spec.img==='diensten'?'diensten':spec.img,580,560,0);fr.appendChild(im);
  const sg=AL('VERTICAL',{itemSpacing:4,paddingTop:20,paddingBottom:20,paddingLeft:24,paddingRight:24});sg.cornerRadius=16;sg.fills=[P('brand/yellow-400')];fr.appendChild(sg);
  await T(sg,spec.img==='valet'?'AFGIFTE':spec.img==='shuttle'?'SHUTTLE':spec.img==='cruise'?'HAVEN':'SERVICE','Label/Mono','neutral/ink',{hug:true});
  await T(sg,spec.code&&spec.code!=='—'?spec.code:spec.img==='valet'?'K+R':spec.img==='shuttle'?'10 MIN':spec.img==='cruise'?'CRUISE':'EXTRA','Data/Code','neutral/ink',{hug:true});
  sg.x=24;sg.y=560-sg.height-24;
  add(s,widC.createInstance());
} else {
  const s=AL('VERTICAL',{name:'Hero',itemSpacing:24,paddingTop:96,paddingBottom:spec.hero==='booking'?72:88,paddingLeft:80,paddingRight:80});s.fills=[P('neutral/surface')];add(root,s);
  await T(s,spec.crumb.toUpperCase()+' · PARQ POINT','Label/Mono','brand/blue-600');
  await T(s,spec.h1,'Heading/H1','neutral/ink',{w:960}); if(spec.intro) await T(s,spec.intro,'Body/Large','neutral/text',{w:760});
  if(spec.hero==='booking'){const sp=AL('VERTICAL');sp.resize(10,16);s.appendChild(sp);add(s,widC.createInstance());}
}

const relatedItems=[{s:'Valet parkeren',x:'Rijd direct naar de terminal, wij parkeren je auto en hij staat klaar bij terugkomst.',m:'v.a. €8,50 / dag',i:'key',k:'valet'},{s:'Shuttle parkeren',x:'Voordelig parkeren met een gratis shuttle die je binnen 10 minuten bij de terminal brengt.',m:'Gratis shuttle',i:'bus',k:'shuttle'},{s:'Cruise Terminal parkeren',x:'Veilig lang parkeren met transfer of watertaxi naar de Cruise Terminal Rotterdam.',m:'Lang parkeren',i:'ship',k:'cruise'},{s:'Extra services',x:'Wassen, APK, accu-check of een volle tank, geregeld terwijl jij op reis bent.',m:'v.a. €10',i:'droplet',k:'service'}];
const svcCard=async(o,par)=>{const c=card('neutral/white',32,14);if(par)add(par,c);c.name='Card / '+o.s;c.appendChild(iconTile(o.i));await T(c,o.s,'Heading/H4','neutral/ink');if(o.x) await T(c,short(o.x,240),'Body/Default','neutral/text');spacer(c);if(o.m){const r=AL('HORIZONTAL',{itemSpacing:8,counterAxisAlignItems:'CENTER'});c.appendChild(r);await T(r,o.m.toUpperCase(),'Label/Mono','brand/blue-600',{hug:true});r.appendChild(icon('arrow-right','brand/blue-600',16));}return c;};


// ---------- SECTIONS ----------
for(const sec of spec.secs){
 const t=sec.t;
 if(t==='prose'){
   const tn=sec.tone||nextTone(); const s=SEC(tn,'Section / '+short(sec.h2,40));
   const row=AL('HORIZONTAL',{itemSpacing:96});add(s,row);
   const l=AL('VERTICAL',{itemSpacing:24});add(row,l);
   await head(l,{h2:sec.h2});
   const ps=(sec.ps||[]);
   for(const [i,x] of ps.entries()){ const looksSub=x.length<60&&!x.endsWith('.')&&ps.length>1; await T(l,x,looksSub?'Heading/H4':(i===0?'Body/Large':'Body/Default'),looksSub?'neutral/ink':'neutral/text'); }
   let aside=null;
   if(sec.bullets&&sec.bullets.length){aside=card(tn==='white'?'neutral/surface':'neutral/white',32,18);await T(aside,'IN HET KORT','Label/Mono','brand/blue-600');for(const b of sec.bullets) await check(aside,b.s,b.x);}
   else if(sec.stats&&sec.stats.length){aside=AL('VERTICAL',{itemSpacing:16});for(const st of sec.stats){const c=card('brand/blue-600',28,4);add(aside,c);await T(c,st.n,'Data/Number','neutral/white');await T(c,st.l,'Body/Default',0.8);}}
   else if(proseCount++%2===1 && ps.join(' ').length>350){aside=img(POOL[poolI++%POOL.length],480,Math.min(620,Math.max(380,l.height)));}
   for(const x of (sec.after||[])) await T(l,x,'Body/Default','neutral/text');
   if(sec.cta){const b=btn('Outline','M',sec.cta);l.appendChild(b);}
   if(aside){row.appendChild(aside); if(aside.type!=='RECTANGLE'){aside.layoutSizingHorizontal='FIXED';aside.resize(480,aside.height);aside.primaryAxisSizingMode='AUTO';}}
   else {l.layoutSizingHorizontal='FIXED';l.resize(880,l.height);l.primaryAxisSizingMode='AUTO';}
   if(sec.stats&&sec.bullets&&sec.bullets.length){const st=AL('HORIZONTAL',{itemSpacing:16});add(l,st);for(const x of sec.stats){const c=card('brand/blue-600',24,4);add(st,c);await T(c,x.n,'Data/Code','neutral/white');await T(c,x.l,'Body/Small',0.8);}}
 }
 else if(t==='checks'){
   const s=SEC(nextTone(),'Section / '+short(sec.h2,40));
   await head(s,{h2:sec.h2,intro:sec.intro,w:880});
   const items=sec.items; const cols=items.length%3===0||items.length>4?3:2;
   await grid(s,items,cols,24,async(it,i)=>{const f=featC.createInstance();setP(f,{Title:it.s||it.x,Body:it.s?it.x:'',Icon:(iconComp[ICONS[i%ICONS.length]]).id});hideEmpty(f);return f;});
   for(const x of (sec.after||[])) await T(s,x,'Body/Default','neutral/text',{w:880});
   if(sec.cta) s.appendChild(btn('Primary','M',sec.cta));
 }
 else if(t==='steps'){
   const s=SEC('blue','Section / '+short(sec.h2,40));
   const row=AL('HORIZONTAL',{itemSpacing:96});add(s,row);
   const l=AL('VERTICAL',{itemSpacing:32});row.appendChild(l);l.resize(480,10);l.primaryAxisSizingMode='AUTO';
   await head(l,{h2:sec.h2,intro:sec.intro,dark:true});
   l.appendChild(img(POOL[0]==='garage'?'kr':POOL[0],480,420));
   const r=AL('VERTICAL',{itemSpacing:16});add(row,r);
   for(const [i,it] of sec.items.entries()){const st=stepC.createInstance();setP(st,{Number:String(i+1).padStart(2,'0'),Title:it.s||it.x,Body:it.s?it.x:''});hideEmpty(st);add(r,st);}
   for(const x of (sec.after||[])) await T(r,x,'Body/Default',0.8);
 }
 else if(t==='cards'){
   const s=SEC(sec.tone||nextTone(),'Section / '+short(sec.h2,40));
   await head(s,{h2:sec.h2,intro:sec.intro,w:880});
   const items=sec.items; const cols=items.length===4?4:items.length===2?2:items.length===5?3:3;
   eqH(await grid(s,items,cols,24,async(it,i,row)=>await svcCard({s:it.s,x:it.x,i:(sec.icons&&sec.icons[i])||(/zomer|kerst|mei|herfst/i.test(it.s)?'calendar':/valet/i.test(it.s)?'key':/shuttle/i.test(it.s)?'bus':ICONS[i%ICONS.length]),m:/vakantie/i.test(it.s)?'Op tijd reserveren':''},row)));
   if(sec.bullets&&sec.bullets.length){const g=AL('VERTICAL',{itemSpacing:12});add(s,g);for(const b of sec.bullets) await check(g,b.s,b.x);}
   if(sec.cta) s.appendChild(btn('Outline','M',sec.cta));
 }
 else if(t==='related'){
   const s=SEC(nextTone(),'Section / Andere parkeerservices');
   const hr=AL('HORIZONTAL',{counterAxisAlignItems:'MAX'});add(s,hr);await head(hr,{h2:'Andere parkeerservices',intro:['Kies wat het beste bij jouw reis past.'],num:false,tag:'Ook handig'});hr.children[0].layoutSizingHorizontal='FILL';hr.appendChild(btn('Outline','M','Bekijk alle diensten'));
   const items=relatedItems.filter(x=>x.k!==spec.img).slice(0,3);
   eqH(await grid(s,items,3,24,async(it,_,row)=>await svcCard(it,row)));
 }
 else if(t==='reviews'){ add(root,revC.createInstance()); }
 else if(t==='faq'){
   const s=SEC(nextTone(),'Section / FAQ');
   const row=AL('HORIZONTAL',{itemSpacing:96});add(s,row);
   const l=AL('VERTICAL',{itemSpacing:24});row.appendChild(l);l.resize(400,10);l.primaryAxisSizingMode='AUTO';
   l.appendChild(tag('Light','Veelgestelde vragen'));await T(l,sec.h2,'Heading/H3','neutral/ink');await T(l,'Staat je vraag er niet tussen? Bel of app ons op 085-0043457, dagelijks van 05:00 tot 23:00.','Body/Large','neutral/text');l.appendChild(btn('Outline','M','Meer vragen? Bel of mail ons'));
   const r=AL('VERTICAL',{itemSpacing:12});add(row,r);
   for(const [i,q] of sec.items.entries()){const v=faqSet.children.find(c=>c.name===`State=${i===0?'Open':'Closed'}`)||faqSet.children[0];const f=v.createInstance();setP(f,{Question:q.q,Answer:short(q.a,420)});add(r,f);}
 }
 else if(t==='cta'){
   const c=ctaC.createInstance();add(root,c);
   const tt=c.findAll(n=>n.type==='TEXT');const h=tt.find(n=>n.name.startsWith('Klaar'));const p=tt.find(n=>n.name.startsWith('Vul'));
   if(h){await figma.loadFontAsync(h.fontName);h.characters=sec.h2;h.textAutoResize='HEIGHT';} if(p&&sec.p){await figma.loadFontAsync(p.fontName);p.characters=short(sec.p,160);p.textAutoResize='HEIGHT';}
   if(spec.soon){const b=c.findAll(n=>n.type==='INSTANCE'&&n.name==='Button')[0];if(b)setP(b,{Label:'Neem contact op'});}
 }
 else if(t==='rows'){
   const s=SEC('white','Section / Diensten');
   await head(s,{h2:sec.h2,intro:['Van gratis shuttle tot valet bij de terminal. Kies wat bij jouw reis past en combineer het met extra service.'],w:880});
   for(const [i,it] of sec.items.entries()){
     const row=AL('HORIZONTAL',{itemSpacing:96,counterAxisAlignItems:'CENTER'});add(s,row);
     const im=img(it.img==='garage'?'europoint':it.img,560,460);
     const l=AL('VERTICAL',{itemSpacing:20});
     if(i%2===0){row.appendChild(im);add(row,l);}else{add(row,l);row.appendChild(im);}
     l.appendChild(iconTile(it.icon));
     await T(l,it.s.replace(/\s?-\s/,' — '),'Heading/H3','neutral/ink');
     const price=it.ps.find(x=>/vanaf|€/i.test(x)); for(const x of it.ps.filter(x=>x!==price&&!/^Kies uit/.test(x))) await T(l,x,'Body/Large','neutral/text');
     if(it.li.length){const g=await grid(l,it.li.map(x=>({x})),2,12,async b=>{const w=AL('VERTICAL');await check(w,'',b.x);return w;});}
     const br=AL('HORIZONTAL',{itemSpacing:16,counterAxisAlignItems:'CENTER'});l.appendChild(br);
     br.appendChild(btn(i===0?'Primary':'Outline','M',it.cta||'Bekijk'));
     if(price) br.appendChild(tag('Yellow',price));
   }
 }
 else if(t==='compare'){
   const s=SEC('surface','Section / Vergelijk');
   await head(s,{h2:sec.h2,intro:['Elke service heeft een eigen sterke kant. Zo zie je in één oogopslag wat bij jouw reis past.'],w:880});
   const row=AL('HORIZONTAL',{itemSpacing:20});add(s,row);
   for(const [i,col] of sec.cols.entries()){const hl=i===1;const c=card(hl?'brand/blue-600':'neutral/white',32,16);add(row,c);
     if(hl) c.appendChild(tag('Yellow','Meest gekozen'));
     await T(c,col.s,'Heading/H4',hl?'neutral/white':'neutral/ink');await T(c,'BESTE VOOR','Label/Mono',hl?0.7:'neutral/muted');await T(c,col.best,'Body/Default',hl?0.9:'neutral/text');
     const d=figma.createRectangle();d.resize(10,1);d.fills=[hl?W(0.2):P('neutral/line')];add(c,d);
     for(const x of col.items) await check(c,'',x,hl);
     spacer(c);
     c.appendChild(btn(hl?'Accent':'Outline','M','Boek nu'));}
   eqRow(row);
 }
 else if(t==='story'){
   const s=SEC('white','Section / Ons verhaal');
   const row=AL('HORIZONTAL',{itemSpacing:96});add(s,row);
   const l=AL('VERTICAL',{itemSpacing:24});add(row,l);
   await head(l,{h2:sec.h2,kicker:sec.kicker.toUpperCase()});
   for(const x of sec.ps) await T(l,x,'Body/Large','neutral/text');
   const q=AL('VERTICAL',{itemSpacing:12,paddingLeft:28,paddingTop:8,paddingBottom:8});add(l,q);q.strokes=[P('brand/yellow-400')];q.strokeLeftWeight=4;q.strokeTopWeight=0;q.strokeRightWeight=0;q.strokeBottomWeight=0;
   const parts=sec.quote.split('—');await T(q,parts[0].trim(),'Heading/H4','neutral/ink');if(parts[1]) await T(q,parts[1].trim().toUpperCase(),'Label/Mono','neutral/muted');
   const b=card('brand/blue-900',36,0);row.appendChild(b);b.layoutSizingHorizontal='FIXED';b.resize(480,b.height);b.primaryAxisSizingMode='AUTO';
   await T(b,'TIJDLIJN · VERTREK','Label/Mono','brand/yellow-400');
   for(const it of sec.timeline){const r=AL('HORIZONTAL',{itemSpacing:24,paddingTop:24,paddingBottom:24,counterAxisAlignItems:'CENTER'});add(b,r);r.strokes=[W(0.12)];r.strokeTopWeight=0;r.strokeLeftWeight=0;r.strokeRightWeight=0;r.strokeBottomWeight=1;await T(r,it.s,'Data/Code','brand/yellow-400',{hug:true});await T(r,it.x,'Body/Default',0.85);}
 }
 else if(t==='mission'){
   const s=SEC('blue','Section / Missie');
   await head(s,{h2:sec.h2,intro:[sec.p],dark:true,w:880});
   const row=AL('HORIZONTAL',{itemSpacing:20});add(s,row);
   for(const st of sec.stats){const c=AL('VERTICAL',{itemSpacing:6,paddingTop:32,paddingBottom:32,paddingLeft:32,paddingRight:32});c.cornerRadius=24;c.fills=[W(0.08)];add(row,c);await T(c,st.n,'Data/Number','brand/yellow-400');await T(c,st.l,'Body/Default',0.85);}
   await T(s,'“'+sec.quote.replace(/^["“]|["”]$/g,'')+'”','Heading/H3','neutral/white',{w:1000});
 }
 else if(t==='team'){
   const s=SEC('surface','Section / Team');
   await head(s,{h2:sec.h2,intro:['Een klein team met korte lijnen. Je belt, wij nemen op.'],w:880});
   const row=AL('HORIZONTAL',{itemSpacing:20});add(s,row);
   for(const m of sec.items){const c=card('neutral/white',28,12);add(row,c);
     const a=AL('HORIZONTAL',{primaryAxisAlignItems:'CENTER',counterAxisAlignItems:'CENTER'});a.resize(72,72);a.primaryAxisSizingMode='FIXED';a.counterAxisSizingMode='FIXED';a.cornerRadius=36;a.fills=[P('brand/blue-600')];c.appendChild(a);await T(a,m.n[0],'Heading/H3','neutral/white',{hug:true});
     await T(c,m.n,'Heading/H4','neutral/ink');await T(c,(m.r||'').toUpperCase(),'Label/Mono','neutral/muted');if(m.q) await T(c,m.q,'Body/Small','neutral/text');}
   eqRow(row);
   await T(s,'Foto’s van het team toevoegen zodra beschikbaar (nu initialen).','Body/Small','neutral/muted');
 }
 else if(t==='contact'){
   const s=SEC('white','Section / Contact');
   const row=AL('HORIZONTAL',{itemSpacing:80});add(s,row);
   const l=AL('VERTICAL',{itemSpacing:24});add(row,l);
   await head(l,{h2:sec.h2,intro:[sec.p]});
   for(const it of sec.items){const r=AL('HORIZONTAL',{itemSpacing:20,counterAxisAlignItems:'CENTER',paddingTop:16,paddingBottom:16});add(l,r);r.strokes=[P('neutral/line')];r.strokeTopWeight=0;r.strokeLeftWeight=0;r.strokeRightWeight=0;r.strokeBottomWeight=1;r.appendChild(iconTile(it.icon));const c=AL('VERTICAL',{itemSpacing:2});add(r,c);await T(c,it.s.toUpperCase(),'Label/Mono','neutral/muted');await T(c,it.x,'Heading/H4','neutral/ink');}
   const f=card('neutral/surface',40,20);row.appendChild(f);f.layoutSizingHorizontal='FIXED';f.resize(560,f.height);f.primaryAxisSizingMode='AUTO';
   await T(f,'Stuur ons een bericht','Heading/H3','neutral/ink');await T(f,'We reageren binnen één werkdag, meestal veel sneller.','Body/Default','neutral/text');
   await field(f,'Naam','Je volledige naam');const two=AL('HORIZONTAL',{itemSpacing:16});add(f,two);await field(two,'E-mailadres','naam@voorbeeld.nl');await field(two,'Telefoon','06 12345678');
   await field(f,'Reserveringsnummer (optioneel)','Bijv. PQ-12345');await field(f,'Bericht','Waar kunnen we je mee helpen?',140);
   f.appendChild(btn('Primary','L','Verstuur bericht'));
 }
 else if(t==='pricing'){
   const s=SEC('white','Section / Tarieven');
   await head(s,{h2:sec.h2,intro:['Eén eerlijke prijs per reis, inclusief shuttle of valet. Bereken je exacte prijs hierboven.'],w:880});
   const row=AL('HORIZONTAL',{itemSpacing:20});add(s,row);
   for(const it of sec.items){const hl=!!it.hl;const c=card(hl?'brand/blue-600':'neutral/white',36,16);add(row,c);
     if(hl) c.appendChild(tag('Yellow','Meeste gemak'));
     await T(c,it.s,'Heading/H4',hl?'neutral/white':'neutral/ink');await T(c,it.price,'Heading/H2',hl?'brand/yellow-400':'brand/blue-600');await T(c,it.x,'Body/Default',hl?0.85:'neutral/text');
     for(const x of it.li) await check(c,'',x,hl);spacer(c);c.appendChild(btn(hl?'Accent':'Outline','M','Bereken prijs'));}
   eqRow(row);
   await T(s,sec.note,'Body/Small','neutral/muted');
 }
 else if(t==='voucher'){
   const s=SEC('blue','Section / Voucher');
   const row=AL('HORIZONTAL',{itemSpacing:96});add(s,row);
   const l=AL('VERTICAL',{itemSpacing:16});add(row,l);
   await head(l,{h2:sec.h2,intro:['In drie stappen van voucher naar parkeerplaats.'],dark:true});
   for(const [i,it] of sec.steps.entries()){const st=stepC.createInstance();setP(st,{Number:String(i+1).padStart(2,'0'),Title:it.s,Body:it.x});add(l,st);}
   const f=card('neutral/white',40,20);row.appendChild(f);f.layoutSizingHorizontal='FIXED';f.resize(520,f.height);f.primaryAxisSizingMode='AUTO';f.strokes=[];
   await T(f,'Wissel je voucher in','Heading/H3','neutral/ink');
   await field(f,'Vouchercode','XXXX-XXXX-XXXX',56,'badge-check');await field(f,'Luchthaven','Kies je luchthaven',56,'map-pin');
   const two=AL('HORIZONTAL',{itemSpacing:16});add(f,two);await field(two,'Auto inleveren','Datum en tijd',56,'calendar');await field(two,'Auto ophalen','Datum en tijd',56,'calendar');
   f.appendChild(btn('Primary','L','Voucher inwisselen'));await T(f,'Vragen over je voucher? Bel 085-0043457.','Body/Small','neutral/muted');
 }
 else if(t==='bookflow'){
   const s=SEC('white','Section / Reserveren');s.paddingTop=72;
   const st=AL('HORIZONTAL',{itemSpacing:12});s.appendChild(st);
   for(const [i,x] of ['Reisgegevens','Service & extra’s','Gegevens & betalen'].entries()){const p=AL('HORIZONTAL',{itemSpacing:10,paddingLeft:8,paddingRight:20,paddingTop:8,paddingBottom:8,counterAxisAlignItems:'CENTER'});p.cornerRadius=999;p.fills=[i===0?P('brand/blue-600'):P('neutral/surface')];st.appendChild(p);const n=AL('HORIZONTAL',{primaryAxisAlignItems:'CENTER',counterAxisAlignItems:'CENTER'});n.resize(28,28);n.primaryAxisSizingMode='FIXED';n.counterAxisSizingMode='FIXED';n.cornerRadius=14;n.fills=[i===0?P('brand/yellow-400'):P('neutral/white')];p.appendChild(n);await T(n,String(i+1),'Label/Mono','neutral/ink',{hug:true});await T(p,x,'Body/Strong',i===0?'neutral/white':'neutral/text',{hug:true});}
   const row=AL('HORIZONTAL',{itemSpacing:32});add(s,row);
   const l=card('neutral/white',40,28);add(row,l);
   await T(l,'Je reis','Heading/H3','neutral/ink');
   await grid(l,[['Luchthaven','Rotterdam The Hague Airport','map-pin'],['Vluchtnummer (optioneel)','Bijv. HV 5131','plane'],['Auto inleveren','12 jul · 06:30','calendar'],['Auto ophalen','26 jul · 14:15','calendar']],2,16,async([a,b,c])=>{const f=bfC.createInstance();setP(f,{Label:a,Value:b,Icon:iconComp[c].id});return f;});
   await T(l,'Kies je service','Heading/H4','neutral/ink');
   const opts2=AL('HORIZONTAL',{itemSpacing:16});add(l,opts2);
   for(const [i,o] of [['Shuttle parkeren','Overdekt · gratis shuttle · 10 min','bus'],['Valet parkeren','Afgifte bij de terminal · v.a. €8,50/dag','key']].entries()){const c=card(i===0?'brand/blue-50':'neutral/white',24,10);add(opts2,c);if(i===0){c.strokes=[P('brand/blue-600')];c.strokeWeight=2;}const r=AL('HORIZONTAL',{itemSpacing:12,counterAxisAlignItems:'CENTER'});add(c,r);r.appendChild(icon(o[2],'brand/blue-600',24));await T(r,o[0],'Body/Strong','neutral/ink');await T(c,o[1],'Body/Small','neutral/text');}
   await T(l,'Extra’s tijdens je reis','Heading/H4','neutral/ink');
   for(const x of ['Volledige wasbeurt — €100','Tankbeurt — €10 + brandstof','APK-keuring — €40']) { const r=AL('HORIZONTAL',{itemSpacing:12,counterAxisAlignItems:'CENTER'});add(l,r);const cb=figma.createRectangle();cb.resize(22,22);cb.cornerRadius=6;cb.fills=[P('neutral/white')];cb.strokes=[P('neutral/line')];cb.strokeWeight=1.5;r.appendChild(cb);await T(r,x,'Body/Default','neutral/text'); }
   const sm=card('brand/blue-900',36,16);row.appendChild(sm);sm.layoutSizingHorizontal='FIXED';sm.resize(420,sm.height);sm.primaryAxisSizingMode='AUTO';
   await T(sm,'OVERZICHT','Label/Mono','brand/yellow-400');await T(sm,'RTM → 14 dagen','Heading/H3','neutral/white');
   for(const [a,b] of [['Shuttle parkeren','€ —'],['Extra’s','€ 0,00'],['Annuleren','Gratis tot 24 uur']]){const r=AL('HORIZONTAL',{primaryAxisAlignItems:'SPACE_BETWEEN',paddingTop:12,paddingBottom:12});add(sm,r);r.strokes=[W(0.12)];r.strokeTopWeight=0;r.strokeLeftWeight=0;r.strokeRightWeight=0;r.strokeBottomWeight=1;await T(r,a,'Body/Default',0.8,{hug:true});await T(r,b,'Body/Strong','neutral/white',{hug:true});}
   const tot=AL('HORIZONTAL',{primaryAxisAlignItems:'SPACE_BETWEEN',counterAxisAlignItems:'CENTER'});add(sm,tot);await T(tot,'Totaal','Heading/H4','neutral/white',{hug:true});await T(tot,'€ —','Data/Code','brand/yellow-400',{hug:true});
   add(sm,btn('Accent','L','Verder naar gegevens'));await T(sm,'Prijs wordt live berekend door de boekingsmodule.','Body/Small',0.6);
 }
 else if(t==='prices'){
   const s=SEC('white','Section / Extra services');
   await head(s,{h2:sec.h2,intro:['Boek een service bij je reservering of vraag het later aan via telefoon of WhatsApp.'],w:880});
   eqH(await grid(s,sec.items,3,24,async(it,_,row)=>{const c=card('neutral/white',32,14);add(row,c);c.appendChild(iconTile(it.icon));await T(c,it.s,'Heading/H4','neutral/ink');await T(c,it.x,'Body/Default','neutral/text');for(const m of it.more||[]) await T(c,short(m,180),'Body/Small','neutral/muted');for(const x of it.li) await check(c,'',x);
     spacer(c);
     const d=figma.createRectangle();d.resize(10,1);d.fills=[P('neutral/line')];add(c,d);
     await T(c,'PRIJS','Label/Mono','neutral/muted');await T(c,it.price||'Prijs op aanvraag','Heading/H4','brand/blue-600');
     c.appendChild(btn('Outline','M','Toevoegen aan reservering'));return c;}));
 }
 else if(t==='legal'){
   const s=SEC('white','Section / Tekst');s.paddingTop=80;
   const row=AL('HORIZONTAL',{itemSpacing:96});add(s,row);
   const toc=card('neutral/surface',28,12);row.appendChild(toc);toc.layoutSizingHorizontal='FIXED';toc.resize(340,toc.height);toc.primaryAxisSizingMode='AUTO';toc.strokes=[];
   await T(toc,'INHOUD','Label/Mono','brand/blue-600');
   const body=AL('VERTICAL',{itemSpacing:40});add(row,body);
   for(const a of sec.arts){ if(a.h) await T(toc,short(a.h,44),'Body/Small','neutral/text');
     const ar=AL('VERTICAL',{itemSpacing:12});add(body,ar); if(a.h) await T(ar,a.h,'Heading/H4','neutral/ink');
     for(const x of a.items){ if(x.startsWith('• ')){const r=AL('HORIZONTAL',{itemSpacing:12});add(ar,r);await T(r,'—','Body/Default','brand/blue-600',{hug:true});await T(r,x.slice(2),'Body/Default','neutral/text');} else await T(ar,x,'Body/Default','neutral/text'); } }
 }
 else if(t==='links'){
   const s=SEC('white','Section / Sitemap');
   const row=AL('HORIZONTAL',{itemSpacing:24});add(s,row);
   for(const g of sec.groups){const c=card('neutral/white',32,0);add(row,c);await T(c,g.h.toUpperCase(),'Label/Mono','brand/blue-600');const sp=AL('VERTICAL');sp.resize(10,12);c.appendChild(sp);
     for(const x of g.items){const r=AL('HORIZONTAL',{primaryAxisAlignItems:'SPACE_BETWEEN',counterAxisAlignItems:'CENTER',paddingTop:14,paddingBottom:14});add(c,r);r.strokes=[P('neutral/line')];r.strokeTopWeight=0;r.strokeLeftWeight=0;r.strokeRightWeight=0;r.strokeBottomWeight=1;await T(r,x,'Body/Default','neutral/ink',{hug:true});r.appendChild(icon('arrow-right','brand/blue-600',18));}}
   eqRow(row);
 }
}
add(root,ftrC.createInstance());
let note=null;
if(spec.flag){note=card('brand/yellow-100',28,10);note.name=`Notitie — ${spec.h1}`;page.appendChild(note);note.resize(360,note.height);note.primaryAxisSizingMode='AUTO';note.strokes=[];await T(note,'NOTITIE VOOR PARQ POINT','Label/Mono','neutral/ink');await T(note,spec.flag,'Body/Default','neutral/ink');note.x=root.x+1480;note.y=0;}
return {id:root.id,name:root.name,h:Math.round(root.height),note:note&&note.id,page:page.id};
