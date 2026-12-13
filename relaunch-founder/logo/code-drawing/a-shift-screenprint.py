import sys
sys.path.insert(0, '/root/.claude/plugins/synced/c7ed2cad-ca70-4a75-b59e-8d2b1ec3f74b_034f6332-ea26-4eca-bfa8-0e5a4b0f66df/code-drawing/skills/code-drawing/lib')
import numpy as np
from bauhaus import Bauhaus, YELLOW, RED, BLUE, BLACK
b = Bauhaus(1920, 1080, seed=5, misreg=2.4)
b.paper(margin=60, module=120)
b.marks(targets=[(960, 30), (960, 1050)], bar=(1712, 1040))
b.grid()
# Shift: circle r=260 split horizontally, gap 30, halves offset 54 px (ratio of the vector mark)
cx, cy, r, g, dx = 620, 560, 260, 30, 54
b.pull(b.sector(cx + dx, cy - g / 2, r, 0, 180), BLUE)       # upper half, shifted right
b.pull(b.sector(cx - dx, cy + g / 2, r, 180, 360), RED)      # lower half, shifted left
b.pull(b.bar(cx - r - dx - 40, cy, cx + r + dx + 40, cy, 3), BLACK)   # the cut line
b.text('relaunch', 1010, 520, 150, weight=0.0)
b.text('SAME DATA · NEW STRUCTURE · NOTHING LOST', 1016, 590, 22, spacing=4)
b.text('CONCEPT A · SHIFT — SCREEN-PRINT STUDY', 86, 38, 14, spacing=2)
b.pencil('A/03', 86, 1060, 28, pressure=0.85)
b.save(sys.argv[1])
print('ok')
