"""For agencies page illustrations (Figma frame 'For agencies (v1)'), client brand: Northwind Coffee.
  hero        Stage 51:487            1376 x 660
  tickets     support tickets 53:527   680 x 460
  steps       Save a view / Apply to client sites / Add the client's logo   384 x 220 (and 310 x 220 for mobile)
  beforeafter before and after 54:539  680 x 398
python3 agencies.py [outdir]
"""
import sys, os
from sa_kit import *

OUT = sys.argv[1] if len(sys.argv) > 1 else 'out'
CRIM = '#a3123f'          # Northwind Coffee brand (from the Figma frame)
CRIM_D = '#8a0f35'
BLUSH = '#ffe3dd'
KRAFT = '#c9a77c'


def bag(s, cx, cy, w, body, label=WHITE, band=None):
    """a flat coffee bag with a folded top, label and valve"""
    k = w / 100
    top, bot = cy - 46 * k, cy + 46 * k
    s.poly([(cx - 34 * k, bot + 3 * k), (cx + 34 * k, bot + 3 * k), (cx + 30 * k, top + 12 * k), (cx - 30 * k, top + 12 * k)], '#000000', alpha=0.10)
    s.poly([(cx - 34 * k, bot), (cx + 34 * k, bot), (cx + 30 * k, top + 10 * k), (cx - 30 * k, top + 10 * k)], body)
    s.rrect(cx - 31 * k, top, cx + 31 * k, top + 14 * k, 2 * k, body)
    s.rrect(cx - 31 * k, top + 10 * k, cx + 31 * k, top + 13 * k, 1 * k, '#000000', alpha=0.14)
    s.rrect(cx - 20 * k, cy - 14 * k, cx + 20 * k, cy + 22 * k, 3 * k, label)
    s.circle(cx, cy - 3 * k, 7 * k, band or CRIM)
    s.text('NC', cx, cy - 2.6 * k, 6.5 * k, WHITE, 'bold', 'mm')
    s.rrect(cx - 12 * k, cy + 9 * k, cx + 12 * k, cy + 11.5 * k, 1, '#000000', alpha=0.25)
    s.rrect(cx - 8 * k, cy + 15 * k, cx + 8 * k, cy + 17 * k, 1, '#000000', alpha=0.15)
    s.circle(cx + 22 * k, top + 24 * k, 3 * k, '#000000', alpha=0.18)


def nc_logo(s, x, y, size, col=CRIM):
    s.rrect(x, y, x + size, y + size, size * 0.26, col)
    s.text('NC', x + size / 2, y + size / 2 + 0.5, size * 0.4, WHITE, 'bold', 'mm')


def menu(s, x, y, items, active, w, col_on=WHITE, col=WHITE, gap=36, size=14, icons=None, hl=None):
    for i, lab in enumerate(items):
        yy = y + i * gap
        on = lab == active
        if on: s.rrect(x, yy, x + w, yy + gap - 6, 8, hl or WHITE, alpha=0.18 if hl is None else 1)
        tx = x + 12
        if icons:
            s.glyph(icons[i], x + 21, yy + (gap - 6) / 2, size + 2, col_on if on else col, sw=1.9)
            tx = x + 38
        s.text(lab, tx, yy + (gap - 6) / 2, size, col_on if on else col, 'medium' if on else 'regular', 'lm',
               alpha=1 if on else 0.82)


