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

## Homepage v3, frame 30:205: rebuilt on the BYQ Nextwell template

The v2 direction was rejected. v3 follows the Nextwell template, which was the BYQ recommendation. It keeps the template's section order and its spacing (32px page margins, 120px between sections, 8px radius cards on a lighter panel color, black pill buttons). It also keeps Nextwell's habit of setting the second half of a headline in muted grey. Our brand changes three things: Inter replaces Geist, IBM Plex Mono is used for labels, and the photo backgrounds become teal, blush and light-teal panels.

Sections, top to bottom, with the Nextwell section each one is built from:
1. Nav (bar)
2. Hero (nextwell-hero-7)
3. A row of three features, one per brand pillar
4. Tabbed features (nextwell-tabs-1)
5. Who it's for: three columns, modeled on the template's approach section
6. Plugin logo marquee (nextwell-brands-logos-2)
7. Pricing plus a comparison table (nextwell-pricing-3)
8. FAQ (nextwell-faq-2)
9. Get started (nextwell-cta-1)
10. Footer

Added later as placeholders, in the template's order: a testimonial with an intro and stats (after the three pillars), case studies (after "Who it's for"), and metrics with a help tile (after the case studies). Each one carries a "Placeholder, replace with real content" tag. The quotes, names, logos and numbers are dummies such as 00% and Customer name, so nothing can be read as real proof. Hide these sections until real content exists.

Sample content to confirm before launch:
- Plugin names in the marquee. Real logos need each brand's permission.
- How features are split between the plans in the comparison table.
- Northwind Coffee and the product data.
- The footer links.

## Homepage v3: four sections borrowed from the BYQ UBI template

After reviewing UBI, I kept Nextwell as the base and borrowed four UBI patterns into frame 30:205:

1. **Hero floating card** (from UBI hero-1). A small "Shop Manager view" card sits over the edge of the teal panel, showing the Simple view toggle and "6 of 24 fields shown" (sample values). It's the only element on the page with a shadow, because it's the only one that floats.
2. **Audience tabs** (from UBI's audience tabs). "Who it's for" changed from three columns to Agencies / Freelancers / Store owners tabs. The Agencies pane has copy, three plan features, a "See agency plans" button and a client-sites widget. The client names are sample content. The section now comes after Case studies, so it no longer sits next to the tabbed features section.
3. **FAQ topic tabs** (from UBI faq-1). All questions / Setup / Billing & licenses / Compatibility, added above the question grid.
4. **Sticky comparison header** (from UBI table-1). The header row has a paper background, a bottom rule, and the yearly price for each plan. A Figma annotation marks it as sticky.

New component: **Web/Tab pill** (component set 38:203, Active/Inactive). The audience tabs and the FAQ tabs both use it. The behavior notes (what each tab does, the sticky header, the card's entrance motion) are Figma annotations on the layers.

### Centered hero, icon set and spot illustrations

- **Hero** (30:222) follows UBI's centered layout. The text is centered on top: headline at 72px over two lines, one sentence, and two buttons ("Get it free", "See pricing"). Below it, an 820px admin screen is centered on a teal block. The screen is an illustration with a dark sidebar, a breadcrumb bar, and the Simple variant of Web/Admin view as the content. Two floating cards overlap its edges: a bulk-edit card (€49 → €39, 30 variations) on the left and the Shop Manager view card on the right. All values are sample content.
- **Web/Icon** (component set 41:239): eight icons on a 24px grid with a 1.75px ink stroke, round caps and one teal accent shape each. The icons are Simple, Safe, Yours, Variations, Switch back, Bulk edit, Check and Arrow right.
- **Pillar cards** have spot illustrations in place of the small icons:
  - Simple: a three-field form with an "18 fields tucked away" chip.
  - Safe: the Simple and Standard views linked to one data store.
  - Yours: a mini admin in Northwind Coffee's colors.
- The audience-tab bullets use the new Check icon.

### Section spacing

Every section had 120px of padding at the top and bottom on the same paper background, so each gap between sections added up to 240px. The new rhythm is 56px top and bottom, so 112px between sections:

- Hero: 96px at the top and 48px at the bottom.
- The pillar row has no top padding, so it reads as part of the hero.
- Internal spacers were shortened: 120 → 64, 96 → 64, 80 → 48.

The page went from 12,106px to 10,554px tall.

### Prototype

The prototype's starting point is **"Homepage v3"**, on frame 30:205.

- **Sticky nav:** the nav is pinned to the top while the page scrolls, with an 84px spacer holding its place in the layout. Clicks scroll smoothly to each section: Features → tabbed features, Pricing → pricing, For agencies → audience tabs, Docs → FAQ (for now), and the logo → the top.
- **Buttons:**
  - "Get it free" (nav and hero) → Get started.
  - "See pricing", "See agency plans", "See Studio plan" and "See Store plan" → Pricing.
  - "How it works" → the feature tabs.
  - The "Get it free" and "Choose …" buttons inside sections have no target yet. They'll link to WordPress.org and checkout.
- **Interactive components:** each tab set is a component set that switches state on click with a 0.25–0.3s smart animate:
  - Web/Feature tabs (48:586): Simple view / Variations / White label.
  - Web/Audience tabs (48:888): Agencies / Freelancers / Store owners.
  - Web/FAQ topics (48:1072): All questions / Setup / Billing & licenses / Compatibility.
- **Hover states:** Web/Pill button has a new State property. On hover, Dark turns teal, Light turns lift and Teal turns ink. Web/Tab pill has a Hover state for its Inactive variant.
