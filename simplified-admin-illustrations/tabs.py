"""Feature-tab panels (Figma 'Feature tabs (interactive)', illustration panel 500 x 512): Simple view, Variations,
White label. Rendered at 2x.
python3 tabs.py [outdir]
"""
import sys, os
from sa_kit import *

OUT = sys.argv[1] if len(sys.argv) > 1 else 'out'
W, H = 500, 512


def panel(bg, seed, glow=0.45, w=W, h=H):
    s = Scaled(w, h, k=2, seed=seed)
    s.ui.field(bg, glow=(-200, -260), glow_size=(w + 260, h + 130), glow_alpha=glow, bokeh=None)
    s.ui.tint = '#7a4a3a' if bg == PINK else TEAL
    return s


def finish(s, cw, ch, name):
    """centre the 500 x 512 drawing on a cw x ch canvas, then save"""
    dx, dy = (cw - W) / 2 * s.k, (ch - H) / 2 * s.k
    for nm in list(s.ui.layers): s.ui.pose(nm, dx=dx, dy=dy)
    s.save(f'{OUT}/{name}@2x.png')


# ====================================================================== 1. Simple view
def simple_view(cw=W, ch=H, bg=PINK, name='tab-simple-view'):
    s = panel(bg, 11, w=cw, h=ch)
    s.ui.tint = '#c46a55' if bg == PINK else TEAL
    # the standard screen behind: 24 fields, faded
    s.layer('ghost', z=5)
    GX0, GY0, GX1, GY1 = 150, 34, 470, 400
    s.card(GX0, GY0, GX1 - GX0, GY1 - GY0, r=14)
    s.text('STANDARD · 24 FIELDS', GX0 + 20, GY0 + 24, 9.5, MUTED, 'medium', 'lm', spacing=1.3, family='mono')
    y = GY0 + 46
    rng = np.random.default_rng(4)
    while y < GY1 - 20:
        for c in range(2):
            x = GX0 + 20 + c * 145
            s.rrect(x, y, x + 40 + rng.random() * 40, y + 6, 3, '#e6e2dc')
            s.rrect(x, y + 12, x + 130, y + 30, 5, '#f4f2ee')
        y += 42
    # the simple screen in front
    s.layer('card', z=10)
    X0, Y0, X1, Y1 = 34, 70, 370, 444
    s.card(X0, Y0, X1 - X0, Y1 - Y0, r=16)
    s.glyph('menu' if 'menu' in P.GLYPHS else 'more', X0 + 26, Y0 + 30, 16, INK, sw=2)
    s.text('Edit product', X0 + 46, Y0 + 30, 14.5, INK, 'medium', 'lm')
    s.circle(X1 - 30, Y0 + 30, 12, TEAL)
    s.text('NC', X1 - 30, Y0 + 30.5, 9.5, WHITE, 'bold', 'mm')
    s.rrect(X0, Y0 + 58, X1, Y0 + 59, 0, INK)
    s.tile(X0 + 22, Y0 + 76, 34, INK, 'layers', radius=8, glyph_size=20, sw=1.8, shadow=False)
    s.text('Linen shirt', X0 + 68, Y0 + 93, 18, INK, 'medium', 'lm')
    s.chip(X1 - 22, Y0 + 93, 'Simple', TEAL, size=11, solid=True, anchor='r', pad=9)
    ROWS = [('Price', '€39.00', 'SAVED'), ('Stock', '24 IN STOCK', 'TRACKED'),
            ('Category', 'SHIRTS', 'SET'), ('Visibility', 'SHOP AND SEARCH', 'LIVE')]
    for i, (lab, val, tag) in enumerate(ROWS):
        y = Y0 + 124 + i * 60
        s.text(lab, X0 + 22, y + 14, 13.5, INK, 'regular', 'lm')
        s.text(val, X0 + 22, y + 34, 11.5, INK, 'medium', 'lm', spacing=0.6, family='mono')
        b = s.chip(X1 - 22, y + 24, tag, GREEN, size=9.5, anchor='r', pad=8, family='mono')
        check_badge(s, b.x0 - 14, y + 24, 7)
        if i < 3: s.rrect(X0 + 22, y + 52, X1 - 22, y + 53, 0, LINE)
    # per-user toggle, floating
    s.layer('user', z=20)
    UX, UY = 226, 418
    s.card(UX, UY, 240, 62, r=14)
    s.circle(UX + 30, UY + 31, 16, '#f6d7cf')
    s.glyph('user', UX + 30, UY + 31, 18, '#b2523d', sw=2)
    s.text('Shop manager', UX + 54, UY + 23, 12.5, INK, 'bold', 'lm')
    s.text('6 of 24 fields', UX + 54, UY + 41, 11.5, GREY, 'regular', 'lm')
    toggle(s, UX + 240 - 58, UY + 31, True, w=40, h=22)
    # 24 -> 6 pill
    s.layer('pill', z=20)
    PX = 330
    s.card(PX, 14, 138, 40, r=20)
    s.text('24', PX + 18, 34, 14, MUTED, 'bold', 'lm')
    s.rrect(PX + 16, 34, PX + 38, 35.5, 1, MUTED)
    s.glyph('arrow', PX + 51, 34, 15, INK, sw=2.4)
    s.text('6 fields', PX + 64, 34, 14, TEAL, 'bold', 'lm')
    s.end()
    finish(s, cw, ch, name)


