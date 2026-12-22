"""Uitgelichte afbeeldingen voor de mrwebdesign.nl-blog, in de bestaande huisstijl.

Donkergroen verloop, lime categorielabel, grote witte titel, 'Mr. Webdesign · Blog',
rechts UI-kaarten. Getekend met Pillow (geen beeldmodel). 1600x900, 2x supersampling.

Gebruik: python3 build_featured.py <uitvoermap>
"""
import sys, os
import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont

S = 2  # supersampling
W, H = 1600, 900
FD = "/usr/share/fonts/opentype/inter/"

BG_TOP = (10, 34, 31)
BG_BOT = (20, 48, 40)
LIME = (214, 230, 130)
CREAM = (246, 242, 234)
WHITE = (244, 242, 236)
MUTED = (178, 190, 184)
CARD_DARK = (17, 64, 60)
CARD_EDGE = (36, 92, 84)
INK = (16, 38, 34)
INK_SOFT = (92, 104, 98)
ORANGE = (205, 78, 46)
GREEN_OK = (46, 140, 92)


def font(name, size):
    return ImageFont.truetype(FD + name, int(size * S))


def background():
    y = np.linspace(0, 1, H * S)[:, None]
    x = np.linspace(0, 1, W * S)[None, :]
    t = np.clip(0.55 * y + 0.25 * x, 0, 1)
    img = np.zeros((H * S, W * S, 3), np.float32)
    for c in range(3):
        img[..., c] = BG_TOP[c] + (BG_BOT[c] - BG_TOP[c]) * t
    # warme gloed rechtsboven + zacht licht linksonder, zoals de bestaande beelden
    for cx, cy, r, col, a in [(0.78, 0.35, 0.55, (60, 70, 45), 0.35),
                              (0.10, 1.05, 0.45, (55, 60, 40), 0.25)]:
        d = np.sqrt(((x - cx) * 1.78) ** 2 + (y - cy) ** 2) / r
        g = np.clip(1 - d, 0, 1) ** 2 * a
        for c in range(3):
            img[..., c] = img[..., c] * (1 - g) + col[c] * g
    noise = np.random.default_rng(7).normal(0, 1.2, img.shape[:2])[..., None]
    img = np.clip(img + noise, 0, 255).astype(np.uint8)
    return Image.fromarray(img).convert("RGBA")


