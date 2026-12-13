# Relaunch: visual identity brief

13 December 2026. This brief builds on the approved logo kit (`logo/kit/`, direction A · Shift), the positioning in `brand-story.md` and the naming decision in `naming.md`. It is written for a designer who hasn't seen Relaunch before.

**In one line:** Relaunch is a WooCommerce migration plugin for agencies. It moves a client's products, customers and orders into the rebuilt store, then hands the client a signed report proving nothing went missing. The guarantee is "Verified, or you don't pay".

**Audience:** agency owners who sign the quote and own go-live day, and the developers who run the migration. They are technical and sceptical, and they live in wp-admin, terminals and GitHub. They trust what they can check.

---

## 01 · Identity strategy statement

Relaunch should look like the calmest thing in a stressful week. Every visual decision expresses one idea, *same data, new structure, nothing lost*, through exact geometry, a quiet palette and numbers you can check. The identity earns trust the way a good audit does: with precision, plain evidence and no theatre. The identity is not loud, playful or decorated. Where competitors use rockets and progress bars, Relaunch shows a clean cut and a match.

---

## 02 · Logo direction (approved)

**Primary direction:** a symbol plus a wordmark. The symbol, "Shift", is a circle cut horizontally, with the top half moved right and the bottom half moved left. The wordmark is "relaunch" in lowercase Inter Display Bold at −2% tracking, outlined.

**Character:** precise, calm and confident. The mark should feel *engineered*, never *animated*: a rebuild that is already finished, not one still in motion.

**Style notes:**
- Constructed from pure geometry: one radius and one straight cut.
- Flat colour only, with no strokes, gradients or shadows.
- Two tones whose meaning is fixed: green is the part that moved, ink is the data that stayed whole.
- A dedicated small cut for anything under 32 px, with a wider gap.

