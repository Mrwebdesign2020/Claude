# Simplified Admin — homepage illustrations

These are code-drawn UI previews for simplified-admin.com. They were made with the code-drawing skill's Pastel UI library, with no image model. Colours come from the Figma file "Simplified Admin for WooCommerce — Logo kit", page "Homepage".

| File | Figma slot | Size (1x) |
|---|---|---|
| `out/hero-stage.png` / `@2x` | Hero › Stage (node 42:311) | 1376 × 660 |
| `out/tab-simple-view.png` / `@2x` | Feature tabs › Simple view panel | 500 × 512 |
| `out/tab-variations.png` / `@2x` | Feature tabs › Variations panel | 500 × 512 |
| `out/tab-white-label.png` / `@2x` | Feature tabs › White label panel | 500 × 512 |

`out/hero-drawn.gif` (960 × 460, about 1 MB) shows the hero being drawn step by step. | `out/hero-mobile@3x.png` | Homepage (mobile) › Stage crop | 350 × 343 |
| `out/tab-*-mobile@3x.png` | Web/Feature tabs (mobile) panels | 350 × 358 |
| `out/agencies-hero@2x.png` (+ `-mobile@3x`) | For agencies › Stage | 1376 × 660 (350 × 168) |
| `out/agencies-tickets@2x.png` (+ mobile) | For agencies › support tickets | 680 × 460 (350 × 237) |
| `out/agencies-step-{save,apply,logo}@2x.png` (+ mobile) | For agencies › three steps | 384 × 220 (310 × 220) |
| `out/agencies-before-after@2x.png` (+ mobile) | For agencies › before and after | 680 × 398 (350 × 205) |
| `out/features-{simple-view,variations,roles}@2x.png` (+ mobile) | Features › panels | 680 × 520 (300 × 240) |
| `out/features-before-after@2x.png` (+ mobile) | Features › white label before and after | 680 × 414 (300 × 240) |

`out/preview-in-page.png` shows the new art placed into the homepage screenshot.

Re-render (needs Python with numpy, Pillow, and the Inter and JetBrains Mono fonts):

    python3 hero.py out/hero-stage@2x.png
    python3 tabs.py out
    python3 hero.py out/hero-stage@2x.png --mobile out/hero-mobile@3x.png
    python3 agencies.py out
    python3 features.py out

Rebuild the step-by-step GIF:

    python3 hero.py out/hero-stage@2x.png --stages /tmp/hero_stages
    python3 make_gif.py /tmp/hero_stages out/hero-drawn.gif 960
