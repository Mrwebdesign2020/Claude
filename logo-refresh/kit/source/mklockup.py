import sys
sys.path.insert(0,'.')
from mkmark import build
from text2path import text_path,cap_height
B='fonts/neuemontreal-bold-webfont.woff2'; R='fonts/neuemontreal-regular-webfont.woff2'
TEAL='#0D3B3B'; CREAM='#F5F3EB'; TERRA='#C94A28'
W,H,MD,C,r=build()
def mark_g(x,y,scale,body,dot):
    return f'<g transform="translate({x:.2f} {y:.2f}) scale({scale:.5f})"><path fill="{body}" d="{MD}"/><circle cx="{C[0]}" cy="{C[1]}" r="{r}" fill="{dot}"/></g>'
def wordmark(size,tracking=-10):
    return text_path(B,'MR. WEBDESIGN',size,0,0,tracking)
def fit_desc(target_w,text='Websites die aanvragen opleveren',tracking=0):
    lo,hi=10,400
    for _ in range(40):
        mid=(lo+hi)/2; _,w=text_path(R,text,mid,0,0,tracking)
        lo,hi=(mid,hi) if w<target_w else (lo,mid)
    return lo
def horizontal(fn,body,dot,word,desc,bg=None,descriptor=True):
    Hm=660.0
    cap=0.27*Hm; size=cap/cap_height(B,1)
    d,ww=wordmark(size)
    gap=0.25*Hm
    if descriptor:
        dsz=fit_desc(ww); dd,dw=text_path(R,'Websites die aanvragen opleveren',dsz,0,0)
        dcap=cap_height(R,dsz); lead=0.11*Hm
        block=cap+lead+dsz*0.72
        top=(Hm-block)/2
        base1=top+cap; base2=base1+lead+dcap
    else:
        base1=(Hm+cap)/2
    tx=W+gap
    parts=[mark_g(0,0,1,body,dot)]
    d1,_=text_path(B,'MR. WEBDESIGN',size,tx,base1,-10)
    parts.append(f'<path fill="{word}" d="{d1}"/>')
    if descriptor:
        d2,_=text_path(R,'Websites die aanvragen opleveren',dsz,tx,base2,0)
        parts.append(f'<path fill="{desc}" d="{d2}"/>')
    tw=tx+ww
    bgr=f'<rect width="{tw:.0f}" height="{Hm:.0f}" fill="{bg}"/>' if bg else ''
    open(fn,'w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {tw:.0f} {Hm:.0f}"><title>Mr. Webdesign</title>{bgr}{"".join(parts)}</svg>')
def stacked(fn,body,dot,word,desc,bg=None):
    Hm=660.0; cap=0.2*Hm; size=cap/cap_height(B,1)
    _,ww=wordmark(size); dsz=fit_desc(ww); dcap=cap_height(R,dsz)
    tw=max(ww,W); mx=(tw-W)/2
    b1=Hm+0.22*Hm+cap; b2=b1+0.09*Hm+dcap; th=b2+dsz*0.25
    d1,_=text_path(B,'MR. WEBDESIGN',size,(tw-ww)/2,b1,-10)
    d2,dw=text_path(R,'Websites die aanvragen opleveren',dsz,(tw-ww)/2,b2,0)
    bgr=f'<rect width="{tw:.0f}" height="{th:.0f}" fill="{bg}"/>' if bg else ''
    open(fn,'w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {tw:.0f} {th:.0f}"><title>Mr. Webdesign</title>{bgr}{mark_g(mx,0,1,body,dot)}<path fill="{word}" d="{d1}"/><path fill="{desc}" d="{d2}"/></svg>')
if __name__=='__main__':
    horizontal('build/lockup-h-dark.svg',CREAM,TERRA,CREAM,'#B9C9C3')
    horizontal('build/lockup-h-light.svg',TEAL,TERRA,TEAL,'#4E6B66')
    horizontal('build/lockup-h-black.svg','#000','#000','#000','#000')
    horizontal('build/lockup-h-dark-bg.svg',CREAM,TERRA,CREAM,'#B9C9C3',bg=TEAL)
    horizontal('build/lockup-h-nodesc-dark-bg.svg',CREAM,TERRA,CREAM,CREAM,bg=TEAL,descriptor=False)
    stacked('build/lockup-v-dark-bg.svg',CREAM,TERRA,CREAM,'#B9C9C3',bg=TEAL)
    stacked('build/lockup-v-black.svg','#000','#000','#000','#000')
