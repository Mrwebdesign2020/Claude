import json
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
K='/home/user/Claude/logo/kit/'
TEAL='#0B5C63'; INK='#16181D'; BLUSH='#FFE3DD'; WHITE='#FFFFFF'; MUTED='#5B6670'
def r2(v): return f'{v:g}' if v==int(v) else f'{v:.2f}'.rstrip('0').rstrip('.')
def symbol_d(sh=32, R=48, x0=24, s=208):
    y0=x0; r=sh/2; t=(s-2*sh)/3; y1=y0+t; y2=y0+2*t+sh
    xin=x0+t; f=r2
    tile=(f'M{f(x0+R)} {f(y0)}H{f(x0+s-R)}A{R} {R} 0 0 1 {f(x0+s)} {f(y0+R)}V{f(y0+s-R)}A{R} {R} 0 0 1 {f(x0+s-R)} {f(y0+s)}'
          f'H{f(x0+R)}A{R} {R} 0 0 1 {f(x0)} {f(y0+s-R)}V{f(y0+R)}A{R} {R} 0 0 1 {f(x0+R)} {f(y0)}Z')
    s1=f'M{f(x0+s)} {f(y1)}H{f(xin+r)}A{r2(r)} {r2(r)} 0 0 0 {f(xin+r)} {f(y1+sh)}H{f(x0+s)}Z'
    s2=f'M{f(x0)} {f(y2)}H{f(x0+s-t-r)}A{r2(r)} {r2(r)} 0 0 1 {f(x0+s-t-r)} {f(y2+sh)}H{f(x0)}Z'
    return tile+s1+s2
def svg(w,h,body,title,vb=None):
    vb=vb or f'0 0 {w} {h}'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}" width="{w}" height="{h}" role="img"><title>{title}</title>{body}</svg>\n'
def sym(fill, **kw): return f'<path fill="{fill}" fill-rule="evenodd" d="{symbol_d(**kw)}"/>'
def W(name, s): open(K+name,'w').write(s)
T='Simplified Admin for WooCommerce'
# --- symbol masters
W('masters/symbol-teal.svg', svg(256,256,sym(TEAL),T))
W('masters/symbol-black.svg', svg(256,256,sym('#000'),T))
W('masters/symbol-ink.svg', svg(256,256,sym(INK),T))
# reversed: white tile on dark -> widen slots slightly (irradiation)
W('masters/symbol-white.svg', svg(256,256,sym(WHITE, sh=34),T))
# small-size cut (<=24px): wider slots, softer tile radius scaled
W('masters/symbol-small-black.svg', svg(256,256,sym('#000', sh=40, R=44),T+' (small)'))
W('masters/symbol-small-teal.svg', svg(256,256,sym(TEAL, sh=40, R=44),T+' (small)'))
# --- text
SEMI='/usr/share/fonts/opentype/inter/InterDisplay-SemiBold.otf'; MED='/usr/share/fonts/opentype/inter/InterDisplay-Medium.otf'
FONTS={}
def tp(ff,text,size,x,y,track=0):
    if ff not in FONTS: FONTS[ff]=TTFont(ff)
    font=FONTS[ff]; gs=font.getGlyphSet(); cmap=font.getBestCmap(); sc=size/font['head'].unitsPerEm
    ds=[]; cx=x
    hm=font['hmtx']
    for ch in text:
        g=cmap[ord(ch)]; pen=SVGPathPen(gs, ntos=lambda v: f'{v:.1f}'.rstrip('0').rstrip('.'))
        gs[g].draw(TransformPen(pen,(sc,0,0,-sc,cx,y))); ds.append(pen.getCommands()); cx+=gs[g].width*sc+track
    return ''.join(d for d in ds if d), cx
