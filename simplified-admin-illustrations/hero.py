"""Hero stage (Figma node 42:311, 1376 x 660): the simplified product screen in a browser window over the teal block,
with the bulk-edit and shop-manager cards floating beside it. Rendered at 2x.
python3 hero.py [out.png] [--stages DIR] [--mobile OUT]   (--stages: frames for the drawn step-by-step GIF)
"""
import sys
from sa_kit import *

out = sys.argv[1] if len(sys.argv) > 1 and not sys.argv[1].startswith('--') else 'out/hero-stage@2x.png'
stages = sys.argv[sys.argv.index('--stages') + 1] if '--stages' in sys.argv else None
W, H = 1376, 660
s = Scaled(W, H, k=2, seed=3, keep_stages=bool(stages))
s.ui.field(CREAM, glow=(0, 0), glow_alpha=0.0, bokeh=None)
s.ui.tint = TEAL

# ------------------------------------------------------------------ teal block with a soft inner light
s.layer('block', z=1)
s.rrect(0, 200, W, H, 18, TEAL)
with s.ui.clip(0, 400, W * 2, H * 2, 36):
    for (cx, cy, r, a) in [(1180, 300, 420, 0.10), (180, 640, 360, 0.07)]:
        for i in range(14):
            s.circle(cx, cy, r * (1 - i / 14), WHITE, alpha=a / 14)
for (x, y, r) in [(70, 250, 5), (1300, 610, 7), (1250, 236, 3.5), (520, 636, 4)]:
    s.circle(x, y, r, WHITE, alpha=0.16)

# ------------------------------------------------------------------ browser window
WX, WY, WW, WH = 278, 0, 820, 610
BAR, SIDE = 48, 196
s.layer('window', z=10)
s.shadow(WX, WY, WX + WW, WY + WH, 16, 0, 40, 70, -20, TEAL, alpha=0.45)
s.shadow(WX, WY, WX + WW, WY + WH, 16, 0, 10, 24, -8, '#0a2428', alpha=0.22)
s.rrect(WX, WY, WX + WW, WY + WH, 16, '#000000', alpha=0.08, ring=1, inset=False)
s.rrect(WX, WY, WX + WW, WY + WH, 16, WHITE)
with s.ui.clip(WX * 2, WY * 2, (WX + WW) * 2, (WY + WH) * 2, 32):
    s.rrect(WX, WY, WX + WW, WY + BAR, 0, '#efede8')
    s.rrect(WX, WY + BAR - 1, WX + WW, WY + BAR, 0, LINE)
    s.rrect(WX, WY + BAR, WX + SIDE, WY + WH, 0, INK)
    s.rrect(WX + SIDE, WY + BAR, WX + WW, WY + WH, 0, CREAM)
s.lights(WX + 18, WY + BAR / 2, d=11, gap=7)
# url pill
s.rrect(WX + 300, WY + 12, WX + 590, WY + 36, 12, WHITE)
s.glyph('lock', WX + 316, WY + 24, 12, MUTED, sw=2.2)
s.text('yourstore.com/wp-admin', WX + 328, WY + 24, 12.5, GREY, 'regular', 'lm')
s.circle(WX + WW - 30, WY + 24, 12, TEAL)
s.text('NC', WX + WW - 30, WY + 24.5, 9.5, WHITE, 'bold', 'mm')

# sidebar
s.layer('menu', z=11)
MENU = [('Dashboard', 'home'), ('Orders', 'cart'), ('Products', 'box'), ('Customers', 'users'),
        ('Analytics', 'chart'), ('Settings', 'gear')]
for i, (lab, g) in enumerate(MENU):
    y = WY + BAR + 22 + i * 40
    on = lab == 'Products'
    if on:
        s.rrect(WX + 12, y, WX + SIDE - 12, y + 34, 8, TEAL)
    s.glyph(g, WX + 34, y + 17, 17, WHITE if on else '#8d9196', sw=1.9)
    s.text(lab, WX + 52, y + 17, 14, WHITE if on else '#c9cbcd', 'medium' if on else 'regular', 'lm')