def shadow(base, box, r, blur=34, alpha=120, dy=18):
    layer = Image.new("RGBA", base.size, (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    x0, y0, x1, y1 = [v * S for v in box]
    d.rounded_rectangle((x0, y0 + dy * S, x1, y1 + dy * S), r * S, fill=(0, 10, 8, alpha))
    layer = layer.filter(ImageFilter.GaussianBlur(blur * S))
    base.alpha_composite(layer)


def card(base, box, fill, r=26, edge=None):
    shadow(base, box, r)
    d = ImageDraw.Draw(base)
    x0, y0, x1, y1 = [v * S for v in box]
    d.rounded_rectangle((x0, y0, x1, y1), r * S, fill=fill,
                        outline=edge, width=(2 * S if edge else 0))


def text(d, xy, s, f, fill, anchor="la", spacing=0):
    x, y = xy
    if spacing:
        for ch in s:
            d.text((x * S, y * S), ch, font=f, fill=fill, anchor=anchor)
            x += f.getlength(ch) / S + spacing
        return x
    d.text((x * S, y * S), s, font=f, fill=fill, anchor=anchor)
    return x + f.getlength(s) / S


def title_block(d, eyebrow, lines, y0, size=96, lh=0.9):
    text(d, (110, y0), eyebrow, font("Inter-SemiBold.otf", 21), LIME, spacing=2.2)
    f = font("Inter-Black.otf", size)
    y = y0 + 52
    for ln in lines:
        # strakke letterafstand zoals de bestaande titels
        x = 108
        for ch in ln:
            d.text((x * S, y * S), ch, font=f, fill=WHITE)
            x += f.getlength(ch) / S - size * 0.035
        y += size * lh
    text(d, (110, 800), "Mr. Webdesign · Blog", font("Inter-Regular.otf", 23), MUTED)


def check(d, cx, cy, r, ok=True):
    col = LIME if ok else ORANGE
    d.ellipse(((cx - r) * S, (cy - r) * S, (cx + r) * S, (cy + r) * S), fill=col)
    w = max(2, int(r * 0.22)) * S
    if ok:
        pts = [(cx - r * 0.45, cy + r * 0.02), (cx - r * 0.1, cy + r * 0.38), (cx + r * 0.5, cy - r * 0.35)]
        d.line([(p[0] * S, p[1] * S) for p in pts], fill=INK, width=w, joint="curve")
    else:
        a = r * 0.38
        d.line(((cx - a) * S, (cy - a) * S, (cx + a) * S, (cy + a) * S), fill=CREAM, width=w)
        d.line(((cx - a) * S, (cy + a) * S, (cx + a) * S, (cy - a) * S), fill=CREAM, width=w)


def finish(img, path):
    img = img.convert("RGB").resize((W, H), Image.LANCZOS)
    img.save(path, quality=90, optimize=True, progressive=True)


# ---------------------------------------------------------------------------
def webdesigner(path):
    img = background()
    d = ImageDraw.Draw(img)
    title_block(d, "KOSTEN EN KEUZES", ["WEBDESIGNER", "OF WEBDESIGN", "BUREAU?"], 268)

    lab = font("Inter-SemiBold.otf", 18)
    big = font("Inter-Black.otf", 52)
    row = font("Inter-Medium.otf", 22)
    small = font("Inter-Regular.otf", 19)

    # kaart A: zzp'er / freelancer (donker)
    A = (1010, 80, 1490, 390)
    card(img, A, CARD_DARK, edge=CARD_EDGE)
    d = ImageDraw.Draw(img)
    text(d, (A[0] + 40, A[1] + 42), "FREELANCE WEBDESIGNER", lab, (170, 196, 186), spacing=1.8)
    xe = text(d, (A[0] + 40, A[1] + 78), "€ 50–90", big, WHITE)
    text(d, (xe + 14, A[1] + 104), "per uur", small, (170, 196, 186))
    for i, (s, ok) in enumerate([("Eén vast aanspreekpunt", True),
                                 ("Vervanging bij ziekte of drukte", False)]):
        y = A[1] + 196 + i * 50
        check(d, A[0] + 54, y, 13, ok)
        text(d, (A[0] + 82, y), s, row, WHITE, anchor="lm")

    # kaart B: bureau (crème)
    B = (880, 420, 1380, 780)
    card(img, B, CREAM)
    d = ImageDraw.Draw(img)
    text(d, (B[0] + 40, B[1] + 42), "WEBDESIGN BUREAU", lab, INK_SOFT, spacing=1.8)
    xe = text(d, (B[0] + 40, B[1] + 78), "€ 85–150", big, INK)
    text(d, (xe + 14, B[1] + 104), "per uur", small, INK_SOFT)
    for i, s in enumerate(["Team: design, tekst, SEO", "Bereikbaar, ook als iemand uitvalt"]):
        y = B[1] + 196 + i * 50
        check(d, B[0] + 54, y, 13, True)
        text(d, (B[0] + 82, y), s, row, INK, anchor="lm")
    # keuzebalk onderaan
    y = B[1] + 300
    d.line(((B[0] + 40) * S, (y - 14) * S, (B[2] - 40) * S, (y - 14) * S), fill=(222, 216, 204), width=2 * S)
    text(d, (B[0] + 40, y + 8), "Kies op wat je nodig hebt", small, INK_SOFT, anchor="lm")
    pill = (B[2] - 170, y - 8, B[2] - 40, y + 26)
    d.rounded_rectangle([v * S for v in pill], 17 * S, fill=ORANGE)
    text(d, ((pill[0] + pill[2]) / 2, y + 9), "Jouw keuze", font("Inter-SemiBold.otf", 17), CREAM, anchor="mm")
    finish(img, path)


def webteksten(path):
    img = background()
    d = ImageDraw.Draw(img)
    title_block(d, "WEBSITE EN CONVERSIE", ["WEBTEKSTEN", "SCHRIJVEN DIE", "VERKOPEN"], 268)

    lab = font("Inter-SemiBold.otf", 18)
    body = font("Inter-Medium.otf", 24)
    head = font("Inter-Bold.otf", 34)
    small = font("Inter-Regular.otf", 19)

    # kaart 'voor': vage wij-tekst, doorgestreept (donker)
    A = (1000, 70, 1490, 370)
    card(img, A, CARD_DARK, edge=CARD_EDGE)
    d = ImageDraw.Draw(img)
    text(d, (A[0] + 40, A[1] + 42), "VOOR", lab, (170, 196, 186), spacing=1.8)
    lines = ["Wij zijn een innovatief bedrijf", "met passie voor kwaliteit en", "oog voor detail."]
    for i, s in enumerate(lines):
        y = A[1] + 98 + i * 38
        x1 = text(d, (A[0] + 40, y), s, body, (150, 178, 170), anchor="lm")
        d.line(((A[0] + 38) * S, y * S, (x1 + 2) * S, y * S), fill=ORANGE, width=3 * S)
    check(d, A[0] + 54, A[1] + 232, 13, False)
    text(d, (A[0] + 82, A[1] + 232), "Over jezelf, niet over de klant", font("Inter-Medium.otf", 21), WHITE, anchor="lm")

    # kaart 'na': klantgerichte kop + knop (crème)
    B = (870, 410, 1380, 780)
    card(img, B, CREAM)
    d = ImageDraw.Draw(img)
    text(d, (B[0] + 40, B[1] + 42), "NA", lab, INK_SOFT, spacing=1.8)
    text(d, (B[0] + 40, B[1] + 80), "Lekkage aan je dak?", head, INK)
    text(d, (B[0] + 40, B[1] + 124), "Binnen 24 uur een dakdekker", font("Inter-Regular.otf", 23), INK_SOFT)
    text(d, (B[0] + 40, B[1] + 156), "aan de deur. Vaste prijs vooraf.", font("Inter-Regular.otf", 23), INK_SOFT)
    btn = (B[0] + 40, B[1] + 212, B[0] + 300, B[1] + 266)
    d.rounded_rectangle([v * S for v in btn], 27 * S, fill=ORANGE)
    text(d, ((btn[0] + btn[2]) / 2, (btn[1] + btn[3]) / 2 + 1), "Plan een inspectie", font("Inter-SemiBold.otf", 21), CREAM, anchor="mm")
    y = B[1] + 304
    d.line(((B[0] + 40) * S, (y - 14) * S, (B[2] - 40) * S, (y - 14) * S), fill=(222, 216, 204), width=2 * S)
    x = B[0] + 40
    for s in ["Probleem", "Belofte", "Actie"]:
        check(d, x + 13, y + 28, 12, True)
        x = text(d, (x + 34, y + 28), s, font("Inter-Medium.otf", 20), INK, anchor="lm") + 36
    # klein lime label '9 regels'
    tag = (B[2] - 170, B[1] + 26, B[2] - 40, B[1] + 66)
    d.rounded_rectangle([v * S for v in tag], 21 * S, fill=LIME)
    text(d, ((tag[0] + tag[2]) / 2, (tag[1] + tag[3]) / 2 + 1), "9 regels", font("Inter-Bold.otf", 19), INK, anchor="mm")
    finish(img, path)


if __name__ == "__main__":
    out = sys.argv[1] if len(sys.argv) > 1 else "."
    os.makedirs(out, exist_ok=True)
    webdesigner(os.path.join(out, "webdesigner-of-webdesign-bureau.jpg"))
    webteksten(os.path.join(out, "webteksten-schrijven.jpg"))
