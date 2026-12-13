"""Shared kit for the Simplified Admin illustrations (code-drawn with the code-drawing skill's Pastel UI library).

- Brand palette sampled from the Figma homepage (cream, ink, teal, pink).
- Inter + JetBrains Mono instead of the library's macOS fonts.
- `Scaled`: a proxy around PastelUI so scenes are written in 1x Figma units and rendered at 2x (retina).
"""
import os, sys, glob

SKILL = glob.glob('/root/.claude/plugins/synced/*/code-drawing/skills/code-drawing/lib')
sys.path.insert(0, os.environ.get('CODE_DRAWING_LIB', SKILL[0] if SKILL else ''))
import numpy as np
from PIL import ImageFont
import pastelui as P
from pastelui import PastelUI, Box

# ------------------------------------------------------------------ brand palette (from the Figma file)
CREAM = '#f7f5f2'
INK = '#18181b'
TEAL = '#0b5c63'
TEAL_L = '#e3efee'
PINK = '#ffe3dd'
BEIGE = '#ede3d1'
STEEL = '#bccece'
GREY = '#6f767a'
MUTED = '#9a9fa3'
LINE = '#e7e4de'
GREEN = '#1f9d6b'
CORAL = '#e8674f'
WHITE = '#ffffff'

# ------------------------------------------------------------------ fonts: Inter + JetBrains Mono
_INTER = {'regular': 'Regular', 'medium': 'Medium', 'bold': 'SemiBold', 'heavy': 'Bold'}
_JB = {'regular': 'Regular', 'medium': 'Medium', 'bold': 'SemiBold', 'heavy': 'Bold'}


def _latin(weight, size, mono=False):
    if mono:
        return ImageFont.truetype(f'/usr/share/fonts/truetype/jetbrains-mono/JetBrainsMono-{_JB[weight]}.ttf', size)
    fam = 'InterDisplay' if size >= 40 else 'Inter'
    return ImageFont.truetype(f'/usr/share/fonts/opentype/inter/{fam}-{_INTER[weight]}.otf', size)


P._latin = _latin
P._FONTS.clear()

# ------------------------------------------------------------------ extra line icons (24-unit grid)
P.GLYPHS.update({
    'home': [('p', [(4, 11), (12, 4), (20, 11)]), ('p', [(6, 9.5), (6, 20), (18, 20), (18, 9.5)]), ('p', [(10, 20), (10, 14), (14, 14), (14, 20)])],
    'cart': [('p', [(3, 4), (6, 4), (8.5, 15), (18, 15), (20, 7.5), (7, 7.5)]), ('d', 9.5, 19, 1.6), ('d', 17, 19, 1.6)],
    'box': [('p', [(4, 8), (12, 4), (20, 8), (20, 16), (12, 20), (4, 16)], True), ('p', [(4, 8), (12, 12), (20, 8)]), ('p', [(12, 12), (12, 20)])],
    'users': [('c', 9, 8.5, 3.5), ('a', 9, 20, 6.5, 180, 360), ('a', 16, 7.5, 3, 270, 450), ('p', [(17, 13.6), (21, 17)])],
    'chart': [('p', [(4, 20), (20, 20)]), ('p', [(7, 20), (7, 13)]), ('p', [(12, 20), (12, 7)]), ('p', [(17, 20), (17, 10)])],
    'gear': [('c', 12, 12, 3.2)] + [('p', [(12 + 6 * np.cos(a), 12 + 6 * np.sin(a)), (12 + 8.6 * np.cos(a), 12 + 8.6 * np.sin(a))])
                                    for a in np.arange(8) * np.pi / 4] + [('c', 12, 12, 6.2)],
    'layers': [('p', [(12, 4), (20, 8.5), (12, 13), (4, 8.5)], True), ('p', [(4, 12.5), (12, 17), (20, 12.5)]), ('p', [(4, 16.2), (12, 20.7), (20, 16.2)])],
    'edit': [('p', [(4, 7), (11, 7)]), ('p', [(4, 12), (9, 12)]), ('p', [(4, 17), (8, 17)]), ('p', [(13, 19), (13, 16), (19.5, 9.5), (22.5, 12.5), (16, 19)], True)],
    'eye': [('a', 12, 17, 9.5, 213, 327), ('a', 12, 7, 9.5, 33, 147), ('c', 12, 12, 2.8)],
    'palette': [('a', 12, 12, 8.5, 20, 340), ('p', [(20, 9.1), (15, 12), (19.5, 14.9)]), ('d', 8, 9, 1.3), ('d', 12, 7, 1.3), ('d', 8.5, 14.5, 1.3)],
    'image': [('r', 3.5, 5, 20.5, 19, 2.5), ('p', [(3.5, 16), (9, 11), (14, 16)]), ('p', [(12.5, 14.5), (15.5, 12), (20.5, 16.5)]), ('d', 15.5, 8.8, 1.5)],
    'arrow': [('p', [(4, 12), (19, 12)]), ('p', [(13.5, 6.5), (19, 12), (13.5, 17.5)])],
    'menu': [('p', [(4, 7), (20, 7)]), ('p', [(4, 12), (20, 12)]), ('p', [(4, 17), (20, 17)])],
    'chev': [('p', [(6, 9), (12, 15), (18, 9)])],
    'lock': [('r', 5, 10.5, 19, 20.5, 2.5), ('a', 12, 10.5, 4.5, 180, 360), ('d', 12, 15.5, 1.4)],
})