s.layer('badge', z=11)
s.rrect(WX + 12, WY + WH - 70, WX + SIDE - 12, WY + WH - 18, 10, '#26262b')
s.text('SIMPLIFIED ADMIN', WX + 26, WY + WH - 52, 9.5, '#8d9196', 'medium', 'lm', spacing=1.2, family='mono')
s.circle(WX + 30, WY + WH - 33, 4, '#3ccf91')
s.text('Simple view on', WX + 40, WY + WH - 33, 12.5, '#e2e3e4', 'regular', 'lm')

# ------------------------------------------------------------------ the product card
CX0, CY0, CX1 = WX + SIDE + 32, WY + BAR + 26, WX + WW - 32
s.layer('card', z=12)
_clip = s.ui.clip(WX * 2, (WY + BAR) * 2, (WX + WW) * 2, (WY + WH) * 2, 32)
_clip.__enter__()
s.shadow(CX0, CY0, CX1, WY + WH + 40, 14, 0, 6, 18, -6, '#3a3020', alpha=0.10)
s.rrect(CX0, CY0, CX1, WY + WH + 40, 14, WHITE)
P0 = CX0 + 24
s.text('EDIT PRODUCT', P0, CY0 + 26, 10.5, MUTED, 'medium', 'lm', spacing=1.4, family='mono')
s.text('Linen shirt', P0, CY0 + 54, 22, INK, 'bold', 'lm')
s.rrect(CX0, CY0 + 80, CX1, CY0 + 81, 0, LINE)
# segmented control: Simple selected (final) and Standard selected (before the click)
SX1 = CX1 - 22
SX0 = SX1 - 178
for name, on in [('seg_simple', 0), ('seg_std', 1)]:
    s.layer(name, z=13)
    s.rrect(SX0, CY0 + 22, SX1, CY0 + 58, 10, '#f1efea')
    kx = SX0 + 4 + on * 88
    s.shadow(kx, CY0 + 26, kx + 86 - on * 2, CY0 + 54, 7, 0, 2, 5, 0, '#000000', alpha=0.25)
    s.rrect(kx, CY0 + 26, kx + 86 - on * 2, CY0 + 54, 7, INK)
    s.text('Simple', SX0 + 46, CY0 + 40, 13, GREY if on else WHITE, 'medium' if on else 'bold', 'mm')
    s.text('Standard', SX0 + 133, CY0 + 40, 13, WHITE if on else GREY, 'bold' if on else 'medium', 'mm')

# product photos: 4 colourways
s.layer('photos', z=13)
IY = CY0 + 100
TILE = 86
COLS = [('#f3ece0', '#e9dcc4'), ('#e9e9ea', '#232327'), (TEAL_L, TEAL), ('#e8eef0', '#9fb6bd')]
for i, (bg, body) in enumerate(COLS):
    x = P0 + i * (TILE + 12)
    s.rrect(x, IY, x + TILE, IY + TILE, 10, bg)
    shirt(s, x + TILE / 2, IY + TILE / 2 + 2, 62, body)
    if i == 0:
        s.rrect(x - 3, IY - 3, x + TILE + 3, IY + TILE + 3, 12, TEAL, ring=2)
xa = P0 + 4 * (TILE + 12)
s.rrect(xa, IY, xa + TILE * 0.62, IY + TILE, 10, WHITE)
s.rrect(xa, IY, xa + TILE * 0.62, IY + TILE, 10, '#cfcac0', ring=1.4)
s.glyph('plus' if 'plus' in P.GLYPHS else 'image', xa + TILE * 0.31, IY + TILE / 2, 20, MUTED, sw=1.8)

# fields
FW = (CX1 - 24 - P0 - 14) / 2