# ====================================================================== hero
def hero():
    W, H = 1376, 660
    s = Scaled(W, H, k=2, seed=21)
    s.ui.field(CREAM, glow=(0, 0), glow_alpha=0.0, bokeh=None)
    s.ui.tint = TEAL
    s.layer('block', z=1)
    s.rrect(0, 200, W, H, 18, TEAL)
    with s.ui.clip(0, 400, W * 2, H * 2, 36):
        for (cx, cy, r, a) in [(1180, 300, 420, 0.10), (180, 640, 360, 0.07)]:
            for i in range(14):
                s.circle(cx, cy, r * (1 - i / 14), WHITE, alpha=a / 14)
    for (x, y, r) in [(70, 250, 5), (1300, 610, 7), (1250, 236, 3.5), (520, 636, 4)]:
        s.circle(x, y, r, WHITE, alpha=0.16)

    WX, WY, WW, WH, BAR, SIDE = 278, 0, 820, 610, 48, 196
    s.layer('window', z=10)
    s.shadow(WX, WY, WX + WW, WY + WH, 16, 0, 40, 70, -20, TEAL, alpha=0.45)
    s.shadow(WX, WY, WX + WW, WY + WH, 16, 0, 10, 24, -8, '#0a2428', alpha=0.22)
    s.rrect(WX, WY, WX + WW, WY + WH, 16, WHITE)
    with s.ui.clip(WX * 2, WY * 2, (WX + WW) * 2, (WY + WH) * 2, 32):
        s.rrect(WX, WY, WX + WW, WY + BAR, 0, BLUSH)
        s.rrect(WX, WY + BAR, WX + SIDE, WY + WH, 0, CRIM)
        s.rrect(WX + SIDE, WY + BAR, WX + WW, WY + WH, 0, CREAM)
    s.lights(WX + 18, WY + BAR / 2, d=11, gap=7)
    nc_logo(s, WX + 84, WY + 13, 22)
    s.text('Northwind Coffee', WX + 114, WY + 24, 14, INK, 'bold', 'lm')
    s.text('/  Products', WX + 238, WY + 24, 14, GREY, 'regular', 'lm')
    s.rrect(WX + 470, WY + 12, WX + 700, WY + 36, 12, WHITE, alpha=0.75)
    s.glyph('lock', WX + 486, WY + 24, 12, MUTED, sw=2.2)
    s.text('northwindcoffee.com/wp-admin', WX + 498, WY + 24, 12, GREY, 'regular', 'lm')
    s.circle(WX + WW - 30, WY + 24, 12, CRIM)
    s.text('SA', WX + WW - 30, WY + 24.5, 9.5, WHITE, 'bold', 'mm')
    s.layer('menu', z=11)
    menu(s, WX + 12, WY + BAR + 22, ['Orders', 'Products', 'Customers', 'Coupons', 'Settings'], 'Products', SIDE - 24,
         gap=40, icons=['cart', 'box', 'users', 'tag', 'gear'])
    s.rrect(WX + 12, WY + WH - 70, WX + SIDE - 12, WY + WH - 18, 10, CRIM_D)
    s.text('HELLO, SAM', WX + 26, WY + WH - 52, 9.5, '#f4b7c6', 'medium', 'lm', spacing=1.2, family='mono')
    s.text('3 orders to pack', WX + 26, WY + WH - 33, 12.5, WHITE, 'regular', 'lm')

    CX0, CY0, CX1 = WX + SIDE + 32, WY + BAR + 26, WX + WW - 32
    s.layer('card', z=12)
    with s.ui.clip(WX * 2, (WY + BAR) * 2, (WX + WW) * 2, (WY + WH) * 2, 32):
        s.shadow(CX0, CY0, CX1, WY + WH + 40, 14, 0, 6, 18, -6, '#3a3020', alpha=0.10)
        s.rrect(CX0, CY0, CX1, WY + WH + 40, 14, WHITE)
        P0 = CX0 + 24
        s.text('EDIT PRODUCT', P0, CY0 + 26, 10.5, MUTED, 'medium', 'lm', spacing=1.4, family='mono')
        s.text('Oat latte beans', P0, CY0 + 54, 22, INK, 'bold', 'lm')
        SX1 = CX1 - 22; SX0 = SX1 - 178
        s.rrect(SX0, CY0 + 22, SX1, CY0 + 58, 10, '#f1efea')
        s.rrect(SX0 + 4, CY0 + 26, SX0 + 90, CY0 + 54, 7, CRIM)
        s.text('Simple', SX0 + 47, CY0 + 40, 13, WHITE, 'bold', 'mm')
        s.text('Standard', SX0 + 133, CY0 + 40, 13, GREY, 'medium', 'mm')
        s.rrect(CX0, CY0 + 80, CX1, CY0 + 81, 0, LINE)
        IY, TILE = CY0 + 100, 86
        for i, (bg, body, lab) in enumerate([('#f4ece0', KRAFT, WHITE), ('#ebe9e8', '#2a2a2e', '#f3ece0'),
                                             ('#fbe3e6', CRIM, WHITE), ('#e3efee', TEAL, '#f3ece0')]):
            x = P0 + i * (TILE + 12)
            s.rrect(x, IY, x + TILE, IY + TILE, 10, bg)
            bag(s, x + TILE / 2, IY + TILE / 2 + 2, 62, body, lab, band=CRIM if body != CRIM else INK)
            if i == 0: s.rrect(x - 3, IY - 3, x + TILE + 3, IY + TILE + 3, 12, CRIM, ring=2)
        FW = (CX1 - 24 - P0 - 14) / 2

        def field(x, y, label, value, ring=None, extra=None):
            s.text(label, x, y, 12.5, GREY, 'medium', 'ls')
            s.rrect(x, y + 8, x + FW, y + 46, 8, WHITE)
            s.rrect(x, y + 8, x + FW, y + 46, 8, ring or '#ddd8cf', ring=2 if ring else 1.2)
            s.text(value, x + 13, y + 27, 15, INK, 'regular', 'lm')
            if extra: extra(x, y)
        FY = IY + TILE + 36
        field(P0, FY, 'Regular price', '€18.00')
        field(P0 + FW + 14, FY, 'Sale price', '€15.00', ring=CRIM,
              extra=lambda x, y: s.chip(x + FW - 10, y + 27, '−17%', CRIM, size=11.5, anchor='r', pad=8))
        field(P0, FY + 72, 'Stock', '240', extra=lambda x, y: (s.circle(x + FW - 74, y + 27, 4, GREEN),
                                                               s.text('In stock', x + FW - 64, y + 27, 12.5, GREEN, 'medium', 'lm')))
        field(P0 + FW + 14, FY + 72, 'SKU', 'NW-OAT-1KG')
        CY = FY + 156
        s.text('Grinds and sizes', P0, CY, 12.5, GREY, 'medium', 'ls')
        b = s.chip(P0, CY + 24, 'Whole bean · Filter · Espresso', '#55595d', size=12.5, pad=10)
        b = s.chip(b.x1 + 8, CY + 24, '250 g · 1 kg', '#55595d', size=12.5, pad=10)
        s.chip(b.x1 + 8, CY + 24, '6 variations', CRIM, size=12.5, solid=True, pad=11)
        HY = CY + 54
        s.rrect(P0, HY, CX1 - 24, HY + 44, 10, '#faf9f6')
        s.rrect(P0, HY, CX1 - 24, HY + 44, 10, '#d6d1c7', ring=1.2)
        s.glyph('eye', P0 + 22, HY + 22, 17, MUTED, sw=1.8)
        s.text('15 more fields hidden for shop staff', P0 + 40, HY + 22, 13.5, GREY, 'medium', 'lm')
        s.text('Set by your agency', CX1 - 40, HY + 22, 12.5, '#b3b1ab', 'regular', 'rm')
        BY = HY + 62
        s.rrect(P0, BY, P0 + 104, BY + 36, 10, CRIM)
        s.text('Update', P0 + 52, BY + 18, 14, WHITE, 'bold', 'mm')
        check_badge(s, P0 + 126, BY + 18, 7)
        s.text('Saved', P0 + 140, BY + 18, 12.5, GREY, 'regular', 'lm')

    # floating: white label settings (left)
    LX, LY, LW, LH = 96, 300, 290, 196
    s.layer('fc_left', z=30)
    s.card(LX, LY, LW, LH, r=16, tint=TEAL)
    s.text('WHITE LABEL', LX + 20, LY + 28, 10, MUTED, 'medium', 'lm', spacing=1.4, family='mono')
    s.chip(LX + LW - 18, LY + 28, 'Agency', TEAL, size=10.5, anchor='r', pad=8)
    nc_logo(s, LX + 20, LY + 50, 36)
    s.text('Client logo and colours', LX + 66, LY + 61, 14, INK, 'bold', 'lm')
    s.text('northwind-logo.svg', LX + 66, LY + 79, 11.5, GREY, 'regular', 'lm')
    for i, c in enumerate([CRIM, BLUSH, INK, KRAFT]):
        cx = LX + 32 + i * 30
        if i == 0: s.circle(cx, LY + 118, 13, CRIM, ring=2)
        s.circle(cx, LY + 118, 9.5, c)
        if c == BLUSH: s.circle(cx, LY + 118, 9.5, '#e6c5bf', ring=1)
    toggle(s, LX + LW - 62, LY + 118, True, w=42, h=23, col=TEAL)
    s.rrect(LX + 20, LY + 144, LX + LW - 20, LY + 145, 0, LINE)
    s.glyph('menu', LX + 30, LY + 170, 15, GREY, sw=2)
    mw = s.text('Menu trimmed to ', LX + 46, LY + 170, 12.5, GREY, 'regular', 'lm')
    s.text('5 of 9 pages', LX + 46 + mw + 4, LY + 170, 12.5, INK, 'bold', 'lm')

    # floating: client sites (right)
    RX, RY, RW, RH = 1058, 214, 300, 268
    s.layer('fc_right', z=30)
    s.card(RX, RY, RW, RH, r=16, tint=TEAL)
    s.text('CLIENT SITES', RX + 20, RY + 28, 10, MUTED, 'medium', 'lm', spacing=1.4, family='mono')
    s.text('4 stores · 1 saved view', RX + 20, RY + 56, 16, INK, 'bold', 'lm')
    SITES = [('Northwind Coffee', 'Simple view · logo + colours', 'Applied', GREEN, CRIM, 'NC'),
             ('Harbor Books', 'Simple view · logo + colours', 'Applied', GREEN, '#2f5d8a', 'HB'),
             ('Fern & Field', 'Simple view', 'Applying', '#c27a12', '#4f7a3a', 'FF'),
             ('Your agency', 'Full screen · admins', 'Yours', GREY, INK, 'SA')]
    for i, (name, sub, st, col, logo, ini) in enumerate(SITES):
        y = RY + 80 + i * 46
        s.rrect(RX + 20, y + 6, RX + 50, y + 36, 8, logo)
        s.text(ini, RX + 35, y + 21.5, 10, WHITE, 'bold', 'mm')
        s.text(name, RX + 62, y + 15, 13, INK, 'bold', 'lm')
        s.text(sub, RX + 62, y + 31, 11, GREY, 'regular', 'lm')
        if st == 'Applying':
            s.spinner(RX + RW - 30, y + 21, 18, col, angle=210)
        else:
            s.chip(RX + RW - 18, y + 21, st, col, size=10.5, anchor='r', pad=8)
        if i < 3: s.rrect(RX + 20, y + 44, RX + RW - 20, y + 45, 0, LINE)
    s.end()
    s.save(f'{OUT}/agencies-hero@2x.png')


