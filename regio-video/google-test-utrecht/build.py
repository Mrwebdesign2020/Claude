import json, os, subprocess, re
from PIL import Image, ImageDraw, ImageFont, ImageFilter
D="/home/user/Claude/regio-video/google-test-utrecht"; S=D+"/src"; O="/tmp/claude-0/s/220402961104/scratchpad/gt/ov"
os.makedirs(O,exist_ok=True)
W,H=1080,1920; CX=500  # caption centre shifted left (right 15% safe zone)
BOLD="/usr/share/fonts/opentype/inter/Inter-Bold.otf"
BLACK="/usr/share/fonts/opentype/inter/InterDisplay-Black.otf"
if not os.path.exists(BLACK): BLACK="/usr/share/fonts/opentype/inter/Inter-Black.otf"
CREAM=(255,246,232,255); ORANGE=(232,98,52,255); TEAL=(14,74,78,255)
fix={"herf":"herfst","Kozijnbedrijven":"kozijnbedrijven","Kozijnbedrijf":"kozijnbedrijf","regio":"regio","binnen":"binnen"}
words=json.load(open(S+"/words.json"))
# text fixes
out=[]
i=0
while i<len(words):
    s,e,w=words[i]
    if w=="binnen" and i+1<len(words) and words[i+1][2].startswith("haalt"):
        out.append([s,words[i+1][1],"binnenhaalt"+words[i+1][2][5:]]); i+=2; continue
    w=w.replace("herf","herfst") if w=="herf" else w
    w=w.replace("Kozijnbedrijf","kozijnbedrijf")
    if w.lower().startswith("regio") and s>40: w="REGIO"
    out.append([s,e,w]); i+=1
words=out
# chunk into captions: max 3 words, break after punctuation
caps=[];cur=[]
for wd in words:
    cur.append(wd)
    if len(cur)>=3 or re.search(r"[.,?!]$",wd[2]):
        caps.append(cur);cur=[]
if cur: caps.append(cur)
def isnum(w): return bool(re.search(r"\d|euro|niks|REGIO",w))
def shadow_text(img,draw_fn):
    sh=Image.new("RGBA",img.size,(0,0,0,0)); draw_fn(ImageDraw.Draw(sh),(0,0,0,200),(0,6))
    sh=sh.filter(ImageFilter.GaussianBlur(7)); img.alpha_composite(sh); draw_fn(ImageDraw.Draw(img),None,(0,0))
fc=ImageFont.truetype(BOLD,74)
overlays=[]  # (png, start, end)
g=Image.new("RGBA",(W,H),(0,0,0,0)); gd=ImageDraw.Draw(g)
for y in range(H):
    a=0
    if y<1000: a=int(120*(1-y/1000)**1.2)
    if 1150<y<1500: a=max(a,int(90*(1-abs(y-1320)/180))) if abs(y-1320)<180 else a
    gd.line([(0,y),(W,y)],fill=(0,0,0,a))
g.save(O+"/grad.png"); overlays.append((O+"/grad.png",0.0,38.69))
for k,c in enumerate(caps):
    toks=[w[2].rstrip(".,!") for w in c]
    img=Image.new("RGBA",(W,H),(0,0,0,0))
    sp=fc.getlength(" "); widths=[fc.getlength(t) for t in toks]; tot=sum(widths)+sp*(len(toks)-1)
    def fn(d,col,off):
        x=CX-tot/2
        for t,wd in zip(toks,widths):
            d.text((x+off[0],1280+off[1]),t,font=fc,fill=col or (ORANGE if isnum(t) else CREAM),stroke_width=3,stroke_fill=col or (20,20,20,255))
            x+=wd+sp
    shadow_text(img,fn)
    p=f"{O}/cap{k:02d}.png"; img.save(p)
    end=caps[k+1][0][0] if k+1<len(caps) else 44.0
    end=min(end-0.07,c[-1][1]+0.6)
    overlays.append((p,c[0][0],end))
def big(name,lines,t0,t1,y=560,box=None):
    img=Image.new("RGBA",(W,H),(0,0,0,0)); d=ImageDraw.Draw(img)
    yy=y
    items=[]
    for txt,size,col in lines:
        f=ImageFont.truetype(BLACK,size); bb=d.textbbox((0,0),txt,font=f); items.append((txt,f,col,bb)); 
    if box:
        h=sum(b[3]-b[1] for *_,b in items)+40*(len(items)-1)+90; wmax=max(b[2]-b[0] for *_,b in items)+110
        sh=Image.new("RGBA",img.size,(0,0,0,0)); ImageDraw.Draw(sh).rounded_rectangle((CX-wmax/2,y-45+10,CX+wmax/2,y-45+h+10),40,fill=(0,0,0,140))
        img.alpha_composite(sh.filter(ImageFilter.GaussianBlur(14))); d=ImageDraw.Draw(img)
        d.rounded_rectangle((CX-wmax/2,y-45,CX+wmax/2,y-45+h),40,fill=box)
    for txt,f,col,bb in items:
        def fn(dd,cc,off,txt=txt,f=f,col=col,bb=bb,yy=yy):
            dd.text((CX-(bb[2]-bb[0])/2-bb[0]+off[0],yy-bb[1]+off[1]),txt,font=f,fill=cc or col)
        if box: fn(d,None,(0,0))
        else: shadow_text(img,fn)
        yy+=bb[3]-bb[1]+40
    p=f"{O}/{name}.png"; img.save(p); overlays.append((p,t0,t1))
# hook pill
big("hook",[("Kozijnbedrijf in Utrecht?",66,(20,20,20,255)),("Zo duur is 1 klik op Google",66,ORANGE)],0.0,3.6,y=300,box=(255,255,255,255))
big("n260",[("260×",230,CREAM),("per maand gezocht",62,CREAM)],1.6,5.6)
big("n400",[("± 400",230,ORANGE),("in de herfst",62,CREAM)],5.8,8.4)
big("n40",[("€40",270,ORANGE),("per klik",80,CREAM)],11.4,15.1)
big("nklant",[("Niet per klant.",96,CREAM),("Per klik.",130,ORANGE)],15.1,17.4)
big("weg",[("Klik… weg.",110,CREAM),("−€40",230,ORANGE)],18.6,21.9)
big("nul",[("€0",270,ORANGE),("per klik",80,CREAM)],24.6,29.6)
big("regio",[("1 kozijnbedrijf",92,CREAM),("per regio",92,ORANGE)],35.6,38.6)
# end card
big("end",[("Reageer",90,CREAM),("REGIO",200,ORANGE),("Gratis regio-check",60,CREAM),("mrwebdesign.nl",60,CREAM)],38.8,44.0,y=380)
json.dump(overlays,open(O+"/ov.json","w"))
print(len(overlays),"overlays")
