"""Features page illustrations (Figma frame 'Features'), all 680 wide:
  Simple view panel (light teal)  680 x 520   -> reuses the homepage tab drawing
  Variations panel (blush)        680 x 520   -> reuses the homepage tab drawing
  Screens per role (teal)         680 x 520   -> new
  White label before and after    680 x 414   -> shared with the For agencies page
python3 features.py [outdir]
"""
import sys, os
from sa_kit import *
import tabs, agencies

OUT = sys.argv[1] if len(sys.argv) > 1 else 'out'
tabs.OUT = agencies.OUT = OUT
CRIM = agencies.CRIM


def roles():
    W, H = 680, 520
    s = Scaled(W, H, k=2, seed=41)
    s.ui.field(TEAL, glow=(-240, -300), glow_size=(1000, 800), glow_alpha=0.10, bokeh=None)
    s.ui.tint = '#021a1d'
    s.layer('card', z=10)
    X0, Y0, X1 = 36, 48, 466
    ROWS = [('Administrator', 'All users with this role', 'shield', '#3a3a40', 'full', None),
            ('Shop Manager', '3 users', 'box', TEAL, 'simple', None),
            ('Editor', '2 users', 'edit', '#6b5a9e', 'simple', None),
            ('Sam', 'Northwind Coffee · one user', 'user', CRIM, 'full', 'Override')]
    RH = 70
    Y1 = Y0 + 72 + RH * len(ROWS) + 18
    s.card(X0, Y0, X1 - X0, Y1 - Y0, r=16)
    s.tile(X0 + 22, Y0 + 20, 32, TEAL, 'users', radius=9, glyph_size=19, sw=2, shadow=False)
    s.text('Screens per role', X0 + 66, Y0 + 30, 17, INK, 'bold', 'lm')
    s.text('SIMPLIFIED ADMIN › VIEWS', X0 + 66, Y0 + 48, 9.5, MUTED, 'medium', 'lm', spacing=1.2, family='mono')
    s.rrect(X0, Y0 + 70, X1, Y0 + 71, 0, LINE)
    for i, (name, sub, g, col, mode, tag) in enumerate(ROWS):
        y = Y0 + 72 + i * RH
        if tag: s.rrect(X0 + 1, y, X1 - 1, y + RH, 0, '#fdf2f3')
        if g == 'user':
            s.circle(X0 + 40, y + RH / 2, 18, col)
            s.text('S', X0 + 40, y + RH / 2 + 0.5, 13, WHITE, 'bold', 'mm')
        else:
            s.circle(X0 + 40, y + RH / 2, 18, col, alpha=0.12)
            s.glyph('lock' if g == 'shield' else g, X0 + 40, y + RH / 2, 18, col, sw=2)
        s.text(name, X0 + 70, y + RH / 2 - 8, 14.5, INK, 'bold' if tag else 'medium', 'lm')
        s.text(sub.upper(), X0 + 70, y + RH / 2 + 11, 9.5, MUTED, 'medium', 'lm', spacing=0.9, family='mono')
        if tag:
            tw = s.measure(name, 14.5, 'bold')
            s.chip(X0 + 70 + tw + 10, y + RH / 2 - 8, tag, CRIM, size=10, pad=7)
        # segmented Simple | Full per row
        sx1 = X1 - 18; sx0 = sx1 - 150; cy = y + RH / 2
        s.rrect(sx0, cy - 15, sx1, cy + 15, 9, '#f1efea')
        on = 0 if mode == 'simple' else 1
        kx = sx0 + 3 + on * 72
        s.shadow(kx, cy - 12, kx + 72, cy + 12, 7, 0, 1.5, 4, 0, '#000000', alpha=0.2)
        s.rrect(kx, cy - 12, kx + 72, cy + 12, 7, TEAL if mode == 'simple' else INK)
        s.text('Simple', sx0 + 39, cy, 12, WHITE if on == 0 else GREY, 'bold' if on == 0 else 'medium', 'mm')
        s.text('Full', sx0 + 111, cy, 12, WHITE if on == 1 else GREY, 'bold' if on == 1 else 'medium', 'mm')
        if i < len(ROWS) - 1: s.rrect(X0 + 20, y + RH, X1 - 20, y + RH + 1, 0, LINE)
    # floating: what a shop manager sees
    s.layer('preview', z=20)
    PX, PY, PW, PH = 458, 286, 204, 186
    s.card(PX, PY, PW, PH, r=14)
    s.text('SHOP MANAGER', PX + 18, PY + 24, 9.5, MUTED, 'medium', 'lm', spacing=1.2, family='mono')
    s.text('6 of 24 fields', PX + PW - 18, PY + 24, 10.5, TEAL, 'bold', 'rm')
    for i, (lab, val) in enumerate([('Price', '€39.00'), ('Stock', '24'), ('Photos', '4'), ('Category', 'Shirts')]):
        y = PY + 44 + i * 30
        s.rrect(PX + 16, y, PX + PW - 16, y + 24, 6, '#faf9f6')
        s.text(lab, PX + 26, y + 12, 11.5, GREY, 'regular', 'lm')
        s.text(val, PX + PW - 44, y + 12, 11.5, INK, 'medium', 'rm')
        check_badge(s, PX + PW - 28, y + 12, 6)
    # switch-back pill
    s.layer('pill', z=25)
    tw = s.measure('Anyone can switch back in one click', 12.5, 'medium')
    s.shadow(36, 448, 36 + tw + 52, 482, 17, 0, 6, 14, -4, '#000000', alpha=0.3)
    s.rrect(36, 448, 36 + tw + 52, 482, 17, WHITE)
    s.glyph('arrow', 58, 465, 15, TEAL, sw=2.4, rot=180)
    s.text('Anyone can switch back in one click', 74, 465, 12.5, INK, 'medium', 'lm')
    s.end()
    s.save(f'{OUT}/features-roles@2x.png')


if __name__ == '__main__':
    os.makedirs(OUT, exist_ok=True)
    tabs.simple_view(680, 520, '#e3f0f0', 'features-simple-view')
    tabs.variations(680, 520, PINK, 'features-variations')
    roles()
    agencies.before_after(414, '#eceae5', 'features-before-after')
    from PIL import Image, ImageOps
    for n in ['features-simple-view', 'features-variations', 'features-roles', 'features-before-after']:
        im = Image.open(f'{OUT}/{n}@2x.png').convert('RGB')        # mobile 'Picture' slot is 300 x 240: pad, don't squash
        bg = im.getpixel((im.width - 2, im.height - 2))
        ImageOps.pad(im, (900, 720), Image.LANCZOS, color=bg).save(f'{OUT}/{n}-mobile@3x.png')
    print('saved', OUT)