# ====================================================================== support tickets
def tickets():
    W, H = 680, 460
    s = Scaled(W, H, k=2, seed=22)
    s.ui.field(PINK, glow=(-200, -260), glow_size=(900, 700), glow_alpha=0.45, bokeh=None)
    s.ui.tint = '#c46a55'
    s.layer('inbox', z=10)
    X0, Y0, X1, Y1 = 40, 36, 452, 392
    s.card(X0, Y0, X1 - X0, Y1 - Y0, r=16)
    s.glyph('inbox', X0 + 30, Y0 + 32, 19, INK, sw=1.9)
    s.text('Support inbox', X0 + 50, Y0 + 32, 16, INK, 'bold', 'lm')
    s.chip(X1 - 20, Y0 + 32, '3 about the product screen', CORAL, size=11, anchor='r', pad=8)
    s.rrect(X0, Y0 + 60, X1, Y0 + 61, 0, LINE)
    T = [('Northwind Coffee', 'NC', CRIM, '09:12', 'Where do I change the sale price?'),
         ('Harbor Books', 'HB', '#2f5d8a', '11:40', "I can't find the stock field."),
         ('Fern & Field', 'FF', '#4f7a3a', '14:05', 'Which one is the black medium?')]
    for i, (store, ini, col, tm, q) in enumerate(T):
        y = Y0 + 76 + i * 98
        s.circle(X0 + 38, y + 24, 16, col)
        s.text(ini, X0 + 38, y + 24.5, 10.5, WHITE, 'bold', 'mm')
        s.text(store, X0 + 64, y + 16, 12, GREY, 'medium', 'lm')
        s.text(tm, X1 - 24, y + 16, 11, MUTED, 'regular', 'rm', family='mono')
        s.text(q, X0 + 64, y + 38, 15, INK, 'medium', 'lm')
        b = s.chip(X0 + 64, y + 66, 'Solved: on the simple screen', GREEN, size=10.5, glyph='check', pad=8)
        if i < 2: s.rrect(X0 + 20, y + 90, X1 - 20, y + 91, 0, LINE)
    # chart card: tickets per week going down
    s.layer('chart', z=20)
    CX, CY, CW, CH = 410, 248, 240, 188
    s.card(CX, CY, CW, CH, r=16)
    s.text('PRODUCT-SCREEN TICKETS', CX + 20, CY + 28, 9.5, MUTED, 'medium', 'lm', spacing=1.2, family='mono')
    s.text('9', CX + 20, CY + 66, 30, MUTED, 'regular', 'ls')
    s.glyph('arrow', CX + 52, CY + 56, 18, INK, sw=2.2)
    s.text('1', CX + 76, CY + 66, 30, TEAL, 'bold', 'ls')
    s.text('a week', CX + 98, CY + 64, 12.5, GREY, 'regular', 'ls')
    vals = [9, 8, 6, 3, 2, 1]
    bx0, by1, bw = CX + 22, CY + CH - 34, 26
    for i, v in enumerate(vals):
        x = bx0 + i * (bw + 9)
        h = v * 9
        s.rrect(x, by1 - h, x + bw, by1, 5, TEAL if i >= 3 else '#e4c9c1')
    s.rrect(bx0 + 3 * (bw + 9) - 5, CY + 84, bx0 + 3 * (bw + 9) - 4, by1, 0, TEAL, alpha=0.5)
    s.text('Simple view on', bx0 + 3 * (bw + 9) + 2, CY + 92, 10, TEAL, 'bold', 'lm')
    for i, wk in enumerate(['W1', 'W2', 'W3', 'W4', 'W5', 'W6']):
        s.text(wk, bx0 + i * (bw + 9) + bw / 2, by1 + 14, 9.5, MUTED, 'regular', 'mm', family='mono')
    s.layer('pill', z=25)
    PW = s.measure('Price, stock and variations on one screen', 14, 'medium') + 56
    px0 = 40
    s.shadow(px0, 410, px0 + PW, 446, 18, 0, 8, 18, -6, '#000000', alpha=0.3)
    s.rrect(px0, 410, px0 + PW, 446, 18, INK)
    s.glyph('check', px0 + 22, 428, 15, WHITE, sw=2.6)
    s.text('Price, stock and variations on one screen', px0 + 38, 428, 14, WHITE, 'medium', 'lm')
    s.end()
    s.save(f'{OUT}/agencies-tickets@2x.png')