# ====================================================================== 2. Variations
def variations(cw=W, ch=H, bg='#e3f0f0', fname='tab-variations'):
    s = panel(bg, 12, w=cw, h=ch)
    if bg == PINK: s.ui.tint = '#c46a55'
    s.layer('card', z=10)
    X0, Y0, X1, Y1 = 30, 40, 470, 386
    s.card(X0, Y0, X1 - X0, Y1 - Y0, r=16)
    s.text('Variations', X0 + 22, Y0 + 32, 17, INK, 'bold', 'lm')
    s.chip(X0 + 116, Y0 + 32, '30', GREY, size=11, pad=7)
    b1 = s.chip(X1 - 22, Y0 + 32, 'Size     ', '#55595d', size=11.5, anchor='r', pad=9)
    s.glyph('chev', b1.x1 - 16, Y0 + 32, 12, '#55595d', sw=2.6)
    b2 = s.chip(b1.x0 - 8, Y0 + 32, 'Colour     ', '#55595d', size=11.5, anchor='r', pad=9)
    s.glyph('chev', b2.x1 - 16, Y0 + 32, 12, '#55595d', sw=2.6)
    s.rrect(X0, Y0 + 58, X1, Y0 + 92, 0, '#faf9f6')
    s.rrect(X0, Y0 + 58, X1, Y0 + 59, 0, LINE)
    s.rrect(X0, Y0 + 91, X1, Y0 + 92, 0, LINE)
    cols = [(X0 + 74, 'VARIATION'), (X0 + 250, 'PRICE'), (X1 - 22, 'STOCK')]
    for x, lab in cols:
        s.text(lab, x, Y0 + 75, 9.5, MUTED, 'medium', 'rm' if lab == 'STOCK' else 'lm', spacing=1.2, family='mono')
    ROWS = [('#e9dcc4', 'Sand', 'S', True, 24), ('#e9dcc4', 'Sand', 'M', True, 18), ('#232327', 'Black', 'S', True, 31),
            ('#232327', 'Black', 'M', True, 12), (TEAL, 'Teal', 'S', False, 9)]
    for i, (c, name, sz, on, st) in enumerate(ROWS):
        y = Y0 + 92 + i * 48
        if on: s.rrect(X0 + 1, y, X1 - 1, y + 48, 0, '#f0f7f6')
        cb = X0 + 30
        if on:
            s.rrect(cb - 8, y + 16, cb + 8, y + 32, 4, TEAL)
            s.glyph('check', cb, y + 24, 12, WHITE, sw=3.4)
        else:
            s.rrect(cb - 8, y + 16, cb + 8, y + 32, 4, '#cfcac0', ring=1.4)
        s.rrect(X0 + 56, y + 12, X0 + 80, y + 36, 6, c)
        s.text(f'{name} / {sz}', X0 + 92, y + 24, 13.5, INK, 'regular', 'lm')
        px = X0 + 250
        if on:
            w = s.text('€49', px, y + 24, 13, MUTED, 'regular', 'lm')
            s.rrect(px - 1, y + 24, px + w + 1, y + 25.2, 0.6, MUTED)
            s.text('€39', px + w + 8, y + 24, 13.5, TEAL, 'bold', 'lm')
        else:
            s.text('€49', px, y + 24, 13.5, INK, 'regular', 'lm')
        s.text(str(st), X1 - 22, y + 24, 13, INK if st > 10 else CORAL, 'medium', 'rm', family='mono')
        if i < 4: s.rrect(X0 + 1, y + 47.5, X1 - 1, y + 48, 0, LINE)
    # bulk edit bar
    s.layer('bar', z=20)
    BX0, BY0, BX1, BY1 = 56, 362, 444, 422
    s.shadow(BX0, BY0, BX1, BY1, 16, 0, 16, 30, -10, '#0a2428', alpha=0.35)
    s.rrect(BX0, BY0, BX1, BY1, 16, INK)
    s.text('4 selected', BX0 + 20, BY0 + 30, 13, WHITE, 'bold', 'lm')
    s.rrect(BX0 + 104, BY0 + 18, BX0 + 105, BY0 + 42, 0, '#3a3a40')
    s.text('Set price', BX0 + 122, BY0 + 30, 13, '#b9bbbe', 'regular', 'lm')
    s.rrect(BX0 + 188, BY0 + 15, BX0 + 248, BY0 + 45, 8, '#2a2a2f')
    s.text('€39', BX0 + 218, BY0 + 30, 13.5, WHITE, 'bold', 'mm')
    s.shadow(BX1 - 98, BY0 + 13, BX1 - 14, BY0 + 47, 9, 0, 3, 8, 0, TEAL, alpha=0.6)
    s.rrect(BX1 - 98, BY0 + 13, BX1 - 14, BY0 + 47, 9, '#2f9a8f')
    s.rrect(BX1 - 98, BY0 + 13, BX1 - 14, BY0 + 47, 9, TEAL)
    s.text('Apply', BX1 - 56, BY0 + 30, 13, WHITE, 'bold', 'mm')
    # preview note
    s.layer('note', z=20)
    check_badge(s, 166, 458, 8)
    s.text('Preview before you save', 180, 458, 12.5, '#3f5a5c', 'medium', 'lm')
    s.layer('cursor', z=30)
    cursor(s, BX1 - 50, BY0 + 34, 0.95)
    s.end()
    finish(s, cw, ch, fname)