def field(x, y, label, value, w=FW, ring=None, extra=None):
    s.text(label, x, y, 12.5, GREY, 'medium', 'ls')
    s.rrect(x, y + 8, x + w, y + 46, 8, WHITE)
    s.rrect(x, y + 8, x + w, y + 46, 8, ring or '#ddd8cf', ring=2 if ring else 1.2)
    s.text(value, x + 13, y + 27, 15, INK, 'regular', 'lm')
    if extra: extra(x, y, w)


FY = IY + TILE + 36
s.layer('fields1', z=13)
field(P0, FY, 'Regular price', '€49')
field(P0 + FW + 14, FY, 'Sale price', '€39', ring=TEAL,
      extra=lambda x, y, w: s.chip(x + w - 10, y + 27, '−20%', TEAL, size=11.5, anchor='r', pad=8))
FY2 = FY + 72
s.layer('fields2', z=13)
field(P0, FY2, 'Stock', '124', extra=lambda x, y, w: (s.circle(x + w - 74, y + 27, 4, GREEN),
                                                      s.text('In stock', x + w - 64, y + 27, 12.5, GREEN, 'medium', 'lm')))
field(P0 + FW + 14, FY2, 'SKU', 'LS-001')

# colours and sizes
s.layer('chips', z=13)
CY = FY2 + 84
s.text('Colours and sizes', P0, CY, 12.5, GREY, 'medium', 'ls')
x = P0
for j, c in enumerate(['#e9dcc4', '#232327', TEAL, '#9fb6bd']):
    s.circle(x + 7 + j * 9, CY + 24, 7, WHITE)
    s.circle(x + 7 + j * 9, CY + 24, 5.5, c)
b = s.chip(x + 46, CY + 24, '6 colours', '#55595d', size=12.5, pad=10)
x = b.x1 + 8
b = s.chip(x, CY + 24, '5 sizes', '#55595d', size=12.5, pad=10)
x = b.x1 + 8
b = s.chip(x, CY + 24, '30 variations', TEAL, size=12.5, solid=True, pad=11)

# the hidden fields: what Simplified Admin trims away
HY = CY + 54
# (before the click: the standard screen shows them)
s.layer('std_extra', z=13)
field(P0, HY + 12, 'Tax class', 'Standard rate')
field(P0 + FW + 14, HY + 12, 'Shipping class', 'Parcel')
field(P0, HY + 84, 'Cross-sells', 'Search for a product…')
field(P0 + FW + 14, HY + 84, 'Upsells', 'Search for a product…')
s.layer('hidden', z=13)
s.rrect(P0, HY, CX1 - 24, HY + 44, 10, '#faf9f6')
s.rrect(P0, HY, CX1 - 24, HY + 44, 10, '#d6d1c7', ring=1.2)
s.glyph('eye', P0 + 22, HY + 22, 17, MUTED, sw=1.8)
s.text('18 more fields hidden', P0 + 40, HY + 22, 13.5, GREY, 'medium', 'lm')
s.text('Tax class, shipping class, cross-sells…', P0 + 196, HY + 22, 12.5, '#b3b1ab', 'regular', 'lm')
s.text('Show all', CX1 - 40, HY + 22, 13, TEAL, 'bold', 'rm')
# save row
s.layer('save', z=13)
BY = HY + 62
s.shadow(P0, BY, P0 + 104, BY + 36, 10, 0, 4, 10, -2, TEAL, alpha=0.5)
s.rrect(P0, BY, P0 + 104, BY + 36, 10, TEAL)
s.text('Update', P0 + 52, BY + 18, 14, WHITE, 'bold', 'mm')
check_badge(s, P0 + 126, BY + 18, 7)
s.text('Saved to WooCommerce · just now', P0 + 140, BY + 18, 12.5, GREY, 'regular', 'lm')
_clip.__exit__(None, None, None)

