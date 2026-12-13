# Relaunch logo: usage guide

## The idea
A circle cut in two, with the halves shifted. It shows the same pieces in a new structure with nothing lost, which is what Relaunch does for a rebuilt store. The green upper half is the part that moved, and the ink lower half is the data that stayed whole.

## Files
| Use | File |
|---|---|
| Main logo, light backgrounds | `relaunch-horizontal-full.svg` |
| Main logo, dark backgrounds | `relaunch-horizontal-reversed.svg` |
| Narrow spaces (square posts, report cover) | `relaunch-stacked-full.svg` / `-reversed.svg` |
| Symbol only | `relaunch-symbol-full.svg` / `-reversed.svg` |
| Symbol below 32 px (favicon, WP admin menu, small UI) | `relaunch-symbol-small-*.svg` |
| One colour (print, embroidery, laser, fax) | `*-ink.svg`, `*-green.svg`, `*-white.svg` |
| App / PWA / favicon set | `web/` (paste `web/head-snippet.html` into the site `<head>`) |
| PNG versions | `png/` |

Every file is pure vector paths with no live text, so it needs no fonts installed.

## Colours
| Name | HEX | RGB | Use | Contrast |
|---|---|---|---|---|
| Ink | `#14171F` | 20 23 31 | Wordmark, lower half, dark backgrounds | 17.9:1 on white |
| Relaunch Green | `#0B7A5E` | 11 122 94 | Upper half on light backgrounds, links, buttons | 5.3:1 on white (AA text) |
| Bright Green | `#34C79A` | 52 199 154 | Upper half on Ink, accents in dark UI | 8.4:1 on Ink |
| White | `#FFFFFF` | 255 255 255 | Lower half and wordmark on Ink | |

The CMYK and Pantone values below are untested starting points. Proof them on a physical swatch book before printing.
- Relaunch Green: CMYK about 90 / 20 / 65 / 15. Pantone candidates to compare: 3415 C, 7726 C.
- Ink: CMYK about 75 / 65 / 50 / 85, or rich black.

Keep it to two colours. Don't place Relaunch Green on Ink: it is too dark there, so use Bright Green instead.

## Clear space
Leave at least **the height of one half of the circle** free on every side. That is about 0.45 × the symbol's height. On the horizontal lockup at 40 px high, that means roughly 18 px of space around it.

## Minimum sizes
- Symbol: 16 px. Below 32 px, always use the **small cut**, whose gap and offset are widened so the cut stays open.
- Horizontal lockup: 96 px wide on screen, 25 mm wide in print.
- Stacked lockup: 64 px wide on screen, 18 mm wide in print.

## Typography
- The wordmark is Inter Display Bold at −2 % tracking, converted to outlines. Inter is licensed under the SIL Open Font License, which allows logo use.
- For brand text, use Inter for UI and body copy and Inter Display for headings. Never use more than these two styles of the same family.

## Don't
- Don't close the gap, change the offset or put the halves back into one circle.
- Don't swap the colours (ink on top, green below) or recolour the halves outside the palette.
- Don't rotate the symbol, add arrows or ticks, add outlines, shadows or gradients, or use it as a "loading" pie.
- Don't retype "relaunch" in another font or change its letter spacing. Use the supplied files.
- Don't place the full-colour logo on photos or mid-tone backgrounds. Use the white or ink one-colour versions there.

## Sub-brand
"Relaunch Verified" (the report and its badge): use the stacked lockup with the word **Verified** set in Inter Display Semibold, in Relaunch Green or Bright Green, underneath it. Treat it as one unit, and have it checked in the trademark search along with "Relaunch".

## Open items
- Trademark search for "Relaunch" and "Relaunch Verified" in the EU and Benelux, class 9 and 42. This has not been done.
- Proof the CMYK and Pantone values on paper.
- Optional: draw one custom detail into the wordmark so it is more ownable than plain Inter.