# ====================================================================== 3. White label
def white_label():
    s = panel(TEAL, 13, glow=0.10)
    s.ui.tint = '#021a1d'
    BRAND = '#5b3f8c'
    # client admin, branded
    s.layer('window', z=10)
    X0, Y0, X1, Y1 = 116, 40, 474, 352
    s.card(X0, Y0, X1 - X0, Y1 - Y0, r=14)
    with s.ui.clip(X0 * 2, Y0 * 2, X1 * 2, Y1 * 2, 28):
        s.rrect(X0, Y0, X0 + 112, Y1, 0, BRAND)
        s.rrect(X0 + 112, Y0, X1, Y0 + 40, 0, '#faf8f4')
        s.rrect(X0 + 112, Y0 + 39, X1, Y0 + 40, 0, LINE)
    # client logo
    for a in range(5):
        ang = a * 2 * np.pi / 5 - np.pi / 2
        s.circle(X0 + 28 + 6 * np.cos(ang), Y0 + 26 + 6 * np.sin(ang), 4.6, '#f1b8d0')
    s.circle(X0 + 28, Y0 + 26, 3, '#ffd77a')
    s.text('Bloom & Co', X0 + 42, Y0 + 26.5, 12, WHITE, 'bold', 'lm')
    for i, (lab, g) in enumerate([('Home', 'home'), ('Orders', 'cart'), ('Products', 'box'), ('Customers', 'users')]):
        y = Y0 + 58 + i * 32
        if lab == 'Products': s.rrect(X0 + 8, y, X0 + 104, y + 26, 7, WHITE, alpha=0.16)
        s.glyph(g, X0 + 23, y + 13, 13, WHITE, sw=2)
        s.text(lab, X0 + 36, y + 13, 11.5, WHITE, 'medium' if lab == 'Products' else 'regular', 'lm', alpha=1.0 if lab == 'Products' else 0.78)
    s.text('Products', X0 + 130, Y0 + 20, 12.5, INK, 'bold', 'lm')
    s.circle(X1 - 22, Y0 + 20, 10, BRAND)
    s.text('A', X1 - 22, Y0 + 20.5, 9.5, WHITE, 'bold', 'mm')
    # product list in the client admin
    for i, (bg, body, name, price) in enumerate([('#f3ece0', '#e9dcc4', 'Linen shirt', '€39'),
                                                  ('#ece6f4', BRAND, 'Silk scarf', '€29'),
                                                  ('#e8eef0', '#9fb6bd', 'Cotton tee', '€19'),
                                                  ('#fbe6ea', '#e98ca6', 'Wrap dress', '€69')]):
        y = Y0 + 58 + i * 56
        s.rrect(X0 + 130, y, X0 + 172, y + 42, 8, bg)
        shirt(s, X0 + 151, y + 22, 30, body)
        s.text(name, X0 + 184, y + 15, 12.5, INK, 'medium', 'lm')
        s.text('In stock', X0 + 184, y + 31, 11, GREY, 'regular', 'lm')
        s.text(price, X1 - 22, y + 21, 12.5, INK, 'bold', 'rm')
        if i < 3: s.rrect(X0 + 130, y + 49, X1 - 18, y + 50, 0, LINE)
    # brand settings card (agency side)
    s.layer('settings', z=20)
    SX0, SY0, SW, SH = 22, 226, 272, 248
    s.card(SX0, SY0, SW, SH, r=16)
    s.text('WHITE LABEL', SX0 + 20, SY0 + 26, 10, MUTED, 'medium', 'lm', spacing=1.4, family='mono')
    s.chip(SX0 + SW - 18, SY0 + 26, 'Agency', TEAL, size=10.5, anchor='r', pad=8)
    s.text('Logo', SX0 + 20, SY0 + 56, 12, GREY, 'medium', 'lm')
    s.rrect(SX0 + 20, SY0 + 68, SX0 + SW - 20, SY0 + 108, 10, '#faf8f4')
    s.rrect(SX0 + 20, SY0 + 68, SX0 + SW - 20, SY0 + 108, 10, '#ddd6c8', ring=1.2)
    s.rrect(SX0 + 28, SY0 + 74, SX0 + 56, SY0 + 102, 7, BRAND)
    for a in range(5):
        ang = a * 2 * np.pi / 5 - np.pi / 2
        s.circle(SX0 + 42 + 4.5 * np.cos(ang), SY0 + 88 + 4.5 * np.sin(ang), 3.4, '#f1b8d0')
    s.circle(SX0 + 42, SY0 + 88, 2.2, '#ffd77a')
    s.text('bloom-logo.svg', SX0 + 66, SY0 + 88, 12, INK, 'regular', 'lm')
    check_badge(s, SX0 + SW - 36, SY0 + 88, 7)
    s.text('Brand colour', SX0 + 20, SY0 + 134, 12, GREY, 'medium', 'lm')
    for i, c in enumerate([BRAND, TEAL, '#d0573f', '#2f6fd6', INK]):
        cx = SX0 + 34 + i * 34
        if i == 0: s.circle(cx, SY0 + 162, 15, BRAND, ring=2)
        s.circle(cx, SY0 + 162, 11, c)
    s.rrect(SX0 + 20, SY0 + 192, SX0 + SW - 20, SY0 + 193, 0, LINE)
    s.text('Hide WooCommerce branding', SX0 + 20, SY0 + 220, 12, INK, 'medium', 'lm')
    toggle(s, SX0 + SW - 58, SY0 + 220, True, w=38, h=21, col=BRAND)
    s.end()
    s.save(f'{OUT}/tab-white-label@2x.png')


if __name__ == '__main__':
    os.makedirs(OUT, exist_ok=True)
    simple_view(); variations(); white_label()
    print('saved', OUT)