# ====================================================================== three steps
def step_canvas(W, seed):
    s = Scaled(W, 220, k=2, seed=seed)
    s.ui.field(CREAM, glow=(0, 0), glow_alpha=0.0, bokeh=None)
    s.ui.tint = '#5a4a30'
    return s


def step_save(W=384, suffix=''):
    s = step_canvas(W, 31)
    m = (W - 290) / 2
    s.layer('card', z=10)
    s.card(m, 18, 290, 184, r=14)
    s.text('VIEW', m + 18, 40, 9.5, MUTED, 'medium', 'lm', spacing=1.2, family='mono')
    s.text('Shop staff', m + 58, 40, 13, INK, 'bold', 'lm')
    for i, (lab, on) in enumerate([('Price', True), ('Stock', True), ('Photos', True), ('Tax class', False)]):
        y = 64 + i * 26
        s.text(lab, m + 18, y + 9, 12.5, INK if on else MUTED, 'regular', 'lm')
        toggle(s, m + 290 - 52, y + 9, on, w=32, h=18)
    s.rrect(m + 18, 168, m + 108, 192, 8, TEAL)
    s.text('Save view', m + 63, 180, 11.5, WHITE, 'bold', 'mm')
    check_badge(s, m + 126, 180, 6)
    s.text('3 of 24 fields', m + 138, 180, 11, GREY, 'regular', 'lm')
    s.end()
    s.save(f'{OUT}/agencies-step-save{suffix}@2x.png')


