import os, sys
sys.path.insert(0, '/root/.claude/plugins/synced/c7ed2cad-ca70-4a75-b59e-8d2b1ec3f74b_034f6332-ea26-4eca-bfa8-0e5a4b0f66df/code-drawing/skills/code-drawing/lib')
import numpy as np
from lineart import LineArt, AMBER, GOLD
out = sys.argv[1]
la = LineArt(1920, 1080, seed=7)
la.backdrop('night')
S, P = LineArt.smooth, LineArt.poly
# old store: a square, drawn clockwise from its bottom-left corner
A = (640, 470, 860, 690)   # x0 y0 x1 y1
B = (1060, 330, 1280, 550)
lead_in = S([(420, 700), (500, 698), (580, 694), (A[0], 690)])
sqA = P([(A[0], A[3]), (A[0], A[1]), (A[2], A[1]), (A[2], A[3])], r=6)
# leave from inside the bottom edge, rise and cross the gap
bridge = S([(A[2], A[3]), (890, 680), (960, 560), (1010, 470), (1040, 420), (B[0], 400)])
bridge = LineArt.curl(bridge, LineArt.locate(bridge, (975, 520)), 46, span=80, aspect=1.15)
sqB = P([(B[0], 400), (B[0], B[1]), (B[2], B[1]), (B[2], B[3]), (B[0], B[3]), (B[0], 404)], r=6, sharp=(4,))

path, marks = la.chain([('in', lead_in), ('a', sqA), ('bridge', bridge), ('b', sqB)])
la.line(path, width=4.2, pressure=[(marks['bridge'], marks['b'], 0.62)])
la.draw_to(None)
la.accent(la.rect(B[0] + 14, B[1] + 14, B[2] - 14, B[3] - 14, r=3), AMBER)
la.text('RELAUNCH', 960, 850, 44, GOLD, 'display', spacing=14)
la.text('one line from the old store to the new one, never lifted', 960, 902, 22, '#b9ab8a', 'display', spacing=4)
la.save(out)
print('ok')
