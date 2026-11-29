import uharfbuzz as hb
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
import io
_cache={}
def load(path):
    if path not in _cache:
        t=TTFont(path); buf=io.BytesIO(); t.flavor=None; t.save(buf); data=buf.getvalue()
        face=hb.Face(data); font=hb.Font(face)
        _cache[path]=(t,font)
    return _cache[path]
def text_path(path,text,size,x=0,y=0,tracking=0):
    """returns (d, width) – baseline at y, tracking in em/1000"""
    t,font=load(path); upem=t['head'].unitsPerEm; sc=size/upem
    buf=hb.Buffer(); buf.add_str(text); buf.guess_segment_properties()
    hb.shape(font,buf,{"kern":True,"liga":False})
    gs=t.getGlyphSet(); order=t.getGlyphOrder()
    pen=SVGPathPen(gs); cx=0
    for info,pos in zip(buf.glyph_infos,buf.glyph_positions):
        name=order[info.codepoint]
        tp=TransformPen(pen,(sc,0,0,-sc,x+(cx+pos.x_offset)*sc,y-pos.y_offset*sc))
        gs[name].draw(tp)
        cx+=pos.x_advance+tracking*upem/1000
    w=(cx-tracking*upem/1000)*sc
    return pen.getCommands(),w
def cap_height(path,size):
    t,_=load(path); return t['OS/2'].sCapHeight*size/t['head'].unitsPerEm
