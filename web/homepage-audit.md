# Homepage audit: Simplified Admin, Figma frame 17:12 (v1)

Audited against the impeccable craft standards and the tasteskill house rules.
Only impeccable's SKILL.md is installed (its scripts and reference files are missing), and tasteskill's
`inspect.mjs` and `lint.mjs` measure HTML pages, so neither could run on a Figma frame. These checks were done
by eye from screenshots at 1440 px.

## Verdict
It's the average SaaS landing page: centred section headings with a small teal label above each, rows of
icon cards, a stock sequence (hero → logos → features → steps → testimonials → pricing → FAQ → CTA), soft 12–24 px
corners everywhere, hairline outlines, and one shadowed device mock. Nothing in it belongs to *this* product
except the copy.

## AI giveaways (tasteskill house rules)
| # | Giveaway | Where |
|---|---|---|
| 1 | Eyebrow labels over every heading ("What you get", "How it works", "Pricing", "FAQ", "From the beta") | 7 sections |
| 2 | Pill badge above the headline ("Free on WordPress.org · Pro from €79") and a pill billing note | Hero, pricing |
| 3 | Icon-topped feature cards, and rows of identical cards | Features bento, testimonials, steps |
| 4 | Index numbering 01 / 02 / 03 | How it works |
| 5 | Monospace numerals ("6 × 5 = 30", step numbers) | Features, steps |
| 6 | Hairline 1 px outlines on cards, chips, inputs and plan cards | Throughout |
| 7 | Resting drop shadow on the product mock | Hero |
| 8 | 12–24 px "soft" corners on every button, card and pill (the weak-site default) | Throughout |
| 9 | Centred headings throughout; text in soft grey | Throughout |
| 10 | Invented proof: three testimonials with made-up quotes and figures | Testimonials |
| 11 | A row of greyed plugin-name pills standing in for a logo wall | Works with |
| 12 | Every section uses the same shape: a centred heading, then a grid | Throughout |

## Craft and technical findings
- **Hierarchy:** 6+ type sizes doing visible work (64, 56, 40, 24, 20, 17, 15, 14). Headings are only about 2.4× the body size.
- **Readability:** much of the running text is 14–15 px slate on paper. It reads as unfinished, and it's below 16 px.
- **Contrast:** passes AA everywhere checked (slate on paper 5.9:1, white on teal 7.7:1, teal on teal-light ≈ 6.3:1).
- **Rhythm:** sections are separated by equal padding only. No section changes field color except two white bands.
- **Responsive:** desktop only; no phone composition exists.
- **Honesty:** testimonials, beta figures and some plan features are invented. A brand built on "Honest" can't
  launch with them.

## The three changes that move it most
1. Replace the stock section sequence with a page built from the product's own material: its screens, its
   switch, its mark.
2. Remove every ornament in the table above, and fill the space with scale and full color fields, not new ornaments.
3. Remove invented proof until real beta feedback exists.

## What v2 does (Figma frame "Homepage v2")
Direction dealt by tasteskill: **Colour chapters**, with the brand palette and type kept (seed 1536082359).
Idea: *the plugin's Simple/Standard switch becomes the page's color chapters.* Every chapter is one flat brand
color, floor to ceiling, and the hero's headline is cut by the seam between two fields, the way the plugin
splits the simple view from the standard one.

## Result (Homepage v2, frame 21:146)

Sections, top to bottom: hero (headline across two fields), three color chapters (variations, switch back, white label), features board, how it works (one card across four fields), stepped pricing, a band per FAQ question, the action tile, and a footer with the mark built from blocks.

- Taken out: eyebrows, pill badges, icon cards, 01/02/03, monospace, hairlines, resting shadows, soft radii, invented testimonials and beta figures.
- Live thing: the Simple/Standard switch in chapter 2 flips in prototype mode.
- Deviation from the direction sheet: the lower headline copy is paper instead of dark teal, because dark teal on teal was hard to read.
- Not checked: tasteskill's inspector and lint read HTML only, so they could not run on a Figma file. impeccable's reference files were missing, so the audit was done by hand.
- Still to do: a phone layout. Replace the sample content (Northwind Coffee, product data, plan feature lines) and confirm the support contact.