**Avoid:**
- Arrows, rockets, ticks and checkmarks.
- Cloud icons, database cylinders and sync-loop circles.
- WordPress blue (#2271B1) and Woo purple (#7F54B3).
- Any version where the halves meet again.
- Animating the halves into a spinning "loading" pie.

**Three logo references:**
1. **Mastercard.** Meaning comes entirely from the relationship between two simple circles. Borrow its confidence that one geometric relation is enough, with no extra detail.
2. **Deutsche Bank** (Anton Stankowski's slash in a square). A single diagonal says growth inside a stable frame. Borrow the idea of one decisive movement contained by a strict form.
3. **Linear.** A sharp geometric mark used quietly on dark, precise interfaces. Borrow how it lives in product UI: small, single-colour, comfortable on near-black.

---

## 03 · Colour palette

**Primary: Relaunch Green `#0B7A5E`** (5.3:1 on white). This green is the colour of *verified*. It signals checks passing without the neon of "success" UI. It is deep and slightly blue-shifted, so it reads as calm and institutional rather than eco or fintech-lime.

**Secondary and supporting colours:**

| Role | Name | Hex | Use |
|---|---|---|---|
| Text, dark backgrounds | Ink | `#14171F` | Wordmark, body text, dark sections, the report cover |
| Accent on dark | Bright Green | `#34C79A` | The symbol's top half on ink, highlights in dark UI (8.4:1 on ink) |
| Tint background | Mist | `#E7F2EE` | Callouts, "verified" panels, table header rows |
| Page background | Paper | `#FAFAF7` | Site and report pages. Warmer than pure white, so long reports are easier to read |
| Secondary text | Slate | `#5B6170` | Captions, labels, metadata (6.2:1 on white) |
| Lines | Rule | `#E3E5E8` | Borders, dividers, table rules |

**Report status colours** (functional only, never decorative):

| Status | Hex |
|---|---|
| Match | Relaunch Green `#0B7A5E` |
| Warning | Amber `#9A5B00` |
| Mismatch | Red `#B42318` |

**Colour personality:** cool, quiet and trustworthy, like a well-lit server room or an auditor's office. Green appears seldom, so that it carries meaning when it does.

**Usage rules:**
- Aim for roughly 70% Paper or white, 20% Ink and 10% green.
- Use green for the one thing that matters on a screen: the primary button, the "Verified" stamp or the matching total.
- Never put Relaunch Green on Ink: it is too dark there, so use Bright Green.
- Never use Bright Green on white for text (2.1:1).
- Never mix the status colours into marketing graphics.

**Palette type:** monochromatic green with neutral ink, plus functional status colours.

---

## 04 · Typography

**Primary typeface: Inter and Inter Display** (SIL Open Font License, free).
- Inter Display is set in Bold or Semibold at −2% tracking for headlines, and it matches the wordmark.
- Inter Regular and Medium are used for UI and body text.
- The family is neutral, highly legible at small sizes in wp-admin, and has tabular figures (enable `tnum`).

**Secondary typeface: JetBrains Mono** (SIL Open Font License, free).
- Use it for anything the user can check: verification IDs, field names, counts, CLI commands and diffs in the report.
- Mono signals "this is data, not copy". This is where the proof lives.

**Type personality:** an engineer who writes clearly. Mostly sans with tight headlines, and mono that appears exactly where precision matters.

**Usage hierarchy (web, desktop):**

| Level | Typeface | Size / line height | Notes |
|---|---|---|---|
| H1 | Inter Display Bold | 56/60, −2% | One per page. Sentence case. |
| H2 | Inter Display Semibold | 32/38, −1.5% | |
| H3 | Inter Semibold | 20/28 | |
| Body | Inter Regular | 17/28 | Max 68 characters per line |
| Labels | Inter Medium | 13/18, +4%, uppercase | Slate colour |
| Data | JetBrains Mono Regular | 14/22 | Tabular figures. Always used for IDs, counts and field keys. |

**Avoid:**
- Serif display faces (they read as editorial or lifestyle).
- Rounded "friendly SaaS" faces such as Nunito or Poppins.
- Condensed sports type.
- Script fonts.
- Mono for whole paragraphs.
- All-caps headlines.

---

## 05 · Imagery and photography style

**Overall aesthetic:** documentary and product-first. The product *is* the imagery: real admin screens, real report pages and real terminal output, shown crisply on Paper or Ink.

**Subject matter:**
1. **Product shots.** Screenshots of the mapping screen, the field check and the Verified report, cropped tight, at 1:1 pixel density, with no fake browser chrome beyond a minimal bar.
2. **The work.** Occasional photography of real agency desks: two monitors, a staging site next to a live one, a printed report with a pen. Always real people from real agencies, shot in natural light, never posed handshakes.
3. **Abstract "shift" graphics.** Split-and-offset geometry built from the logo for section breaks and social backgrounds (see section 06).

**Colour treatment:**
- Photography is natural, slightly cool, with lifted blacks and moderate contrast.
- Desaturate busy backgrounds so the product or the paper is the brightest thing in frame.
- Never apply colour grading that pushes green into skin tones.

**Avoid:**
- Stock "team high-five" and handshake photos.
- Rockets, launch countdowns and fireworks (the name invites them, so resist).
- Glowing data streams and isometric server stacks.
- AI-generated people.
- Mockups of devices nobody uses for wp-admin, such as phones held at angles.

---

## 06 · Iconography and illustration

**Icon style:**
- Line icons on a 24 px grid with a 2 px stroke.
- Butt caps and miter joins, matching the flat cut of the logo.
- Geometric, with 2 px corner radii at most. Lucide is a good base set; trim the end caps where they clash.

**Weight:** regular (2 px at 24 px, scaled proportionally). Filled versions are used only for active states.

**Personality:** functional and utilitarian. Icons label things; they don't decorate. The only "branded" graphic is the **shift device**.

**The shift device** (the key brand graphic):
- Any shape (a bar, a table row, a photo or a section block) can be cut horizontally and offset, top half right, the way the logo is.
- **Before/after:** the old value on the bottom half and the new structure on the top.
- **Section dividers:** a full-width rule with a short offset step in it.
- **Social backgrounds:** large cropped halves of the symbol bleeding off the edge.
- The offset is always 8% of the shape's width, and the gap is always 10% of its height. These are the logo's ratios.

**Illustration (optional, sparing):** a one-line drawing (the continuous-line studies in `logo/code-drawing/`) in Ink or Bright Green. Use it only for the About page and explainer graphics, to show "old store → new store, never lifted".

---

## 07 · Design principles

**Show the proof.** If a claim can be backed by a number, a field or a screenshot, show that instead of an adjective. Every page should have at least one checkable artefact: a count, a report excerpt or a log line.

**One cut, not many.** The identity has one gesture, the split and offset. Use it decisively, once per composition, and keep everything else still and grid-aligned.

**Calm under pressure.** Our users meet us in a stressful week, so layouts get generous whitespace, one primary action per screen and no motion they didn't ask for. Animations are limited to 200 ms ease-out transitions; nothing loops.

**Green means verified.** Colour is a signal, not decoration. If something is green, it passed; if nothing passed, nothing is green.

---

## 08 · Brand expressions

**Website (relaunchwp.com or similar):**
- Paper background with an Ink hero.
- H1 "Verified WooCommerce relaunches." in Inter Display Bold, with the reversed horizontal lockup at 32 px high in the nav.
- Below the fold, a real Verified report page set at an angle-free crop, with the matching totals highlighted in Mist.
- Pricing in tabular figures, with no strike-through "was" prices.

**Plugin UI (wp-admin) and WordPress.org listing:**
- Stay native to WordPress: use core components and spacing, and add only the green primary button and the small-cut symbol (20 px) in the admin menu.
- Listing banner (1544 × 500): Ink background, a large cropped symbol bleeding off the right edge, and the wordmark plus one line, "Every field moved. Proof that nothing was lost."
- Plugin icon: the app-icon tile at 256 px.

**The Relaunch Verified report (the hero touchpoint):**
- **Cover:** Ink, with the reversed stacked lockup, "Verified" beneath it in Bright Green, then the client store name and verification ID in JetBrains Mono.
- **Inner pages:** Paper, with one summary table per data type (expected / found / matched), status colours only in a narrow left column, and a QR code or link to verify the report on a subdomain.
- It must print cleanly in black and white: status is also marked with words (MATCH / WARNING / MISMATCH), never with colour alone.

**Social media (LinkedIn first, X/Bluesky second):**
- Avatar: the app-icon tile.
- Posts are one idea each: either a report excerpt or number on Paper, or a shift-device graphic on Ink with a short Inter Display headline.
- Use agency case-study quotes only with real names and permission.
- No memes, rockets or countdown graphics.

**Presentations and pitch decks (agency partners, webinars):**
- 16:9 with an Ink title slide and Paper content slides.
- One message per slide in H2 size, numbers in JetBrains Mono, and the shift device as a section divider.
- The small symbol bottom-left on content slides, and no logo on the title slide's body (the lockup sits top-left).

**Business cards and stationery (light use):**
- Two-sided 85 × 55 mm: front Ink with the reversed symbol centred, back Paper with the name, role and email in Inter, and the URL in JetBrains Mono.
- Uncoated 400 g stock; no foil, because it contradicts "calm".

---

### Open items
- Proof the palette (especially Mist and Paper) on the actual report printout.
- Choose the final domain before the site and banner are built.
- The trademark search for "Relaunch" and "Relaunch Verified" is still outstanding.