def step_apply(W=384, suffix=''):
    s = step_canvas(W, 32)
    m = (W - 290) / 2
    s.layer('card', z=10)
    s.card(m, 18, 290, 184, r=14)
    s.glyph('layers', m + 26, 40, 15, TEAL, sw=1.9)
    s.text('Apply “Shop staff” to', m + 42, 40, 12.5, INK, 'bold', 'lm')
    SITES = [('northwindcoffee.com', CRIM, 'done'), ('harborbooks.shop', '#2f5d8a', 'done'), ('fernandfield.store', '#4f7a3a', 'busy')]
    for i, (dom, col, st) in enumerate(SITES):
        y = 60 + i * 40
        s.rrect(m + 14, y, m + 276, y + 32, 8, '#faf9f6')
        s.rrect(m + 22, y + 8, m + 38, y + 24, 4, col)
        s.text(dom, m + 46, y + 16, 12, INK, 'regular', 'lm')
        if st == 'done': check_badge(s, m + 260, y + 16, 7)
        else: s.spinner(m + 260, y + 16, 15, TEAL, angle=200)
    s.bar(m + 16, m + 274, 190, frac=0.78, colour=TEAL, h=5)
    s.end()
    s.save(f'{OUT}/agencies-step-apply{suffix}@2x.png')


