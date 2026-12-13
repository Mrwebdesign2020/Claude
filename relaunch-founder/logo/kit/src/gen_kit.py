"""Relaunch logo kit generator: symbol, small cut, wordmark outlines, lockups, colour variants.
python3 gen_kit.py  -> writes ../*.svg"""
import os
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.transformPen import TransformPen

OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
INK, GREEN, BRIGHT, WHITE = '#14171F', '#0B7A5E', '#34C79A', '#FFFFFF'
FONT = '/usr/share/fonts/opentype/inter/InterDisplay-Bold.otf'

def halves(r=100, g=20, s=18, cx=128, cy=128):
    """Shift: a circle cut horizontally, top half moved right by s, bottom half left by s, gap g."""
    yt, yb = cy - g / 2, cy + g / 2
    top = f'M{cx+s-r:g} {yt:g} A{r:g} {r:g} 0 0 1 {cx+s+r:g} {yt:g} Z'
    bot = f'M{cx-s-r:g} {yb:g} A{r:g} {r:g} 0 0 0 {cx-s+r:g} {yb:g} Z'
    return top, bot

VARIANTS = {               # name: (geometry kwargs, top colour, bottom colour)
    'full':      ({}, GREEN, INK),
    'ink':       ({}, INK, INK),
    'green':     ({}, GREEN, GREEN),
    'reversed':  (dict(r=98.6, g=22), BRIGHT, WHITE),   # thinner: light shapes on dark read heavier
    'white':     (dict(r=98.6, g=22), WHITE, WHITE),
}
SMALL = dict(r=98, g=36, s=22)   # small-size cut: wider gap and offset survive 16 px

def svg(body, w, h, title='Relaunch'):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:g} {h:g}" width="{w:g}" height="{h:g}">'
            f'<title>{title}</title>{body}</svg>\n')

def symbol_body(geo, ct, cb, dx=0, dy=0, k=1.0):
    t, b = halves(**geo)
    tr = f' transform="translate({dx:g} {dy:g}) scale({k:g})"' if (dx or dy or k != 1) else ''
    return f'<g{tr}><path fill="{ct}" d="{t}"/><path fill="{cb}" d="{b}"/></g>'

# ---------- wordmark: Inter Display Bold "relaunch", outlined, tracking -2 %
font = TTFont(FONT)
gs, cmap, upm = font.getGlyphSet(), font.getBestCmap(), font['head'].unitsPerEm
hmtx = font['hmtx']
def wordmark(text='relaunch', track=-0.02):
    pen = SVGPathPen(gs); x = 0; bp = BoundsPen(gs)
    for ch in text:
        gn = cmap[ord(ch)]
        # flip y (font units are y-up)
        gs[gn].draw(TransformPen(pen, (1, 0, 0, -1, x, 0)))
        gs[gn].draw(TransformPen(bp, (1, 0, 0, -1, x, 0)))
        x += hmtx[gn][0] + track * upm
    return pen.getCommands(), bp.bounds   # bounds in y-down font units
WM_D, (wx0, wy0, wx1, wy1) = wordmark()

def wordmark_body(colour, x, y_base, height):
    """place outlined wordmark so its ascender-to-baseline height == height, baseline at y_base"""
    k = height / (0 - wy0)            # wy0 is negative (top of 'l'); baseline at 0
    return (f'<path fill="{colour}" transform="translate({x - wx0*k:g} {y_base:g}) scale({k:.6f})" d="{WM_D}"/>',
            (wx1 - wx0) * k)

# symbol drawn extent at r=100,g=20,s=18: x 10..246, y 28..228 (height 200+20=220)
SYM_X0, SYM_Y0, SYM_W, SYM_H = 10, 18, 236, 220
H = SYM_H                       # lockup reference height = drawn symbol height
CLEAR = 100                     # clear space = height of one half (r)

def write(name, content):
    with open(os.path.join(OUT, name), 'w') as f: f.write(content)

for v, (geo, ct, cb) in VARIANTS.items():
    write(f'relaunch-symbol-{v}.svg', svg(symbol_body(geo, ct, cb), 256, 256))
    write(f'relaunch-symbol-small-{v}.svg', svg(symbol_body(SMALL, ct, cb), 256, 256))
    wcol = {'full': INK, 'ink': INK, 'green': GREEN, 'reversed': WHITE, 'white': WHITE}[v]
    # horizontal lockup: wordmark height 0.56 H, baseline aligned to bottom of cut line + optical
    wh = 0.50 * H; gap = 0.34 * H
    sym = symbol_body(geo, ct, cb, dx=-SYM_X0, dy=-SYM_Y0)
    base = 0.5 * H + 0.5 * wh + 4          # centre word on the cut, slight optical drop
    wb, ww = wordmark_body(wcol, SYM_W + gap, base, wh)
    write(f'relaunch-horizontal-{v}.svg', svg(sym + wb, SYM_W + gap + ww, H))
    # stacked lockup
    wh2 = 0.25 * H; gap2 = 0.22 * H
    _, ww2 = wordmark_body(wcol, 0, 0, wh2)
    W2 = max(SYM_W, ww2)
    sym2 = symbol_body(geo, ct, cb, dx=(W2 - SYM_W) / 2 - SYM_X0, dy=-SYM_Y0)
    wb2, _ = wordmark_body(wcol, (W2 - ww2) / 2, H + gap2 + wh2, wh2)
    write(f'relaunch-stacked-{v}.svg', svg(sym2 + wb2, W2, H + gap2 + wh2))
    # wordmark only
    wb3, ww3 = wordmark_body(wcol, 0, 132, 132)
    write(f'relaunch-wordmark-{v}.svg', svg(wb3, ww3, 132))

# app icon: two-tone small cut on an ink tile
tile = f'<rect width="512" height="512" rx="112" fill="{INK}"/>'
write('relaunch-app-icon.svg', svg(tile + symbol_body(SMALL, BRIGHT, WHITE, dx=256 - 128*1.18, dy=256 - 128*1.18 - 5, k=1.18), 512, 512))
print('ok')
