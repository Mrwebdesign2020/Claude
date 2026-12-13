"""Assemble the drawn step-by-step hero GIF from hero.py --stages frames.
python3 hero.py out/hero-stage@2x.png --stages /tmp/hero_stages
python3 make_gif.py /tmp/hero_stages out/hero-drawn.gif [width]
Stage names: 'mv_*' are in-between motion frames (hard cuts), the rest are key stages (short hold).
"""
import sys, glob, os
import numpy as np
from PIL import Image

src, out = sys.argv[1], sys.argv[2]
WIDTH = int(sys.argv[3]) if len(sys.argv) > 3 else 960
files = sorted(glob.glob(os.path.join(src, '*.png')))
names = [os.path.basename(f)[3:-4] for f in files]


def duration(name):
    if name.startswith('mv_cursor'): return 45
    if name.startswith('mv_'): return 50
    return {'blank': 500, 'hold_standard': 1400, 'cursor': 120, 'click': 300, 'final': 3000}.get(name, 280)


frames = []
for f in files:
    im = Image.open(f).convert('RGB')
    frames.append(im.resize((WIDTH, round(im.height * WIDTH / im.width)), Image.LANCZOS))

# one shared palette: forced brand colours + median cut over a weighted sample (saturated / last frame boosted)
BRAND = ['#f7f5f2', '#18181b', '#0b5c63', '#ffffff', '#e3efee', '#1f9d6b', '#6f767a', '#9a9fa3', '#e7e4de',
         '#efede8', '#ede3d1', '#9fb6bd', '#232327', '#e9dcc4', '#ff5f57', '#febc2e', '#28c840', '#3ccf91']
samples = []
for i, im in enumerate(frames):
    a = np.asarray(im).reshape(-1, 3)[::7]
    sat = a.max(1).astype(int) - a.min(1)
    w = 1 + (sat > 40) * 4 + (i == len(frames) - 1) * 3
    samples.append(np.repeat(a, w, axis=0))
S = np.concatenate(samples)
S = S[np.random.default_rng(0).choice(len(S), min(len(S), 400_000), replace=False)]
side = int(np.ceil(np.sqrt(len(S))))
pad = np.zeros((side * side, 3), np.uint8); pad[:len(S)] = S; pad[len(S):] = S[0]
mc = Image.fromarray(pad.reshape(side, side, 3)).quantize(256 - len(BRAND), Image.Quantize.MEDIANCUT)
pal = [int(h[i:i + 2], 16) for h in BRAND for i in (1, 3, 5)] + mc.getpalette()[:3 * (256 - len(BRAND))]
P = np.array(pal, np.int32).reshape(-1, 3)


def quant(im):
    """exact nearest palette colour (numpy, per unique colour)"""
    a = np.asarray(im).reshape(-1, 3)
    key = (a[:, 0].astype(np.int32) << 16) | (a[:, 1].astype(np.int32) << 8) | a[:, 2]
    u, inv = np.unique(key, return_inverse=True)
    uc = np.stack([(u >> 16) & 255, (u >> 8) & 255, u & 255], 1)
    idx = np.empty(len(u), np.uint8)
    for s0 in range(0, len(u), 4096):
        d = ((uc[s0:s0 + 4096, None, :] - P[None]) ** 2).sum(-1)
        idx[s0:s0 + 4096] = d.argmin(1)
    q = Image.fromarray(idx[inv].reshape(im.height, im.width), 'P')
    q.putpalette(pal)
    return q


qs = [quant(im) for im in frames]
durs = [duration(n) for n in names]
# merge identical consecutive frames (Pillow would merge them anyway and drop a duration)
outq, outd = [qs[0]], [durs[0]]
for q, d in zip(qs[1:], durs[1:]):
    if np.array_equal(np.asarray(q), np.asarray(outq[-1])): outd[-1] += d
    else: outq.append(q); outd.append(d)
outq[0].save(out, save_all=True, append_images=outq[1:], duration=outd, loop=0, optimize=False, disposal=1)
print(out, len(outq), 'frames', f'{sum(outd) / 1000:.1f}s', f'{os.path.getsize(out) / 1e6:.2f} MB')
