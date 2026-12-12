# Brand: checked against the brand guide in Figma

**Status: agreed on 12 Dec 2026; Figma and the brand page updated.**

*12 Dec 2026. Starting point: the existing **Brand guide & logo kit v1.0** in Figma (file `btlfBpyiSk329il0mjps4v`: 11 pages, from brand strategy to usage guide). It is checked against what was agreed since: positioning, offer v2, the CFO setup with automated support, and the marketing plan. This document doesn't replace the guide. It lists what holds, what has to change, and the checks still open.*

## Verdict in one paragraph

**The brand guide holds up. Keep it.**
- The name, the Folded S logo, the teal/paper/blush palette with berry as accent, Inter, the "calm, clear, trustworthy" voice and the white-label rules all fit the agreed strategy. The guide's own rule, "quiet inside WordPress so white label can take over", is exactly what the agency offer needs.
- **The words have fallen behind the decisions.** The positioning text is the old one. Templates say "Pro" where there are now four plans. The deck uses the old 29× value figure. Two templates invite placeholder quotes and numbers that must never ship as-is. The licence email promises "a person on our team answers", which no longer matches automated support.
- **The brand page I published earlier uses different colours and a different font** from the guide. It should follow the guide.

## 1. What holds (no change)

| Element | In Figma | Why it fits |
|---|---|---|
| Name | **Simplified Admin for WooCommerce**, then "Simplified Admin"; never "Woo…" | Descriptive. It tells an agency what it is in WordPress.org search (marketing position B). "for WooCommerce" at the end follows WordPress.org's rule against names that start with a trademark |
| Logo | The Folded S: three admin rows folded into an S; small cut for ≤ 24 px; no cart or bag | Different from every competitor; works as a 16 px favicon and in the WordPress menu |
| Colour | Teal #0B5C63 · Ink #16181D · Paper #F7F5F2 · Blush #FFE3DD · Berry #A3123F (≤ 3%) · Slate #5B6670 · Teal light #E3F0F0 | Away from WooCommerce purple, WordPress blue and Shopify green. The free "Shopify-like" competitors lean on Shopify's look; we don't |
| Contrast | Approved pairs in the guide | **Re-checked: all claims are correct** (white/teal 7.7, ink/white 17.8, teal/blush 6.3, teal/paper 7.1, slate/white 5.9, white/berry 7.7). Added: slate on paper 5.4 (AA), berry on paper 7.1, ink on paper 16.3 |
| Type | Inter Display (logo, outlined), Inter (brand), WordPress system fonts inside the plugin | Inter is free under the SIL Open Font License ([rsms.me/inter](https://rsms.me/inter/), Google Fonts). Using system fonts inside WordPress keeps it native and white-label-friendly |
| Personality | Calm, clear, trustworthy, friendly-firm, makers. Not revolutionary, AI-powered, techy, loud, anti-WooCommerce or cute | Matches the agreed values ("clarity over cleverness", "a good neighbour", "built by makers") |
| Audiences | Agencies and freelancers first, store owners second, developers third | Matches the marketing plan: agencies pay, store owners are the channel |
| White label | Our logo disappears completely; the agency's logo takes the same 20 px slot | This *is* the paid product. Keep it strict |
| Words to avoid | "Shopify-killer", "Woo", jargon, renamed WooCommerce concepts | Matches the "a good neighbour" value and the competitor gap (don't lead with the look) |

## 2. What has to change in Figma

| # | Where | Now | Change to | Why |
|---|---|---|---|---|
| 1 | 01 Brand strategy → Positioning statement | The old statement (agencies *and* store owners, "as easy as on Shopify") | The agreed agency line (below) for paid; keep a short store-owner version for WordPress.org | Marketing position A is agreed; the old one competes on the "Shopify look" |
| 2 | 01 → Pillars | Simple · Safe · Yours | Keep the three; add one line under **Yours**: "set up once, synced to every client store" | Settings sync and handover are the paid core and should show up in the pillars |
| 3 | 01 → Tagline candidates | Three generic options | Use the recommendations in §4 | One tagline for free, one for agencies |
| 4 | 09 Templates → Buttons | "See Pro plans", "Most popular" badge | "See agency plans"; badge "Best for agencies" until real sales data shows which plan *is* most popular | No plan is called "Pro" anymore; "Most popular" must be true (EU unfair-commercial-practices rules) |
| 5 | 09 → Social posts | Rotation: UI tip, beta number, **store-owner quote** (placeholder) | Rotation: UI tip, compatibility-log entry, handover before/after (admin screens only). Quotes only from real, consenting customers, never a placeholder that could ship | The marketing plan's content. No fake testimonials; panel quotes are research |
| 6 | 09 → Social "From the beta: 25 min" | Example figure | Keep the label "example figure" in the layer, and the post can't be published until there is beta data | Real numbers only |
| 7 | 09 → Deck slide | "Value for an agency with 30 stores: about 29× the licence price" | Agency plan (40 sites) at €249: **≈ 47×**, labelled "illustrative, to replace with beta data" | Brand document v2 figures |
| 8 | 09 → Licence email | "Simplified Admin **Pro** is now active… a person on our team answers." | "Your **Studio plan** is active…" (plan name from Freemius). Footer: "Questions? Reply to this email. Our assistant answers how-to questions right away; anything about your store data, billing or a refund goes to a person within one working day." | Plan names from v2; support is automated, and the brand must say so plainly ("trustworthy") |
| 9 | 08 Design principles / 05 Icons | (not changed) | Add a handover-mode icon and a "compatibility log" badge | New touchpoints from the offer |
| 10 | Cover | v1.0 · December 2026 | v1.1 after the changes above | Version control |

**Done on 12 Dec 2026:** changes 1–8 and 10 are made in Figma (guide now v1.1). The social quote template is now a compatibility-log post. The deck shows 47× with "illustrative". The licence email names the Studio plan and describes automated support honestly. Change 9 (new icons) is still open.

## 3. The name: checks

The name is decided and built into the guide, so this is a check, not a new search. All checks are public searches only. A trademark lawyer has to confirm, and nothing is registered until you register it. This is not legal advice.

| Check | Result (12 Dec 2026) |
|---|---|
| WordPress.org slug `simplified-admin` | **Free** (plugin API: "Plugin not found") |
| Confusion with competitors | No plugin named "Simplified Admin" in a WordPress.org search. Nearest: "Admin Management Xtended", "Adminify". Not confusable |
| simplifiedadmin.com | **Taken**: registered 19 Apr 2025, expires 19 Apr 2027 (Verisign RDAP). Don't build on it; watch it if you want it later |
| simplified-admin.com | Looked free in RDAP. **Check and register yourself** |
| simplifiedadmin.nl | Looked free in RDAP (SIDN). **Check and register yourself** |
| Alternatives | `getsimplifiedadmin.com`, `simplifiedadmin.app`, or a page on your agency domain at launch |
| Trademark | "Simplified Admin" is **descriptive**: unlikely to infringe anyone, but also hard to register as your own. Search Nice **class 9** (downloadable software) and **class 42** (SaaS, software services) in: [BOIP Benelux](https://www.boip.int/en/trademarks-register), [EUIPO eSearch](https://euipo.europa.eu/eSearch/), [USPTO](https://tmsearch.uspto.gov/), [UKIPO](https://trademarks.ipo.gov.uk/ipo-tmtext). Your logo (the Folded S) is easier to protect than the words |
| "WooCommerce" in the name | Allowed as "… for WooCommerce" under WordPress.org rules. Read Woo's own trademark guidelines before printing anything |
| Handles | Not checked (no reliable public lookup from here). Check LinkedIn page, YouTube, X: `simplifiedadmin` or `simplifiedadminwp`. LinkedIn and YouTube matter most for the marketing plan |

**If the trademark search turns up a conflict, fallbacks in the same style:** *Clear Admin for WooCommerce*, *Calm Admin for WooCommerce*, *Handover for WooCommerce* (agency-led). The Folded S would need a new letterform for the first two.

**The offer's name:** "Client-Proof Agency Kit" is the name of the paid bundle, not a second brand. Use it as a heading on the plans page and in outreach, never as a logo.

## 4. Voice and promise

**The promise (what customers can count on, every time):**
> Your clients can run their own store, and you can always switch back.

It covers handover and white label (agencies) plus the safety pillar (native data, one click back).

**Taglines (recommend one per use):**
1. **"Hand over stores your clients can actually run."** For agencies: the Pro site, outreach and decks. *Recommended for paid.* It's already in the guide as the agency audience line.
2. **"All of WooCommerce. None of the clutter."** For WordPress.org, the free plugin and store owners. *Recommended for free.*
3. "Your clients' WooCommerce, without the Monday-morning emails." The strongest hook, but too long for a tagline. Use it as a headline.

**Voice: three of the guide's five traits, with do's and don'ts:**

| Trait | Do | Don't |
|---|---|---|
| **Calm** | Short sentences, one idea per screen, room around it | Exclamation marks, urgency colours, fake countdowns |
| **Clear** | WordPress's own words: Publish, Update, Regular price, Variations | Jargon ("CRUD", "leverage"), renamed concepts ("Items") |
| **Trustworthy** | Say what happens if it fails: refund, fix in 5 days, sunset promise, switch back | Claims we can't prove yet ("loved by 1,000 agencies", "#1") |

**Before/after, one line from `pitch.md`:**
- *Before:* "Studio €129 for 10 sites, Agency €249 for 40 sites and Unlimited €499 add the client-proof agency kit: white label with your agency's name, a client handover mode that shows each client only what they need plus a printable 'how your store works' sheet, branded login and emails, and settings you set up once and sync to every client site."
- *After:* "Your clients see only what they need, under your agency's name. Set it up once and it's the same on every client store. From €129 a year for 10 sites."

## 5. The look as a brief

The guide covers colour, type and logo in full (pages 02–04). Only these additions are needed:

- **Colour jobs for the Pro site:**
  - **Teal:** buttons and the one clear next step.
  - **Paper:** background.
  - **Ink:** text.
  - **Blush:** the founding-offer panel and highlights.
  - **Berry:** only for the seats-left number, and only while it is true.
- **Logo:** no new work. The 16 px small cut and the white-label template (`kit/icons/wp-menu-icon.svg`) already cover the plugin. One open item: an app-icon tile for the Freemius checkout and LinkedIn avatar. Use the Symbol, Teal style, on its own.

## 6. The first five touchpoints

| Touchpoint | What it does | Notes |
|---|---|---|
| **1. WordPress.org listing** (the "sign") | Banner: Symbol + "All of WooCommerce. None of the clutter." on teal. First screenshot: the variations table. Readme opens with the 30-variation demo | Position B. No star ratings or install claims until they are real |
| **2. The plugin itself** (the "packaging") | Native WordPress look, system fonts, the 20 px Folded S in the menu; disappears entirely under white label | The guide's "quiet inside WordPress" rule |
| **3. Licence confirmation email** | Template from page 09, with change #8: plan name, "nothing about your store data has changed", honest support line | First moment of trust after paying |
| **4. First LinkedIn post** | "Why an agency built this": a screenshot of the client view next to the normal admin, logo bottom-left, headline up to 8 words | Marketing plan L-11. Use the social template's layout |
| **5. Reply to the first complaint** | See below | Calm, specific, with a way back |

**The reply to the first complaint (template):**
> Thanks for telling us, and sorry it got in the way. Your products and orders are untouched: Simplified Admin never moves WooCommerce data. If you need the standard admin right now, go to Simplified Admin → Switch back; it takes one click.
> We're looking at [the problem] today. If it's caused by a WooCommerce update, our compatibility promise applies: a fix within 5 working days, or a free month on your plan.
> I'll update this thread as soon as there's news. *(Name)*

## 7. Outside Figma: the brand page I made earlier

The page published earlier (`brand-positioning-pricing.html`) uses **teal #0d7680, claret #990f3d, blush #ffe3dc and Libre Franklin**. The guide uses **#0B5C63, berry #A3123F, #FFE3DD, paper #F7F5F2 and Inter**. **Done on 12 Dec 2026:** `page.css` now uses the guide's colours (paper, ink, slate, teal, berry) and Inter, and the page is republished.

Next: `/founder-ops` (how support, releases and the compatibility log run with Claude and automation), then `/founder-launch`.