# ------------------------------------------------------------------ floating card: shop manager view (right)
RX, RY, RW, RH = 1062, 262, 262, 156
s.layer('fc_right', z=30)
s.card(RX, RY, RW, RH, r=16, tint=TEAL)
s.text('SHOP MANAGER VIEW', RX + 22, RY + 28, 10, MUTED, 'medium', 'lm', spacing=1.4, family='mono')
s.text('Simple view', RX + 22, RY + 62, 19, INK, 'bold', 'lm')
toggle(s, RX + RW - 66, RY + 62, True, w=44, h=24)
s.text('6', RX + 22, RY + 100, 15, INK, 'bold', 'lm')
s.text('of 24 fields shown', RX + 34, RY + 100, 14, GREY, 'regular', 'lm')
for i in range(24):
    cx = RX + 22 + 3.5 + i * 9.4
    s.rrect(cx - 3.5, RY + 122, cx + 3.5, RY + 134, 3.5, TEAL if i < 6 else '#e4e1db')

# ------------------------------------------------------------------ floating card: bulk edit (left)
LX, LY, LW, LH = 104, 316, 274, 214
s.layer('fc_left', z=30)
s.card(LX, LY, LW, LH, r=16, tint=TEAL)
s.tile(LX + 20, LY + 18, 28, TEAL, 'edit', radius=8, glyph_size=16, sw=2.3, shadow=False)
s.text('BULK EDIT', LX + 58, LY + 26, 10, INK, 'bold', 'lm', spacing=1.4, family='mono')
s.text('30 variations', LX + 58, LY + 41, 12, GREY, 'regular', 'lm')
s.chip(LX + LW - 18, LY + 32, '12 selected', TEAL, size=11, anchor='r', pad=8)
wv = s.text('€49', LX + 20, LY + 92, 30, '#b5b2ab', 'regular', 'ls')
s.rrect(LX + 18, LY + 81, LX + 22 + wv, LY + 83, 1, '#b5b2ab')
s.glyph('arrow', LX + 46 + wv, LY + 82, 20, INK, sw=2.2)
s.marker(LX + 66 + wv, LX + 66 + wv + 58, LY + 92, 12, '#bfe3df', alpha=0.9, drop=5)
s.text('€39', LX + 66 + wv, LY + 92, 30, INK, 'bold', 'ls')
# mini variation rows
for i, (c, sz, on) in enumerate([('#e9dcc4', 'S', True), ('#232327', 'M', True), (TEAL, 'L', False)]):
    y = LY + 110 + i * 23
    s.rrect(LX + 20, y + 3, LX + 32, y + 15, 3.5, TEAL if on else WHITE)
    if on: s.glyph('check', LX + 26, y + 9, 10, WHITE, sw=3.6)
    else: s.rrect(LX + 20, y + 3, LX + 32, y + 15, 3.5, '#cfcac0', ring=1.2)
    s.circle(LX + 46, y + 9, 5, c)
    s.text(f'Linen shirt · {sz}', LX + 58, y + 9, 12, INK if on else MUTED, 'regular', 'lm')
    s.text('€39' if on else '€49', LX + LW - 20, y + 9, 12, TEAL if on else MUTED, 'bold' if on else 'regular', 'rm')
s.rrect(LX + 20, LY + LH - 30, LX + LW - 20, LY + LH - 29, 0, LINE)
check_badge(s, LX + 28, LY + LH - 14, 7)
s.text('Preview before you save', LX + 42, LY + LH - 14, 12.5, GREY, 'regular', 'lm')

# ------------------------------------------------------------------ cursor clicking "Simple"
s.layer('cursor', z=40)
cursor(s, SX0 + 60, CY0 + 44, 1.0)
s.end()

# ------------------------------------------------------------------ the drawn step-by-step sequence
K = s.k
ALL = list(s.ui.layers)
ease_out = lambda u: 1 - (1 - u) ** 3
ease_back = lambda u: 1 + 2.4 * (u - 1) ** 3 + 1.4 * (u - 1) ** 2
ease_io = lambda u: 3 * u * u - 2 * u ** 3
REST = dict(dx=0.0, dy=0.0, scale=1.0, alpha=1.0, reveal=1.0)