NOSCALE = {'alpha', 'frac', 'mag', 'z', 'sw', 'progress', 'lit', 'current', 'angle', 'rot', 'handle', 'spin',
           'glow_alpha', 'ss', 'scale'}


def _sc(v, k):
    if isinstance(v, bool) or v is None: return v
    if isinstance(v, (int, float, np.floating, np.integer)): return v * k
    if isinstance(v, tuple): return tuple(_sc(x, k) for x in v)
    if isinstance(v, list): return [_sc(x, k) for x in v]
    return v


class Scaled:
    """Call PastelUI methods in 1x units; numbers are multiplied by k (except NOSCALE keywords)."""

    def __init__(self, W, H, k=2, seed=1, keep_stages=False):
        self.k = k
        self.ui = PastelUI(int(W * k), int(H * k), seed=seed, keep_stages=keep_stages)

    def __getattr__(self, name):
        f = getattr(self.ui, name)
        if not callable(f): return f
        k = self.k

        def call(*a, **kw):
            a = [_sc(x, k) if not isinstance(x, str) else x for x in a]
            kw = {n: (v if n in NOSCALE else _sc(v, k)) for n, v in kw.items()}
            r = f(*a, **kw)
            if isinstance(r, (int, float)) and not isinstance(r, bool): return r / k
            if isinstance(r, Box): return Box(r.x0 / k, r.y0 / k, r.x1 / k, r.y1 / k, r.r / k)
            return r
        return call

    # passthroughs that must not scale
    def layer(self, name, z=None): return self.ui.layer(name, z)
    def end(self): return self.ui.end()
    def save(self, path, **kw): return self.ui.save(path, **kw)


# ------------------------------------------------------------------ small shared components (1x units)
def toggle(s, x, cy, on=True, w=40, h=22, col=TEAL):
    s.rrect(x, cy - h / 2, x + w, cy + h / 2, h / 2, col if on else '#d9d6d0')
    kx = x + w - h / 2 if on else x + h / 2
    s.shadow(0, 0, 0, 0, 0, 0, 1.5, 3, 0, '#000000', alpha=0.25, shape=(kx, cy, h / 2 - 3))
    s.circle(kx, cy, h / 2 - 3, WHITE)


def check_badge(s, cx, cy, r=9, col=GREEN, kind='check'):
    s.circle(cx, cy, r, col)
    s.glyph(kind, cx, cy, r * 1.25, WHITE, sw=3.4)


def cursor(s, x, y, size=1.0):
    pts = [(0, 0), (0, 21), (5.2, 16.2), (8.6, 24), (12, 22.6), (8.7, 15), (15.5, 15)]
    P_ = [(x + px * size, y + py * size) for px, py in pts]
    s.poly([(px + 1.5, py + 2.5) for px, py in P_], '#000000', alpha=0.18)
    s.line(P_ + [P_[0]], 2.6 * size, INK)
    s.poly(P_, WHITE)
    s.line(P_ + [P_[0]], 1.4 * size, INK)


def shirt(s, cx, cy, w, body, trim=None, alpha=1.0):
    """flat front view of a shirt, ~w wide"""
    k = w / 100
    pts = [(-18, -40), (-38, -32), (-50, -10), (-38, -2), (-30, -14), (-30, 42), (30, 42), (30, -14), (38, -2),
           (50, -10), (38, -32), (18, -40), (8, -30), (0, -26), (-8, -30)]
    P_ = [(cx + x * k, cy + y * k) for x, y in pts]
    s.poly([(px, py + 3 * k) for px, py in P_], '#000000', alpha=0.10)
    s.poly(P_, body, alpha=alpha)
    t = trim or '#00000033'
    s.line([(cx - 18 * k, cy - 40 * k), (cx, cy - 22 * k), (cx + 18 * k, cy - 40 * k)], 2.2 * k, t if trim else '#000000', alpha=0.28)
    s.line([(cx, cy - 22 * k), (cx, cy + 42 * k)], 1.4 * k, '#000000', alpha=0.16)
    for i in range(3):
        s.circle(cx + 2.5 * k, cy - 10 * k + i * 16 * k, 1.6 * k, '#000000', alpha=0.25)