def step_logo(W=384, suffix=''):
    s = step_canvas(W, 33)
    m = (W - 300) / 2
    s.layer('card', z=10)
    s.card(m, 30, 250, 160, r=12)
    with s.ui.clip(m * 2, 30 * 2, (m + 250) * 2, 190 * 2, 24):
        s.rrect(m, 30, m + 250, 64, 0, BLUSH)
        s.rrect(m, 64, m + 76, 190, 0, CRIM)
    nc_logo(s, m + 12, 37, 20)
    s.text('Northwind Coffee', m + 40, 47, 12.5, INK, 'bold', 'lm')
    for i, lab in enumerate(['Orders', 'Products', 'Coupons']):
        s.text(lab, m + 12, 84 + i * 22, 11.5, WHITE, 'medium' if i == 1 else 'regular', 'lm', alpha=1 if i == 1 else 0.8)
    s.text('Good morning, Sam', m + 90, 86, 13, INK, 'bold', 'lm')
    s.text('3 orders to pack', m + 90, 105, 11, GREY, 'regular', 'lm')
    for i in range(3):
        s.rrect(m + 90, 124 + i * 18, m + 232 - i * 22, 132 + i * 18, 4, '#efede8')
    s.layer('swatches', z=20)
    s.card(m + 232, 44, 60, 132, r=30)
    for i, c in enumerate([CRIM, BLUSH, INK]):
        if i == 0: s.circle(m + 262, 76, 15, CRIM, ring=2)
        s.circle(m + 262, 76 + i * 34, 11, c)
        if c == BLUSH: s.circle(m + 262, 76 + i * 34, 11, '#e6c5bf', ring=1)
    s.end()
    s.save(f'{OUT}/agencies-step-logo{suffix}@2x.png')


