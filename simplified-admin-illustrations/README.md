# Simplified Admin — homepage illustrations

These are code-drawn UI previews for simplified-admin.com. They were made with the code-drawing skill's Pastel UI library, with no image model. Colours come from the Figma file "Simplified Admin for WooCommerce — Logo kit", page "Homepage".

| File | Figma slot | Size (1x) |
|---|---|---|
| `out/hero-stage.png` / `@2x` | Hero › Stage (node 42:311) | 1376 × 660 |
| `out/tab-simple-view.png` / `@2x` | Feature tabs › Simple view panel | 500 × 512 |
| `out/tab-variations.png` / `@2x` | Feature tabs › Variations panel | 500 × 512 |
| `out/tab-white-label.png` / `@2x` | Feature tabs › White label panel | 500 × 512 |

`out/hero-drawn.gif` (960 × 460, about 1 MB) shows the hero being drawn step by step. `out/preview-in-page.png` shows the new art placed into the homepage screenshot.

Re-render (needs Python with numpy, Pillow, and the Inter and JetBrains Mono fonts):

    python3 hero.py out/hero-stage@2x.png
    python3 tabs.py out

Rebuild the step-by-step GIF:

    python3 hero.py out/hero-stage@2x.png --stages /tmp/hero_stages
    python3 make_gif.py /tmp/hero_stages out/hero-drawn.gif 960