def width(ff,text,size,track=0): return tp(ff,text,size,0,0,track)[1]
def lockups(name_col, desc_col, sym_fill, sym_kw, suffix):
    # horizontal: symbol 256 unit tile occupies 24..232 -> visible 208. Text cap aligned to tile.
    s=0.75; tx=208*s+40  # symbol visible from 0
    sy=(256-256*s)/2
    g=f'<g transform="translate({r2(-24*s)} {r2(sy)}) scale({s})">{sym(sym_fill,**sym_kw)}</g>'
    d1,e1=tp(SEMI,'Simplified Admin',72,tx,126,-1.2)
    d2,e2=tp(MED,'for WooCommerce',40,tx+3,186,0)
    Wd=int(max(e1,e2)+4)
    W(f'masters/lockup-horizontal-{suffix}.svg', svg(Wd,256,g+f'<path fill="{name_col}" d="{d1}"/><path fill="{desc_col}" d="{d2}"/>',T))
    # stacked
    w1=width(SEMI,'Simplified Admin',72,-1.2); w2=width(MED,'for WooCommerce',40)
    Ws=int(max(w1,w2)+8); ss=0.6; symw=208*ss
    g2=f'<g transform="translate({r2(Ws/2-128*ss)} {r2(-24*ss)}) scale({ss})">{sym(sym_fill,**sym_kw)}</g>'
    d1,_=tp(SEMI,'Simplified Admin',72,(Ws-w1)/2,symw+40+54,-1.2)
    d2,_=tp(MED,'for WooCommerce',40,(Ws-w2)/2,symw+40+54+54,0)
    Hs=int(symw+40+54+54+14)
    W(f'masters/lockup-stacked-{suffix}.svg', svg(Ws,Hs,g2+f'<path fill="{name_col}" d="{d1}"/><path fill="{desc_col}" d="{d2}"/>',T))
    # wordmark only
    d1,e1=tp(SEMI,'Simplified Admin',72,0,70,-1.2); d2,e2=tp(MED,'for WooCommerce',40,3,130,0)
    W(f'masters/wordmark-{suffix}.svg', svg(int(max(e1,e2)+4),142,f'<path fill="{name_col}" d="{d1}"/><path fill="{desc_col}" d="{d2}"/>',T))
lockups(INK, MUTED, TEAL, {}, 'colour')
lockups('#000', '#000', '#000', {}, 'black')
lockups(WHITE, WHITE, WHITE, {'sh':34}, 'white')
# --- WP admin menu icon (20x20, single fill, small cut, tile fills box)
W('icons/wp-menu-icon.svg', f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="24 24 208 208" width="20" height="20"><path fill="black" fill-rule="evenodd" d="{symbol_d(sh=40,R=44)}"/></svg>\n')
# --- app icon / favicon source: white small S on teal square
def app(bgR, sh, name):
    body=f'<rect width="256" height="256" rx="{bgR}" fill="{TEAL}"/><g transform="translate(128 128) scale(0.62) translate(-128 -128)">{sym(WHITE, sh=sh)}</g>'
    W(name, svg(256,256,body,T))
app(56,34,'icons/app-icon.svg')
# favicon: the tile itself in teal, small cut, full bleed
W('icons/favicon.svg', svg(32,32,sym(TEAL, sh=40, R=44),T, vb='24 24 208 208'))
json.dump({'teal':TEAL,'ink':INK,'blush':BLUSH,'muted':MUTED}, open(K+'palette.json','w'), indent=1)
print('ok')
# --- WordPress.org banner (1544x500 / 772x250) and icons
import re
hz=open(K+'masters/lockup-horizontal-white.svg').read()
vbw=int(re.search(r'viewBox="0 0 (\d+) 256"',hz).group(1)); inner=re.search(r'</title>(.*)</svg>',hz,re.S).group(1)
# pattern: echo of the three folded rows, large, faint, bleeding off the right edge
pat=f'<g opacity="0.10" transform="translate(1060 -170) scale(3.4)">{sym(WHITE)}</g>'
sc=1.25
banner=(f'<rect width="1544" height="500" fill="{TEAL}"/>{pat}'
        f'<g transform="translate(96 {250-128*sc}) scale({sc})">{inner}</g>')
W('wporg/banner-1544x500.svg', svg(1544,500,banner,T))
W('wporg/icon.svg', open(K+'icons/app-icon.svg').read().replace('rx="56"','rx="0"'))
print('ok2')
