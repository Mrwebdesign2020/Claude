import math,sys,json
def build(s=80, dstroke=76, gap=48, r=52, R=100, dot_color='#000', body='#000', pad=0, small=False):
    W,H=470.0,660.0; C=(235.0,330.0)
    k=dstroke*math.sqrt(2)          # intercept difference for a 45deg band of perpendicular width dstroke
    # lines: y = x + c  (down-right)  |  y = -x + b (down-left)
    c_out=-s                          # V outer left: through (s,0)
    c_in=c_out+k                      # V inner left
    b_in=(W- s)+ (W-s - (W-s)) if False else None
    b_out=W-s                         # V outer right: y=-x+(W-s)
    b_in=(W-s)+k                      # V inner right (mirror of c_in)
    b_armlo=694.0                     # arm lower edge (keeps right-edge cut at y=224)
    b_armhi=b_armlo-k
    b_left=(W+H)-b_armlo-gap*math.sqrt(2)   # top shape left cut, so gap band = gap
    def circ_line_dl(b,pick):         # y=-x+b with circle
        # param x: (x-cx)^2+(-x+b-cy)^2=R^2
        cx,cy=C;A=2;Bq=-2*cx-2*(b-cy);Cq=cx*cx+(b-cy)**2-R*R
        dsc=Bq*Bq-4*A*Cq; xs=[(-Bq+sg*math.sqrt(dsc))/(2*A) for sg in (1,-1)]
        x=max(xs) if pick=='maxx' else min(xs); return (x,-x+b)
    def circ_line_dr(c,pick):
        cx,cy=C;A=2;Bq=-2*cx+2*(c-cy);Cq=cx*cx+(c-cy)**2-R*R
        dsc=Bq*Bq-4*A*Cq; xs=[(-Bq+sg*math.sqrt(dsc))/(2*A) for sg in (1,-1)]
        x=max(xs) if pick=='maxx' else min(xs); return (x,x+c)
    apex=((b_out-c_out)/2,(b_out+c_out)/2)
    Q1=circ_line_dl(b_armlo,'maxx'); Q2=circ_line_dl(b_armhi,'maxx')
    Q3=circ_line_dl(b_in,'maxx'); Q4=circ_line_dr(c_in,'minx')
    def sweep(P,Q):
        ax,ay=P[0]-C[0],P[1]-C[1];bx,by=Q[0]-C[0],Q[1]-C[1]; return 1 if ax*by-ay*bx>0 else 0
    pts=[('M',(0,0)),('L',(s,0)),('L',apex),('L',(W-s,0)),('L',(W,0)),('L',(W,-W+b_armlo)),('L',Q1),('A',Q2,sweep(Q1,Q2)),
         ('L',(W-s,-(W-s)+b_armhi)),('L',(W-s,-(W-s)+b_in)),('L',Q3),('A',Q4,sweep(Q3,Q4)),('L',(s,s+c_in)),('L',(s,-s+b_left)),('L',(0,b_left))]
    def fmt(p): return f'{p[0]+pad:.2f} {p[1]+pad:.2f}'
    def path(rot=False):
        out=[]
        for it in pts:
            p=it[1]
            if rot: p=(W-p[0],H-p[1])
            if it[0]=='A': out.append(f'A{R} {R} 0 0 {it[2]} {fmt(p)}')
            else: out.append(f'{it[0]}{fmt(p)}')
        return ''.join(out)+'Z'
    body_d=path()+path(True)
    return W+2*pad,H+2*pad,body_d,(C[0]+pad,C[1]+pad),r
def svg(fn,**kw):
    dot=kw.pop('dot','#000');body=kw.pop('body','#000');title=kw.pop('title','Mr. Webdesign beeldmerk')
    w,h,d,c,r=build(**kw)
    open(fn,'w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} {h:.0f}"><title>{title}</title><path fill="{body}" d="{d}"/><circle cx="{c[0]:.2f}" cy="{c[1]:.2f}" r="{r}" fill="{dot}"/></svg>')
if __name__=='__main__':
    svg('build/mark-v1.svg')
    svg('build/mark-small.svg',dstroke=84,gap=64,r=62,R=124)
    svg('build/mark-dot.svg',dot='#C94A28')
