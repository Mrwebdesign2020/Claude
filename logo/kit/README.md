# Simplified Admin for WooCommerce — logo kit v1.0

**Concept:** the Folded S. Three admin rows folded neatly into one S inside a calm tile.
Figma brand guide + logo kit (11 chapters, components, colour variables, Brand/… text styles): https://www.figma.com/design/btlfBpyiSk329il0mjps4v

## Files
| Folder | What |
|---|---|
| `masters/` | Vector masters (SVG, all text outlined): `symbol-*`, `symbol-small-*` (≤ 24 px), `lockup-horizontal-*`, `lockup-stacked-*`, `wordmark-*` in colour / black / white |
| `png/` | Transparent PNGs of the symbol (1024) and lockups (1600 wide) |
| `icons/` | `wp-menu-icon.svg` (20 × 20, one fill) + `wp-menu-icon.base64.txt` for `add_menu_page()`, `favicon.svg`, `app-icon.svg` |
| `web/` | `favicon.ico` (16/32/48), `favicon-16/32/48.png`, `icon-180/192/512.png`, `favicon.svg` |
| `wporg/` | WordPress.org assets: `icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png` (+ SVG sources). Copy them to the plugin's SVN `/assets` folder. |

## Colour
| Name | Role | HEX | RGB | CMYK (coated, proof first) | Pantone (nearest) |
|---|---|---|---|---|---|
| Teal | Primary, logo | #0B5C63 | 11 92 99 | 90 40 45 25 | ≈ 7721 C |
| Ink | Text, one-colour logo | #16181D | 22 24 29 | 75 65 55 80 | ≈ Black 6 C |
| Paper | Background | #F7F5F2 | 247 245 242 | 2 2 4 0 | ≈ 663 C |
| Blush | Warm surfaces | #FFE3DD | 255 227 221 | 0 12 10 0 | ≈ 7604 C |
| Berry | Accent, ≤ 3 % | #A3123F | 163 18 63 | 20 100 65 15 | ≈ 7636 C |
| Slate | Secondary text | #5B6670 | 91 102 112 | 60 45 35 20 | ≈ Cool Gray 10 C |
| Teal light | Tints | #E3F0F0 | 227 240 240 | 10 0 4 0 | ≈ 9520 C |

Contrast: white on teal 7.7:1 · teal on blush 6.3:1 · slate on white 5.9:1 · ink on white 17.8:1.

## Type
- Logo: Inter Display Semi Bold (name, tracking −1.2) + Medium (descriptor), outlined. Never retype the wordmark.
- Brand: Inter. Inside the plugin: WordPress's system font stack.

## Rules
- **Clear space:** x on every side, where x = the height of one slot (1/6.5 of the symbol's height).
- **Minimum size:** horizontal 120 px / 30 mm · stacked 80 px / 20 mm · symbol 16 px (small cut below 24 px).
- **Backgrounds:** white, paper, blush (colour logo); teal or ink (white logo). No busy photos or low contrast.
- **Don't:** recolour (least of all to WooCommerce purple), stretch, rotate, add effects, retype the wordmark.
- **Naming:** "Simplified Admin for WooCommerce" on first mention, then "Simplified Admin". Never "Woo…" names.
- **White label:** with white label on, our logo is removed entirely and the agency's takes its place. Never mix the two.

## Construction
Grid unit 16 · tile 208 × 208, radius 48 · three bars of 48, two slots of 32 with round ends (r 16) · each slot stops 48 from the far edge.
Reversed: slots 34. Small cut: slots 40, radius 44.

## Open items
- Trademark search for name and mark (not done; use a professional search, e.g. EUIPO/BOIP + reverse image search).
- CMYK/Pantone values are starting points: proof before printing.
- Inter / Inter Display: SIL Open Font License, which allows logo use.