# ====================================================================== before / after
def before_after(H=398, bg='#e3f0f0', name='agencies-before-after'):
    W = 680
    s = Scaled(W, H, k=2, seed=34)
    s.ui.field(bg, glow=(-200, -260), glow_size=(900, 700), glow_alpha=0.45, bokeh=None)
    s.ui.tint = TEAL

    def admin(x, y, w, h, title, items, keep, brand, head, logo, label, tag_col):
        s.text(label, x, y - 16, 9.5, '#4c6668', 'medium', 'lm', spacing=1.3, family='mono')
        s.card(x, y, w, h, r=12)
        with s.ui.clip(x * 2, y * 2, (x + w) * 2, (y + h) * 2, 24):
            s.rrect(x, y, x + w, y + 38, 0, head)
            s.rrect(x, y + 38, x + 110, y + h, 0, brand)
        if logo: nc_logo(s, x + 12, y + 9, 20)
        else:
            s.rrect(x + 12, y + 9, x + 32, y + 29, 5, '#3a3a40')
            s.glyph('box', x + 22, y + 19, 12, WHITE, sw=2)
        s.text(title, x + 40, y + 19, 12, INK, 'bold', 'lm')
        for i, lab in enumerate(items):
            yy = y + 54 + i * 25
            gone = keep is not None and lab not in keep
            if lab == 'Products': s.rrect(x + 8, yy - 9, x + 102, yy + 10, 6, WHITE, alpha=0.16)
            s.text(lab, x + 16, yy + 0.5, 11.5, WHITE, 'medium' if lab == 'Products' else 'regular', 'lm',
                   alpha=0.38 if gone else (1 if lab == 'Products' else 0.85))
            if gone: s.rrect(x + 14, yy, x + 18 + s.measure(lab, 11.5), yy + 1.3, 0.6, WHITE, alpha=0.6)
        s.text('Products', x + 124, y + 58, 12.5, INK, 'bold', 'lm')
        for i, (n, p) in enumerate([('Oat latte beans', '€15'), ('House blend', '€12'), ('Decaf, 250 g', '€9')]):
            yy = y + 82 + i * 34
            s.rrect(x + 124, yy, x + 148, yy + 24, 6, ['#f4ece0', '#ebe9e8', '#fbe3e6'][i])
            s.text(n, x + 156, yy + 12, 11, INK, 'regular', 'lm')
            s.text(p, x + w - 14, yy + 12, 11, GREY, 'regular', 'rm')

    NINE = ['Dashboard', 'Orders', 'Products', 'Customers', 'Coupons', 'Reports', 'Marketing', 'Analytics', 'Settings']
    FIVE = ['Orders', 'Products', 'Customers', 'Coupons', 'Settings']
    s.layer('before', z=10)
    admin(28, 58, 300, 290, 'Store admin', NINE, FIVE, INK, '#efede8', False, 'STANDARD · 9 PAGES', GREY)
    s.layer('after', z=12)
    admin(352, 58, 300, 290, 'Northwind Coffee', FIVE, None, CRIM, BLUSH, True, 'WHITE LABEL · 5 PAGES', CRIM)
    s.layer('arrow', z=20)
    s.shadow(0, 0, 0, 0, 0, 0, 4, 10, 0, '#000000', alpha=0.25, shape=(340, 203, 18))
    s.circle(340, 203, 18, TEAL)
    s.glyph('arrow', 340, 203, 18, WHITE, sw=2.6)
    s.layer('chips', z=20)
    s.chip(28, 370, '4 pages hidden for the client', GREY, size=11.5, pad=10)
    s.chip(652, 370, 'Their logo, their colours', CRIM, size=11.5, pad=10, anchor='r')
    s.end()
    for nm in list(s.ui.layers): s.ui.pose(nm, dy=(H - 398) / 2 * s.k)
    s.save(f'{OUT}/{name}@2x.png')


def mobile():
    from PIL import Image
    for n, size in [('agencies-hero', (1050, 504)), ('agencies-tickets', (1050, 711)), ('agencies-before-after', (1050, 615))]:
        Image.open(f'{OUT}/{n}@2x.png').convert('RGB').resize(size, Image.LANCZOS).save(f'{OUT}/{n}-mobile@3x.png')


if __name__ != '__main__': which = []
else:
    os.makedirs(OUT, exist_ok=True)
    which = sys.argv[2:] or ['hero', 'tickets', 'steps', 'beforeafter']
if 'hero' in which: hero()
if 'tickets' in which: tickets()
if 'steps' in which:
    for W, suf in [(384, ''), (310, '-mobile')]:
        step_save(W, suf); step_apply(W, suf); step_logo(W, suf)
if 'beforeafter' in which: before_after()
if which:
    mobile()
    print('saved', OUT)