def move(names, frm=REST, to=REST, n=5, tag='', ease=ease_out, origin=None):
    names = [names] if isinstance(names, str) else names
    for nm in names: s.ui.show(nm)
    for i in range(1, n + 1):
        u = ease(i / n)
        p = {q: frm.get(q, REST[q]) + (to.get(q, REST[q]) - frm.get(q, REST[q])) * u for q in REST}
        p['alpha'] = min(1.0, max(0.0, p['alpha']))
        for nm in names: s.ui.pose(nm, origin=origin, **p)
        s.ui.stage(tag if i == n else f'mv_{tag}{i}')


def px(*v): return tuple(x * K for x in v)


if stages:
    for nm in ALL: s.ui.hide(nm)
    s.ui.stage('blank')
    move('block', dict(dy=70 * K, alpha=0.0), n=6, tag='block')
    move('window', dict(dy=90 * K, scale=0.95, alpha=0.0), n=7, tag='window', ease=ease_back,
         origin=px(WX + WW / 2, WY + WH / 2))
    move('menu', dict(reveal=0.0), n=5, tag='menu', ease=ease_io)
    move(['card', 'seg_std'], dict(dy=24 * K, alpha=0.0), n=5, tag='card')
    move('photos', dict(reveal=0.0), n=5, tag='photos', ease=ease_io)
    for nm in ['fields1', 'fields2', 'chips', 'std_extra']:
        move(nm, dict(reveal=0.0), n=4, tag=nm, ease=ease_io)
    s.ui.stage('hold_standard')
    # the cursor comes in and clicks "Simple"
    move('cursor', dict(dx=360 * K, dy=420 * K, alpha=1.0), n=9, tag='cursor', ease=ease_io)
    s.ui.pose('cursor', scale=0.86, origin=px(SX0 + 60, CY0 + 44)); s.ui.hide('seg_std'); s.ui.show('seg_simple')
    s.ui.stage('click')
    s.ui.pose('cursor')
    # the extra fields fold away into one line
    move('std_extra', REST, dict(dy=-26 * K, alpha=0.0), n=4, tag='fold', ease=ease_io)
    s.ui.hide('std_extra')
    move('hidden', dict(dy=-16 * K, alpha=0.0, scale=0.97), n=5, tag='hidden', ease=ease_back,
         origin=px((P0 + CX1) / 2, HY + 22))
    move(['save', 'badge'], dict(dy=18 * K, alpha=0.0), n=4, tag='save')
    move('fc_right', dict(dx=140 * K, alpha=0.0), n=7, tag='fc_right', ease=ease_back)
    move('fc_left', dict(dx=-140 * K, alpha=0.0), n=7, tag='fc_left', ease=ease_back)

for nm in ALL: s.ui.pose(nm)
for nm in ALL: s.ui.show(nm)
s.ui.hide('seg_std', 'std_extra')
s.save(out, stages_dir=stages)

# ------------------------------------------------------------------ mobile crop (Homepage (mobile) › Stage crop, 350 x 343)
if '--mobile' in sys.argv:
    mout = sys.argv[sys.argv.index('--mobile') + 1]
    s.ui.pose('fc_right', dx=(812 - RX) * K, dy=(440 - RY) * K)
    s.ui.hide('fc_left', 'cursor')
    X0, Y0, CW = 404, 0, 706                        # crop window in desktop units (706 x 692 -> 350 x 343)
    img = s.ui.composite().crop((X0 * K, Y0 * K, (X0 + CW) * K, (Y0 + round(CW * 343 / 350)) * K))
    from PIL import Image
    img.resize((1050, 1029), Image.LANCZOS).save(mout)
    print('saved', mout)
print('saved', out)
