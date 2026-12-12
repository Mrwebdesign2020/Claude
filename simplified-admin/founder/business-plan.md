# Simplified Admin for WooCommerce · Business plan

**Verdict: Not yet**

- ✓ Each paying licence-month earns $6.98 before fixed costs (80% contribution).
- ✓ Year 1 operating profit: $437.
- ✗ 3 of 20 simulated buyers buy (15%, the bar is 25%).

| key number | |
| --- | ---: |
| Price | $8.72 a paying licence-month |
| Profit margin at plan | 70% per paying licence-month |
| Break-even | 30 paying licence-months a day |
| Year 1 operating profit | $437 |
| Startup spend | $650 |
| Cash needed before it pays for itself | $1,245 |
| Startup money earned back | not in year 1 |
| Buyer panel | 3 buy · 17 pass |

## The idea

- What it is: a WordPress plugin that gives the WooCommerce admin a Shopify-simple experience (simplified menu, variations editor, product editor, Products list, admin branding, storefront colour/image swatches) without moving any data: everything stays native WooCommerce and the plugin can be switched off at any time.
- Who it is for: first, small and mid-sized web agencies and freelancers (2–25 people) that build and maintain WooCommerce stores, often on fixed-price care plans; second, store owners with many variable products (fashion, shoes, jewellery); third, freelance WordPress developers.
- What it sells, at what price (v2, agreed 11 Dec 2026): a free plugin on WordPress.org (menu, variations editor, basic bulk edit, swatches, product editor, logo and colours) and paid plans per year: Store €59 (1 site), Studio €129 (10 sites), Agency €249 (40 sites), Unlimited €499, each also as a lifetime licence (€149 / €349 / €649 / €1,199). Store adds advanced bulk edit; Studio and up add the Client-Proof Agency Kit: white label, client handover mode, branded login and emails, settings sync, a one-click import from menu-editor, white-label and swatches plugins, and a compatibility promise. (Original v1 pricing was €79 / €169 / €399 / €799.)
- Where and how: online, worldwide (English only at launch). Found through WordPress.org search and reviews and the founder's agency network; Pro sold and licensed through Freemius (recommended); agency partner and referral programme; founding-member offer of 40% off for beta stores and the first 100 agencies.
- Budget and constraints: built by a Dutch web agency (the founder's own) in about 7 weeks with Claude Code, with a WooCommerce-experienced developer reviewing all code that saves product data. v1 covers products, menu, branding and swatches; orders, dashboard, customers and coupons follow in v1.1–v1.2. Must pass WordPress.org review (no locked features or licence checks in the free plugin). Budget in money: not stated.

## Summary

**Verdict: Not yet.** Two of the three checks pass: the money works. The demand check fails: **3 of 20 simulated buyers buy (15%), below the 25% bar.** I didn't lower the bar. The panel is the only evidence of demand so far, and simulated buyers lean agreeable, so 15% is an upper bound, not a floor.

**What has to change before this is a Yes:**
- Real buyers, not more panel runs.
- The founding-seat test in `launch.md` (4–29 January 2027) is the deciding check: **at least 5 paid founding seats from at least 40 agencies contacted.**
- If it falls short, go back to `/founder-offer` (what's in the paid plans) or `/founder-pricing` (the founding price), using the real no's.

### The business

**Simplified Admin for WooCommerce** is a WordPress plugin that makes the WooCommerce admin as simple as Shopify's without moving the store. The free version is on WordPress.org. The paid plans (Store €59 to Unlimited €499 a year) sell the **Client-Proof Agency Kit**: white label, client handover mode and settings sync, sold as a replacement for plugins agencies already pay for. It's for **web agencies and freelancers who run WooCommerce stores on care plans**. Store owners use the free plugin and are a channel, not the revenue.

### The three numbers

All figures are in euros; the tool prints them with a $ sign.
- **Margin:** each paying licence leaves **€6.98 a month (80%)** after Freemius, refunds and the promises.
- **Break-even:** **30 paying licences** at founding prices (18 at list prices). Fixed cash costs are €205 a month: built with Claude, support automated, founder's own time.
- **Year 1:** **+€437** operating profit on about €3,600 revenue. Cash needed at the low point is **about €1,250**. At the v2 target of 235 licences at list prices, it makes about €28k a year.

### What the evidence agrees on, and where it disagrees

**Agreed:**
- The board (3× "fund if", average 4.7/10), the competitor map and both buyer panels agree on four points.
- The agency layer has to carry the business.
- The variations editor wins attention but not payment.
- Trust is the main barrier at launch.
- Leading with a "Shopify look" puts us among free plugins.

**Disagreed:**
- The board saw pricing headroom (a €799 tier). The buyers said the opposite: price was almost never the reason to pass.
- Once trust was assumed, "the free version is enough" became the main barrier. That reshaped the offer.
- After the offer rebuild, "I don't need it" fell from 11 to 5 of 20. "Too young" and "my clients know the normal admin" rose. Those need time and proof, not a better offer.

### The biggest risk

**Too few agencies pay**, which leaves you running a free plugin on your own time.

What's being done:
- The paid founding-seat test runs *during* the build, so the answer comes before the import and the launch campaign take your time.
- Every launch week is tracked against three numbers with "change something" levels.
- The day-30 review compares the real buy rate with the panel and replaces it.

Close behind: **a save bug in AI-written code**. That's why there are tests on every save path, a developer review before 1.0, and the one-click switch back.

### What you need to start

- **Cash:** about €1,250 at worst (`cfo.md`), plus about €300–750 for a one-off legal check of the terms.
- **Time:** about 22 hours a week through launch, then 10–12.
- **The first real test:** the founding-seat page, live on Monday 4 January.

### This week

**Register simplified-admin.com and simplifiedadmin.nl, and check whether Freemius can sell a founding seat before the plugin is released.** The test on 4 January depends on that answer.

*The panel is simulated buyers and every number is a projection. Real customers and real quotes confirm them. Not financial, legal or tax advice.*

## What the board said

11 Dec 2026 · memos in `board/offers.md`, `board/monopoly.md`, `board/product.md`

### The vote

**3 fund if, 0 pass · average score 4.7 / 10**

| Lens | Score | Vote |
|---|---|---|
| Offers | 5 | Fund if |
| Monopoly | 4 | Fund if |
| Product | 5 | Fund if |

The board agrees the pain is real, the "always a way back" design removes the buyer's biggest fear, and the agency channel is a reachable beachhead. Nobody is willing to fund it as it stands, because nothing has been proven yet. Every number in the value story is still an assumption.

### Risks raised by more than one member (most dangerous first)

1. **WooCommerce builds it into core.** (Monopoly, Product; Offers asks too.) WooCommerce's own block-based product editor could ship a simpler product and variations screen. The free tier's reason to exist would shrink overnight, and Pro would be left in crowded categories (branding, bulk edit).
2. **The value is unproven.** (Offers, Monopoly.) The €11,700/year agency model rests on assumed numbers: 45 minutes of support per store, a 40% reduction. If the beta shows a 15% saving, this is a nicer UI, not a must-have.
3. **One broken save loses trust in public.** (Offers, Product.) The promise is "safe". A batch save that corrupts prices or stock on a client store breaks that promise in WordPress.org reviews, in front of both the agency and its client. Two weeks of beta on 3–5 stores and 15 extensions is thin proof.
4. **The free/Pro line.** (Offers; Monopoly sees the upside.) The free plugin delivers the dream outcome, so Pro risks selling extras. The Monopoly lens sees the agency features (white label, per-role menus, settings sync) as the only real switching cost and therefore the right thing to charge for. Both agree: **the agency tier has to carry the business, not single-store owners.**

### Where the board disagrees

- **Scope: too much or too little?** The Product lens says v1 is already a whole admin platform and should be cut to the variations editor and Products list, plus a minimal menu and the way back. The Offers lens says the opposite problem: without orders, "Shopify-simple" is only half delivered, and perceived value drops. Both are right about different buyers. A store owner judges the whole admin. An agency demo is won on variations.
- **Pricing headroom.** The Offers lens asks whether the 25-site plan could be €799. The Monopoly and Product lenses don't question price; they question whether the value is real at all.

### Conditions checklist

These cover the whole pack. Most will be tested by `/founder-competitors`, `/founder-consumer`, `/founder-pricing` and `/founder-cfo`.

**Proof (before 1.0)**
- [ ] Set beta success thresholds *before* the beta starts: at least 2× faster setup of a variable product, a measurable drop in admin support tickets per store, and **zero** data-loss save errors. (Monopoly, Offers, Product)
- [ ] Measure how often beta users fall back to the classic admin or "More settings" (the seam budget). If they fall back often, cut scope rather than add screens. (Product)
- [ ] At least 3 named agency case studies with measured numbers, quotes only with permission. (Offers)
- [ ] Beta interviews: a store owner can repeat the pitch in one sentence without prompting. (Product)

**Offer and pricing**
- [ ] Re-check the agreed Free/Pro split against "the agency tier carries the business". Consider moving more *multi-store* time-savers into the agency tier: settings sync, presets shared across sites, a client-handover mode, later simplified orders. Show the line to 10 agencies before 1.0. (Offers, Monopoly)
- [ ] Add a real guarantee, e.g. a 30–60 day refund tied to support time, and confirm Freemius can run it. (Offers)
- [ ] Put a date on the founding-member offer as well as the 100-agency cap; try to turn it into prepaid annual plans during the beta. (Offers)
- [ ] Test willingness to pay for the 25-site and unlimited plans, including a higher 25-site price. (Offers → `/founder-consumer`, `/founder-pricing`, `/founder-cfo`)

**Focus and experience**
- [ ] Write two experience scripts before more code: a store owner's first five minutes, and the agency's install-brand-handover moment. Every 1.0 feature traces back to one of them. (Product)
- [ ] A one-sentence pitch with no "unlike" and no list. (Product)
- [ ] Decide the 1.0 cut: which screens must be clearly best-in-class at launch, and which (branding, swatches, the full product editor) can follow. (Product; weigh against Offers' concern about partial delivery)

**Durability**
- [ ] Name one compounding asset beyond the UI and put it on the v1.1–v1.2 roadmap ahead of orders and coupons. Candidates: agency settings sync and white label (switching cost), or a maintained compatibility layer for the top extensions. (Monopoly)
- [ ] A written plan for when WooCommerce's block product editor becomes the default: build on top of it, so progress in core makes the plugin stronger. (Monopoly, Product)

**Open numbers nobody has yet**
- [ ] How many agencies with WooCommerce care plans exist and can be reached, and who already sells a "simple admin" to them. (`/founder-competitors`)
- [ ] What share of free installs convert to Pro in comparable plugins, and what the first 100 paying agencies cost to win. (`/founder-cfo`)

### The strongest version the board can see

This is narrower than the pitch, and the board says so plainly. Not "a Shopify-simple admin for everyone who uses WooCommerce", but **the client-proof WooCommerce admin for agencies**. The variations editor is the wedge that wins the demo. The free plugin earns reviews and reach on WordPress.org. Pro is the agency layer: one branded, role-aware admin set up once and synced across every client store, with a handover mode and white label. That layer is what an agency resells in its care plans and won't rip out after training 30 clients on it. Store owners stay welcome, but they are a channel, not the business. It launches only after a beta that proves, with numbers set in advance, that setup is at least twice as fast and support calls drop. It is built to sit on top of WooCommerce's own editor as that matures, not to race it.

## The competition

11 Dec 2026 · facts in `competitors.csv` (17 rows), review notes in `competitor-reviews.md`. Public sources only; every price, rating and quote below was read on the linked page. Reddit could not be fetched, so forum evidence is from WordPress.org and WooCommerce.com.

### The short answer

**The idea is not unique, but the business is still open.** At least seven plugins already sell a "simpler, Shopify-like WooCommerce admin". All of them are small: the biggest has about 1,000 installs. All but one are free, and none has a working agency business. The big installed bases sit next door: menu editors and white-label plugins, with up to 300,000+ installs, are cosmetic only. Variation tools, also up to 300,000+ installs, fix one screen each. The open position is **one trusted, paid, agency-grade product that does both well**. It is not an empty market.

Two things change the board's assumptions:

1. **WooCommerce retired its block-based product editor.** The beta was removed in WooCommerce 11.0, scheduled for 28 July 2026. WooCommerce says it is "not bringing this beta editor back in its current form" ([source](https://developer.woocommerce.com/2026/06/02/product-editor-beta-retiring/)). Our decision to build on the classic edit screen is now the safe choice.
2. **WooCommerce's next move is the Products list, including variations.** A DataViews proof of concept, behind a feature flag, shows variation rows expanding inline, with quick edit and bulk edit. WooCommerce says "Nothing in this post is a release commitment" and names no date ([source](https://developer.woocommerce.com/2026/05/21/reimagining-catalog-management/)). The platform risk has moved from the product editor to the Products list and variations table.

### 1. Who is there

Sorted by how directly they compete. Prices are in USD as listed; 1 site per year unless stated.

| Competitor | Type | Price (comparable plan) | What it sells | WP.org rating · installs |
|---|---|---|---|---|
| [BrikPanel](https://wordpress.org/plugins/brikpanel-admin-panel-dashboard-for-woocommerce/) | Direct | Free, every feature, no Pro tier | "Clean, fast, all-in-one cockpit": simplified panel, bulk and variation editing, analytics, abandoned carts | 5.0 (57) · 1,000+ · updated 9 Dec 2026 |
| [Dashify](https://getdashify.com/) | Direct | Pro $3/month per site, marked "Temporarily unavailable" | "A modern, ecommerce-focused admin panel for WooCommerce": restyled orders, Pro adds products and settings | 4.7 (12) · 800+ · last updated June 2025, untested with latest WordPress |
| [Shop Manager (Oxilab)](https://oxilab.dev/shop-manager/pricing/) | Direct | $144.99/yr for 1 site; $419.99 for 5; $949.99 for 100 sites | Front-end shop management dashboard | 5.0 (3) · 70+ |
| [ShopPanel](https://wordpress.org/plugins/shoppanel/) | Direct | Free | Shopify-like ecommerce-only menu, one-click switch back | no ratings · 10+ |
| [Easy Store Management (AyudaWP)](https://wordpress.org/plugins/easy-store-management-ayudawp/) | Direct | Free | Admin trimmed to orders, products, customers | 5.0 (2) · 20+ |
| [StoreSuite](https://wordpress.org/plugins/storesuite/) | Direct | Free ("no feature gates, trials, or upsells") | Front-end shop manager | 5.0 (1) · 20+ |
| SimplyWoo | Direct | not shown | Parallel simplified admin; only source is a [Business Bloomer article](https://www.businessbloomer.com/simplifying-woocommerce-ux-with-a-custom-admin-ui/), domain parked | not verified |
| [WooCommerce catalog management](https://developer.woocommerce.com/2026/05/21/reimagining-catalog-management/) | Built-in (future) | Free, core | DataViews Products table, inline variation rows, bulk edit; proof of concept | n/a |
| [Variation Swatches (GetWooPlugins)](https://wordpress.org/plugins/woo-variation-swatches/) | Indirect | $49 · 5 sites $149 · unlimited $299 | Storefront swatches | 4.8 (926) · 300,000+ |
| [Smart Manager (StoreApps)](https://www.storeapps.org/product/smart-manager/) | Indirect | $199 · 5 sites $249 | "WooCommerce advanced bulk edit", spreadsheet editor | 4.4 (289) · 10,000+ |
| [Bulk Product Editor (WPExperts)](https://woocommerce.com/products/bulk-product-editor/) | Indirect | $49 | Spreadsheet editor, generates variations | not shown |
| [Admin Menu Editor Pro](https://adminmenueditor.com/) | Indirect | $49 · 5 sites $99 · unlimited $179, 1 year of updates | "Make WordPress Simpler and Easier to Use for Clients" | 4.6 (312) · 300,000+ (free) |
| [WP Adminify](https://wpadminify.com/pricing) | Indirect | $47.40 (sale; regular $79) · 5 sites $77.40 | White label, menu editor, admin themes | 4.3 (109) · 6,000+ |
| [uiXpress (UiPress)](https://uipress.co/pricing/) | Indirect | $38.80 one-time (sale; regular $97) · unlimited $158.80 (regular $397) | "Modern WordPress Admin built for the workday" | not on WP.org |
| [White Label CMS](https://wordpress.org/plugins/white-label-cms/) | Indirect | Free | Branding and menu hiding for client sites | 4.7 (114) · 200,000+ |
| [WooCommerce block product editor](https://developer.woocommerce.com/2026/06/02/product-editor-beta-retiring/) | Built-in (retired) | — | Removed in 11.0 | — |
| [Shopify Basic](https://www.shopify.com/pricing) | Substitute | $29/month billed yearly, $39 monthly; 2% fee with third-party payment providers | Migrate the whole store | — |

Other substitutes (no business): train clients and write manuals, custom admin code per client, the agency doing the edits itself.

### 2. Price range

For the paid plans with a yearly 1-site price (Dashify, WP Adminify, Admin Menu Editor, Bulk Product Editor, Variation Swatches, Oxilab, Smart Manager):

| | 1 site per year | Unlimited / agency |
|---|---|---|
| Lowest | $36 (Dashify, $3/month, currently unavailable) | $158.80 one-time (uiXpress, sale) |
| Median | $49 | ~$180–$300 (Admin Menu Editor $179, Swatches $299) |
| Highest | $199 (Smart Manager) | $949.99 for 100 sites (Oxilab) |
| **Ours** | **€79** | **€399 for 25 sites · €799 unlimited** |

Our single-site price is above the median but below the specialist tools (Oxilab, Smart Manager). Our agency plans sit at the top of the market. That is defensible only if one licence replaces two or three of these tools, and if the agency features are clearly worth it. Several rivals sell lifetime licences, so expect buyers to ask for one.

### 3. Positioning map

Axis across: **scope**, from one screen fixed to the whole admin redesigned. Axis up: **business strength**, from free or hobby (no paid tier, few installs) to an established paid product with an agency tier.

```
 established, paid,      Admin Menu Editor · WP Adminify      Smart Manager · Variation Swatches
 agency tier             White Label CMS (free, 200k)          (one screen each, big install bases)
        ▲                uiXpress
        │                                                            ★ open spot:
        │                                                              whole admin + best variations
        │                                                              + paid agency tier + trust
        │                Oxilab Shop Manager (paid, 70+ installs)
 free / hobby,           Dashify (Pro unavailable) · ShopPanel · Easy Store Mgmt · StoreSuite
 few installs                                              BrikPanel (free, 1,000+, strongest direct)
        └──────────── cosmetic / one screen ─────────────────────────── whole admin ──▶
```

WooCommerce core is moving into the bottom right with its DataViews Products list. It is free, slow to arrive and has no date.

### 4. What their customers complain about (ranked)

From WordPress.org reviews (1–3 stars first) and WooCommerce forums. Counts are the reviews and posts read; full quotes in `competitor-reviews.md`.

| # | Complaint | Count | Tools | Evidence |
|---|---|---|---|---|
| 1 | **Crippled free version, upsells, bait and switch** | 8 read, plus 15+ titles | Smart Manager, Variation Swatches | "the free edition only allows me to duplicate a price change to 3 other products" ([link](https://wordpress.org/support/topic/umm-wtf/)) |
| 2 | **Breaks after updates** | 11 | UiPress, Dashify, BrikPanel, Swatches, Adminify | "UI completely broken in the most recent update, found out from all my customers calling me up to complain." ([link](https://wordpress.org/support/topic/avoid-91/)) |
| 3 | **Poor support, refunds refused** | 9, plus 4 titles | Adminify, UiPress, Smart Manager | "multiple times over 10+ days with no helpful response or resolution." ([link](https://wordpress.org/support/topic/pplugin-doesnt-work-as-advertised-no-proper-support/)) |
| 4 | **Buggy, doesn't work as advertised** | 8 | Adminify, Smart Manager, Swatches | [link](https://wordpress.org/support/topic/in-principle-a-great-idea-but-unusable/) |
| 5 | **Slow with many products or variations** | 8 | WooCommerce core, Dashify, BrikPanel, Smart Manager | "4 – 5 minutes per run for 50 variations generated" ([link](https://wordpress.org/support/topic/problem-with-creating-many-variations/)) |
| 6 | **Variation editing missing or cumbersome** | 7 | WooCommerce core, Swatches | WooCommerce itself: merchants need to "inspect and edit variations without clicking into every parent product" ([link](https://developer.woocommerce.com/2026/05/21/reimagining-catalog-management/)) |
| 7 | **Conflicts with other plugins and themes** | 7 | Dashify, Swatches, Adminify, BrikPanel | [link](https://wordpress.org/support/topic/not-working-with-squirrly-seo/) |
| 8 | **Ads, pop-ups and nags, even for paying users** | 3 read, plus 3 titles | Adminify, Swatches | [link](https://wordpress.org/support/topic/pop-up-ads-at-premium-subscription/) |
| 9 | **Hard to undo** | 4 | admin customisers | "I can't find a way to revert everything back to normal." ([link](https://wordpress.org/support/topic/stay-away-80/)) |
| 10 | Cosmetic polish, cluttered UI | 4 (minor) | various | [link](https://wordpress.org/support/topic/use-css-grid-instead-of-flex-for-nav-links/) |
| 11 | Trust and security | thin (3) | Adminify | — |
| 12 | Fear of abandonment | thin (2) | Dashify | [link](https://wordpress.org/support/topic/wonderful-needs-more-attention/) |

What reviewers praise: a modern, Shopify-like admin (BrikPanel, Dashify); fast, hands-on developer support (the main reason the small direct rivals rate 5 stars); "genuinely free"; replacing several plugins at once. Caveat: many Smart Manager and Swatches complaints are 4–11 years old, and BrikPanel's 57 five-star reviews mostly arrived in the last five months.

### 5. The gap

Nobody yet combines these four, and each one is tied to evidence above:

1. **A variations editor that is the best part of the admin.** It should be fast past 100 variations, editable inline, bulk-editable by attribute, and part of a coherent admin. Complaints 5 and 6 show the need, WooCommerce admits the gap, and none of the admin plugins reviewed fills it well. BrikPanel comes closest, for free.
2. **Safety as a product feature, not a promise.** That means not breaking after updates, one click back, native data, and no hidden fields from other plugins. Complaints 2, 7 and 9 are the most common serious ones. Our design principles answer them directly, so they should be in the headline copy, not the FAQ.
3. **An honest free tier.** A useful free plugin with no nags and a clear paid line. Complaint 1 is the biggest theme, and "genuinely free" is a praise theme. This supports the agreed split, with basic bulk edit free. It also argues against nag banners and against a paid wall around anything in the core variations flow.
4. **A real business behind it, built for agencies.** None of the direct rivals has a working agency tier with white label, settings sync and responsive support. Complaint 3 and the fear of abandonment both come down to "is anyone behind this?". The small rivals win their ratings with personal support, so we have to match that.

**What is not a gap:** a "Shopify-like look". Dashify, BrikPanel and ShopPanel already do it for free, and the admin customisers own branding. Leading with the look puts us among free plugins. We should lead with variations, safety and agency features.

### 6. The threat: who could copy us fastest

| Who | How | How fast |
|---|---|---|
| **BrikPanel** | Already free, actively updated, with bulk and variation editing and 57 five-star reviews. It could polish its variations editor and add agency branding. Its "everything free" stance attacks our Pro line directly. | Months |
| **WooCommerce core** | DataViews Products list with inline variation rows and bulk edit. Free and on every store once shipped. No date; performance and extensibility not done. | Unknown, likely 2027+ |
| **GetWooPlugins (Variation Swatches)** | 300,000+ installs of variable-product stores and a paid customer base. Adding an admin variations editor is a natural upsell. | A quarter |
| **WP Adminify / Admin Menu Editor** | Agency audiences and white label already in place. A "WooCommerce simple mode" module is a short step. | A quarter |
| **StoreApps (Smart Manager)** | Owns the bulk-edit buyer; could ship a simpler variations view. | A quarter |

### What this means for the plan

- **Lead with variations and safety.** The look is already free elsewhere.
- **Build the variations table so it can sit on top of WooCommerce's DataViews list when that ships**, not against it. This is the board's "build on top of core" condition, now with a named target.
- **Defend the agency tier with things BrikPanel doesn't do:** white label, settings sync across sites, per-role presets, guaranteed compatibility and fast support.
- **Expect lifetime-deal requests** from buyers used to Smart Manager, Swatches and Adminify. Decide the answer before launch.
- **Re-test €799 unlimited** against an Admin Menu Editor at $179 and Swatches at $299 in `/founder-consumer` and `/founder-pricing`.

## The buyer panel

**3 buy · 17 pass** (15% buy) out of 20 simulated buyers. Seed 392219, so the same cards can be dealt again.

80 of 100 buyers have no valid answer and are left out: P021 (missing), P022 (missing), P023 (missing), P024 (missing), P025 (missing), P026 (missing), P027 (missing), P028 (missing), P029 (missing), P030 (missing).

These are simulated buyers, not customers. Use this to find objections and weak spots, then confirm the big ones with real people before you spend.

### By segment

| group | buyers | buy rate |
| --- | ---: | ---: |
| Freelance WordPress developer looking after 3 to 12 client WooCommerce stores | 7 | 29%  (thin) |
| Owner of a small web agency (2 to 10 people) with 10 to 40 WooCommerce client stores, many on monthly care plans | 7 | 14%  (thin) |
| Owner or operations lead of a mid-sized agency (11 to 25 people) with 40 to 150 WooCommerce client stores | 1 | 0%  (thin) |
| Owner of a WooCommerce store selling clothing, shoes or jewellery with 50 to 800 variable products, managing it yourself | 5 | 0%  (thin) |

### By buying behaviour

| group | buyers | buy rate |
| --- | ---: | ---: |
| Already stacks paid tools | 3 | 33%  (thin) |
| Shopify-curious | 4 | 25%  (thin) |
| Care-plan maintainer | 6 | 17%  (thin) |
| Lifetime-deal hunter | 2 | 0%  (thin) |
| Plugin minimalist | 2 | 0%  (thin) |
| Reads every review | 3 | 0%  (thin) |

### By income

| group | buyers | buy rate |
| --- | ---: | ---: |
| $68,000 to $100,000 | 7 | 29%  (thin) |
| $100,000 and up | 7 | 14%  (thin) |
| under $68,000 | 6 | 0%  (thin) |

### Why they pass

| reason | buyers | in their words |
| --- | ---: | --- |
| trust | 7 | "With 100-odd stores I'd need Unlimited, and €1,199 lifetime for a plugin that's been out six months with 45 reviews is a bet I won't make this week. I'd put the free version on a few staging copies, see if it slows the admin, and wait for a Black Friday or AppSumo-style lifetime deal." (P001) · "Adding an admin-replacing layer to up to 12 client stores is exactly the kind of dependency I avoid, and 45 reviews and six months on the market isn't enough history for me to bet client sites on it. At most I'd put the free version on my own staging copy and watch it through a couple of WooCommerce updates before paying for anything." (P004) |
| habit | 5 | "My clients already know the normal WooCommerce admin, and changing what they see means retraining them, which creates exactly the support calls my care plans are meant to avoid. I'd put the free version on one staging copy and see, but I'm not paying for the agency kit in the first month." (P002) · "My clients already know the normal WooCommerce admin, and changing what they see means support calls and retraining on stores I maintain on fixed care plans. At most I'd put the free version on one staging copy and see; I'm not paying for 40 sites in the first month." (P003) |
| need | 4 | "The free version already gives me the variations editor, basic bulk edit and swatches, which is the part that actually hurts with my clothing range. I'd install it free, run it for a season, and only pay if I find myself missing the percentage price changes and scheduled sales." (P006) · "The variations editor actually hits my weekly pain, but that part is free, so I'd install the free version and see. I already know the normal WooCommerce admin, and % price changes or scheduled sales I can live without for now." (P008) |
| timing | 1 | "I'd install the free version straight away, it probably covers most of what I need for my variations. The €149 lifetime for one site is tempting, but I never pay full price in a normal week; I'd wait for Black Friday or a deal-site offer and maybe grab it then." (P015) |

### Why they buy

| reason | buyers | in their words |
| --- | ---: | --- |
| price | 1 | "If the import really pulls over my menu, white-label and swatch settings, Studio at founding price replaces two licences I already renew and gives me something to show the client who asked about Shopify. I'd test it on a staging copy first, then buy Studio yearly with the 30-day refund as my safety net." (P005) |
| need | 1 | "My Monday mornings are clients asking how to add a size or change a price, and that comes out of my fixed fee. If handover mode and the printable sheet cut even a few of those emails, Studio at €129 a year for 10 sites pays for itself, but only after I've run the free version on one store and on staging first." (P012) |
| convenience | 1 | "Half my Monday is clients asking how to change a variation price or begging to move to Shopify; if handover mode and the variations editor kill those emails across 25 stores, €249 a year is about €10 a store and I can fold it into the care plan. I'd run the free version on a staging copy for a week first, then buy Agency if the import really lets me drop my white-label and swatches licences." (P020) |

### What would flip a no

- A real lifetime deal on Unlimited around €500-600, plus proof on staging that it doesn't slow the admin and the import actually lets me cancel my menu-editor and white-label licences.
- Seeing it on two or three of my own client stores for a couple of months with support calls actually going down, not up.
- Proof on my own staging copies that it actually replaces my menu-editor and white-label plugins one for one, with no measurable admin slowdown, so the net plugin count on client sites goes down.
- A year or more of clean updates across major WooCommerce releases plus a client actually asking to leave for Shopify because the admin is too hard, so it replaces a migration rather than adding a plugin.
- Running a big seasonal sale on the free version and having to change hundreds of variation prices by hand: if scheduled sale prices with rounding to ,95 save me a whole evening, €59 pays for itself.
- Seeing the one-click import move my existing white-label and swatch settings onto a staging copy of a real client store with nothing broken, so I could cancel both old licences and actually spend less.
- If after a month on the free version the images-per-colour and bulk % pricing clearly saved me hours on new collections and sales.
- Another year of steady updates and a few other agencies I trust saying they run it on 20+ client stores without problems.
- If after a month on the free version I see the scheduled sale prices and % price changes actually save me hours around a seasonal sale, I'd pay for Store, probably the lifetime one.
- Seeing it handle a real sale on my store: if the free version proves solid and I can try the paid bulk edit on a staging copy and cancel another paid plugin because of it, I'd buy the Store plan.
- Seeing it hold up for me on the free version through two or three WooCommerce releases without breaking, plus a clear public changelog and roadmap, would get me to buy Studio, probably with the founding 40% off.
- A clear track record: another year of regular updates through big WooCommerce releases, plus a lot more reviews and installs, or a client who is actually about to leave for Shopify and needs the simpler admin right away.

Buyers say they would buy **1.0 times** in the first month on average.

20 buyers gave all four price answers. Run founder-pricing's van_westendorp.py on the answers folder.

## Pricing

*Compiled 12 Dec 2026 from the `/founder-pricing` runs (Van Westendorp on the six-month panel's price answers, per segment, in `pricing/`) and the agreed v2 offer and pricing (`offer-and-pricing-v2.md`). The script printed $; the answers were in €.*

**Price ranges found (acceptable range · balance point / IPP):** store owners €29–99 · €59; freelancers €49–249 · €129; small agencies €80–400 · €199; mid-sized agencies €152–798 · €350. The v2 plans sit inside each range: Store €59, Studio €129, Agency €249, Unlimited €499.

### Agreed v2 pricing


11 Dec 2026 · replaces the Free/Pro split and Pro plans in `brand-positioning-pricing.md` (agreed earlier the same day), based on the board, the competitor research and two buyer panels. Proposal for decision; not yet tested on buyers.

### The decision in one paragraph

Keep the free plugin on WordPress.org. Without it we lose our main way to be found and to earn the reviews that buyers need before they pay. **But add a low step above it: a €59/year Store plan for one shop** (first proposed at €29, raised to €59 on 11 Dec). Rebuild everything above it around what agencies said they would pay for: white label, settings sync across client sites, a client handover mode and a compatibility promise. Sell those plans as *replacing* the plugins agencies already pay for. Five plans become: Free, Store €59, Studio €129 (10 sites), Agency €249 (40 sites), Unlimited €499. Each paid plan also comes as a lifetime licence. Black Friday is planned in as a yearly window.

### Why not drop the free version and start with a low paid plan?

| | Paid-only from €29 | Free + a low paid step (recommended) |
|---|---|---|
| WordPress.org listing | **Not possible.** WordPress.org only hosts plugins that are fully usable for free; no trialware or locked features | Listed: search, installs, reviews |
| Trust (the #1 barrier at launch: 14 of 20 buyers) | Must be earned without reviews, installs or a free try | Free installs and reviews build it; 6-month panel showed trust falling from 70% to 33% of passes |
| Against free rivals (BrikPanel, Dashify, ShopPanel) | A paid newcomer against three free products that already promise a "Shopify-like admin" | Free entry, paid where rivals have nothing (agency layer) |
| Forces a decision on "free is enough" buyers (47%) | Yes, but most would just install a free rival | Partly: the Store step gives single stores a cheap reason to pay |
| Revenue per low-plan customer | At €29: ≈ €25 after Freemius' share and payment fees (check current rates); one 20-minute support ticket wipes out a year's margin | At €59: ≈ €53, enough for light email support |

**Verdict:** a low paid plan works as a *step* above free, not as a *replacement* for free. **€59 is the better step than €29.** For store owners, €59 is the point where as many call it a bargain as call it expensive, inside their acceptable range of €29–€99. €29 sat at the "too cheap to be any good" edge and left no margin for support. The trade-off is that €59 is above their median "bargain" answer (€37), so fewer store owners will convert than at €29. Each one is worth twice as much and costs less to serve per euro.

### The rebuilt plans

The value metric is still the number of sites. What changes is the reason to pay: Free fixes the admin; paid plans fix the *work around it*.

| | **Free** | **Store** | **Studio** | **Agency** | **Unlimited** |
|---|---|---|---|---|---|
| Sites | any | 1 | 10 | 40 | unlimited |
| Per year | €0 | **€59** | **€129** | **€249** | **€499** |
| Lifetime | — | €149 | €349 | €649 | €1,199 |
| For | everyone, via WordPress.org | a store owner | freelancers | small agencies | mid-sized agencies, hosts |
| Simplified menu, switch back any time | ✓ | ✓ | ✓ | ✓ | ✓ |
| Variations editor: templates, table, inline edit | ✓ | ✓ | ✓ | ✓ | ✓ |
| Basic bulk edit (set price, sale price, stock) | ✓ | ✓ | ✓ | ✓ | ✓ |
| Colour and image swatches | ✓ | ✓ | ✓ | ✓ | ✓ |
| Logo and colours in the admin | ✓ | ✓ | ✓ | ✓ | ✓ |
| Advanced bulk edit: % or € adjust, round to ,95, images per colour, scheduled sale prices | – | ✓ | ✓ | ✓ | ✓ |
| Saved product views, advanced swatch styles | – | ✓ | ✓ | ✓ | ✓ |
| **White label** (your agency's name, no trace of ours) | – | – | ✓ | ✓ | ✓ |
| **Client handover mode**: a role preset that shows a client only what they need, plus a printable "how your store works" sheet | – | – | ✓ | ✓ | ✓ |
| Branded login page and WooCommerce emails | – | – | ✓ | ✓ | ✓ |
| **Settings sync**: menu, branding and role presets exported once, imported on every client site | – | – | ✓ | ✓ | ✓ |
| Central sync: push preset changes from one site to all client sites | – | – | – | ✓ | ✓ |
| Per-client branding profiles | – | – | – | ✓ | ✓ |
| **Compatibility promise** (below) | – | – | ✓ | ✓ | ✓ |
| Support | forum | email, 3 working days | email, 2 working days | priority, 1 working day | priority + onboarding call |

What moved compared with the agreed split:
- **Per-role menus and the branded login and emails moved up to Studio.** They are agency features; store owners didn't value them.
- **White label moved from Agency to Studio.** It was the most-named reason to pay (35 of 100 buyers), and freelancers asked for it too.
- **Added:** client handover mode, central sync, per-client profiles and the compatibility promise. These are things only an agency product does, and BrikPanel and the other free rivals don't offer them.
- **The 5-site and 25-site plans are gone.** 10 and 40 sites match the segments: freelancers manage 3–12 stores, small agencies 10–40.

### The offer around it

**Sell it as a replacement.** Every paid page shows what the plan replaces, with the buyer filling in what they pay today. Typical list prices, from our competitor research, 1 site per year unless stated:

| They pay today for | Typical price | Covered from |
|---|---|---|
| Variation swatches premium | $49 (unlimited $299) | Free / Store |
| Bulk variation editor | $49–$199 | Store |
| Admin menu editor or white-label plugin | $47–$179 | Studio |
| Hours of "how do I…" support on care plans | their own number | Studio and up |

Line on the page: *"Cancel two plugins, keep one."* Only use it where it's true for that plan.

**Compatibility promise (Studio and up).** When a new WooCommerce version breaks a Pro feature, we ship a fix within 5 working days, or you get a free month. This answers the second-biggest complaint about rivals ("breaks after updates", 11 sources) and the fear that the plugin gets abandoned. Make sure we can keep it before publishing it.

**Guarantee.** 30-day money-back on every plan (up from 14). Agencies said they would test on a few client stores first, and 14 days is too short for that.

**Lifetime and Black Friday, by design.** In the 6-month panel, 23 of 100 buyers mentioned a lifetime licence and 12 said they wait for a Black Friday or AppSumo-style sale. Lifetime prices sit at about 2.5× the yearly price. Every Black Friday, run up to 40% off lifetime licences for one week only. At that discount, Unlimited lifetime comes to about €720, inside the €600–€800 buyers named. No other discounts during the year, so the sale stays real.

**Founding offer (at launch).** Beta agencies and the first 100 paying agencies get 40% off for as long as they renew, in exchange for a review and a short case study. This turns the discount into the proof the board asked for.

### Pricing check against the panel

Price sensitivity from the 6-month panel (Van Westendorp), per segment. The script prints $; the answers were given in €. Full curves are in `pricing/`.

| Segment | Acceptable range | Least resistance | Bargain = expensive | Old plan | New plan |
|---|---|---:|---:|---|---|
| Store owners (24) | €29–€99 | €50 | €59 | €79: inside | **€59**: on the balance point |
| Freelancers (28) | €49–€249 | €50 | €129 | €169 (5 sites): inside | **€129** (10 sites): on the balance point |
| Small agencies (34) | €80–€400 | €80 | €199 | €399 (25 sites): at the ceiling | **€249** (40 sites): just above balance, well inside |
| Mid-sized agencies (14) | €152–€798 | €153 | €350 | €799: **above** range | **€499**: inside |

The old plans sat at or past the top of every range. The new ones sit in the middle, with more sites per plan, which agency buyers asked for.

### What we give up, and the revenue picture

- **Lower list prices.** The agency plans drop by 38% at both levels (€399 → €249, €799 → €499). That is fine only if more agencies buy. In the panel, price was the reason for just 1 of 99 passes, so the lower prices alone won't sell Pro. The new agency features have to do that.
- **The €59 Store plan is mainly a ladder,** not revenue. It turns some "free is enough" store owners into paying customers and reviewers. Keep its support light (email, 3 working days, docs first).
- Revenue still has to come from the agency plans. Rough shape, to be modelled in `/founder-cfo`: 100 Studio, 60 Agency and 15 Unlimited customers is about €35k a year before fees. Each 10 extra Agency customers adds about €2.5k.

### Still to prove

- [ ] Re-run a quick panel (20 buyers) on this exact pitch to see whether "free is enough" drops. Simulated, so treat it as a check, not proof.
- [ ] Show the plan table to 5–10 real agencies before 1.0 (the board's condition).
- [ ] Confirm current Freemius fees, and whether it supports lifetime and Black Friday pricing.
- [ ] Check that the compatibility promise and 1-day priority support fit our capacity.
- [ ] Build client handover mode and settings sync into the roadmap. They are new scope; the build plan's v1 has neither.


### Per-segment price sensitivity

#### Store owners


24 complete answers. Simulated buyers: use this to pick what to test, not as the final word.

| point | price | what it means |
| --- | ---: | --- |
| PMC | €29.08 | below this, too many think it is too cheap to be good |
| OPP | €49.77 | as many say too cheap as too expensive: the least resistance |
| IPP | €59.28 | as many call it a bargain as call it expensive |
| PME | €98.69 | above this, too many say it is too expensive to buy |

**Acceptable range: €29.08 to €98.69.**

Median answers: too cheap €15.00, a bargain €39.00, getting expensive €79.00, too expensive €120.00.

Your current price, €79.00, is **inside** the acceptable range.


#### Freelancers


28 complete answers. Simulated buyers: use this to pick what to test, not as the final word.

| point | price | what it means |
| --- | ---: | --- |
| PMC | €49.24 | below this, too many think it is too cheap to be good |
| OPP | €49.56 | as many say too cheap as too expensive: the least resistance |
| IPP | €128.92 | as many call it a bargain as call it expensive |
| PME | €248.54 | above this, too many say it is too expensive to buy |

**Acceptable range: €49.24 to €248.54.**

Median answers: too cheap €39.00, a bargain €99.00, getting expensive €199.00, too expensive €299.00.

Your current price, €169.00, is **inside** the acceptable range.


#### Small agencies


34 complete answers. Simulated buyers: use this to pick what to test, not as the final word.

| point | price | what it means |
| --- | ---: | --- |
| PMC | €80.25 | below this, too many think it is too cheap to be good |
| OPP | €80.25 | as many say too cheap as too expensive: the least resistance |
| IPP | €199.05 | as many call it a bargain as call it expensive |
| PME | €400.10 | above this, too many say it is too expensive to buy |

**Acceptable range: €80.25 to €400.10.**

Median answers: too cheap €60.00, a bargain €150.00, getting expensive €300.00, too expensive €499.00.

Your current price, €399.00, is **inside** the acceptable range.


#### Mid agencies


14 complete answers. Simulated buyers: use this to pick what to test, not as the final word.

| point | price | what it means |
| --- | ---: | --- |
| PMC | €151.72 | below this, too many think it is too cheap to be good |
| OPP | €152.68 | as many say too cheap as too expensive: the least resistance |
| IPP | €349.96 | as many call it a bargain as call it expensive |
| PME | €797.80 | above this, too many say it is too expensive to buy |

**Acceptable range: €151.72 to €797.80.**

Median answers: too cheap €99.00, a bargain €299.00, getting expensive €600.00, too expensive €999.00.

Your current price, €799.00, is **above** the acceptable range.

## The offer

**Status: agreed on 11 Dec 2026.** Next: `/founder-cfo` (run with the one-click import assumed built and working).

*Built with the Offers lens (a summary of the framework in Alex Hormozi's* $100M Offers*). Sources: the launch panel (20 buyers), the six-month panel (100 buyers), the competitor reviews, the board's conditions and v2 pricing. No CFO numbers exist yet (`founder/numbers.json` is missing), so every cost below is an estimate. Treat it as a first pass until `/founder-cfo` has run.*

### In one paragraph

The product stays the same: a simpler WooCommerce admin, and it stays free. What changes is the paid offer, which is now sold as a **kit that replaces plugins agencies already pay for and cuts the support calls they absorb in their care plans**. It comes with four promises that cost little to keep: test free on staging, money back in 30 days, a fix within 5 working days or a free month, and a sunset promise. We re-tested on the same 20 buyers from the six-month panel. **Buyers moved from 0 of 20 to 3 of 20.** "I don't need Pro" fell from 11 reasons to 5. The objections left are about trust ("six months is too young") and habit ("my clients know the normal admin"). A better offer can only partly fix those. Time and proof fix the rest.

### 1. The problem list (in the buyer's words)

Taken from the panel objections, flip answers and the competitor review themes (`competitor-reviews.md`).

**Before buying**

1. "The free version already does what I need. Why pay?"
2. "Pro is just one more bill on top of the plugins I already pay for."
3. "Six months and 45 reviews is too young to roll out to client stores."
4. "If the developer loses interest in two years, I'm the one ripping it out of 30 stores."
5. "I can't test it on a real client store without paying first."
6. "Free versions are usually crippled to push the upgrade." (top review complaint about competitors)
7. "€1,199 lifetime is a bet I won't take on a young product."
8. "The founding discount is only for agencies, not small stores like mine."
9. "I don't know if it really replaces my menu-editor and white-label plugins, or if I'll end up paying for both."

**During use**

10. "My clients know the normal WooCommerce admin; changing it means retraining them."
11. "It's another plugin on stores that are already heavy. Will it slow the admin?"
12. "Moving my settings from my current plugins takes hours per site."
13. "It touches the product editor and variations, which every other plugin touches too. Conflicts."
14. "Setting it up the same way on 20 client sites is a day of clicking."
15. "Variation editing with hundreds of variations is slow in every tool I've tried." (review theme)
16. "Sale prices across hundreds of variations are still manual work."

**After buying**

17. "It breaks after a WooCommerce update and I fix it at 10 pm for free." (11 review sources)
18. "Support stops answering once you've paid." (review theme)
19. "If it doesn't work out, my money's gone."
20. "Clients still email me on Monday morning asking how to add a size."
21. "If I switch it off, will the store still work?"
22. "Clients keep asking to move to Shopify because WooCommerce feels hard."

### 2. Solutions, scored

Value is to the buyer (1–5). Cost to deliver is 1–5, where 1 is cheap; these are estimates with no CFO numbers. **Keep** means it is in the stack.

| # | Solution | Answers | Value | Cost | Decision |
|---|---|---|---|---|---|
| A | One-click import from the common menu-editor, white-label and swatches plugins | 2, 9, 12 | 5 | 3 (one importer per plugin, then maintenance) | **Keep: bonus 1** |
| B | Paid licences free on unlimited staging/dev sites | 5, 11, 13 | 4 | 1 | **Keep: bonus 2** |
| C | Client handover mode and printable "how your store works" sheet | 10, 20, 22 | 5 | 2 | **Keep: in the core** |
| D | Settings sync from one site to every client site | 14 | 4 | 3 | **Keep: in the core (Agency+)** |
| E | 30-day money-back, no questions | 19 | 4 | 1 (see §4) | **Keep: guarantee** |
| F | Compatibility promise: fix within 5 working days or a free month | 17, 13 | 5 | 2 (see §4) | **Keep: guarantee** |
| G | Sunset promise: last version released with every paid feature unlocked if development stops | 4, 3 | 4 | 1 now (gives up some sale value later) | **Keep: guarantee** |
| H | Fully working free version, no nags, any number of sites | 6, 21 | 4 | 1 (already the plan) | **Keep: the trust base** |
| I | Founding offer: first 100 agencies 40% off while they renew | 7, 2 | 3 | 3 (≈ €4–5k a year of revenue given up, see §4) | **Keep, but review** |
| J | Lifetime licences at ≈ 2.5× yearly | 7 | 3 | 2 (future support with no future revenue) | **Keep** |
| K | Black Friday lifetime week (true, once a year) | 7, 8 | 3 | 2 | **Keep** |
| L | Advanced bulk edit: %, rounding, scheduled sale prices | 16, 1 | 4 | 2 | **Keep: Store plan core** |
| M | Public compatibility log per WooCommerce release | 3, 17 | 4 | 1 | **Add** (cheap trust proof; not in the pitch yet) |
| N | Admin speed check shown on staging (before/after load time) | 11 | 3 | 2 | **Add later** |
| O | Done-for-you migration call per agency | 12 | 4 | 5 (founder time, does not scale) | Drop |
| P | Priority support with a reply SLA | 18 | 3 | 4 | Drop for now; promise "within a working day" only |
| Q | Agency directory listing / referrals | 22 | 2 | 3 | Drop |
| R | Founding discount for store owners as well | 8 | 2 | 2 | Drop; Black Friday covers them |

### 3. The stack

**Name: the Client-Proof Agency Kit** (Studio, Agency and Unlimited). Store owners get **Store Pro**.

- **The core, described by the outcome:** *Your clients manage their own products without emailing you, under your agency's name, on every site, set up once.* In practice: white label, client handover mode with the printable sheet, branded login and emails, settings sync.
- **Bonus 1: Replacement import.** Bring your menu, branding and swatch settings over in one click and cancel those licences. It kills "one more bill" (#2, #9).
- **Bonus 2: Free on staging.** Test on copies of real client stores before anything goes live. It kills "I can't test it first" (#5, #11, #13).
- **Bonus 3: Public compatibility log** (to add). Every WooCommerce release is tested and logged in public. It answers "too young" (#3) with proof instead of claims.
- **Guarantees:** 30-day money-back; compatibility promise (fix within 5 working days or a free month); sunset promise.
- **Urgency, true only:**
  - Founding offer, capped at the first 100 agencies.
  - Black Friday lifetime week, once a year.
  - Never a fake countdown.

The free plugin stays complete and unnagged. It is the trust base the whole offer rests on.

### 4. What the promises cost (estimates, no CFO model yet)

Base: the v2 revenue shape of about €35k a year (100 Studio, 60 Agency, 15 Unlimited).

| Promise | Assumption | Realistic cost | Bad year |
|---|---|---|---|
| 30-day money-back | 5% of new sales refunded (typical for WP plugins; 10% in a bad year) | ≈ €1,750 | ≈ €3,500 |
| Compatibility promise | A miss on the 5-day fix about once every three years, affecting every paid customer for one month (1/12 of yearly) | ≈ €1,000 a year averaged | ≈ €2,900 in the year it happens |
| Sunset promise | Costs nothing while development continues | €0 | Lowers the price a buyer would pay for the business later |
| Free staging use | Licence check skips staging hosts; some abuse | ≈ €300 | ≈ €1,000 |
| Founding 40% | ≈ 60 founding agencies at an average of ≈ €190 a year | ≈ €4,600 a year, recurring | Same |
| **Total** | | **≈ €7,650 (≈ 22%)** | ≈ €12,000 (≈ 34%) |

**Reading:** the guarantees are cheap: about €3k in a normal year, or 8%. The expensive item is the founding discount, because it recurs for as long as those agencies renew. Recommendation: keep "40% off" but cap it at **the first two years**. Buyers still get a real reason to buy early, and the revenue comes back from year 3. The six-month panel's flip answers asked for a low entry price, not a permanent one, so the cap should not cost much demand. That last point is unproven.

Freemius fees (about 7% plus payment costs) come on top. That rate is still unverified.

### 5. Value equation, before and after

Scores out of 10. Before = the six-month pitch (`pitch-v1.md`). After = this offer (`pitch.md`).

| Element | Before | After | What moved it |
|---|---|---|---|
| Dream outcome | 5 | 7 | The core is now described as an outcome ("clients stop emailing you, under your name") instead of features. Handover mode is the reason. |
| Perceived likelihood | 4 | 6 | Staging use, money-back, the compatibility and sunset promises, and the import. Still capped by "six months old"; the compatibility log is the next lever. |
| Time to result | 5 | 7 | The one-click import and settings sync turn a day per site into minutes. |
| Effort and sacrifice | 4 | 6 | Cancelling old licences turns "extra cost" into "swap". Client retraining is still a sacrifice (habit objection). |

### 6. Re-test: the same 20 buyers, same seed

The panel was re-dealt with seed 392219. All 100 cards are identical to the six-month panel. Buyers P001–P020 saw the new `pitch.md`. Mix: 7 freelancers, 7 small agencies, 1 mid-sized agency, 5 store owners.

| | Six-month pitch | This offer |
|---|---|---|
| **Buy** | **0 / 20** | **3 / 20 (15%)** |
| Pass: no need ("free is enough") | 11 | 5 |
| Pass: trust ("too young") | 4 | 7 |
| Pass: habit ("clients know the normal admin") | 3 | 5 |
| Pass: timing | 2 | 1 |
| Pass: price / convenience | 0 | 1 / 1 (the last two are buyers) |

**Who bought:**

- P005: freelancer who already stacks paid tools.
- P012: freelancer on care plans.
- P020: small agency with Shopify-curious clients.

All three bought for the same two reasons: **replacing licences they already pay for** and **handover mode cutting support calls**. All three made it conditional on the import working on a staging copy, so the import is now the most important thing to build well.

**What dropped:** "I don't need Pro" nearly halved, from 11 to 5. Agencies now see something in Pro that the free version doesn't do. The remaining "need" passes are all store owners. Their free version already covers the pain, which confirms that store owners are a channel, not revenue.

**What rose:** several buyers who used to say "don't need" now say "too young" or "my clients would need retraining". In plain terms, the offer convinced them the product is worth paying for, and they then hit the next wall.

- **Trust** (7 passes) wants time: "two or three WooCommerce releases without breaking", "another year of steady updates", "agencies I trust running it on 20+ stores". The public compatibility log and agency case studies are the levers here. The offer can't replace time.
- **Habit** (5 passes) points at a design fix: "Simplified" should be able to look almost like the normal WooCommerce admin for clients, with changes switched on one at a time. Then handover mode doesn't feel like retraining.

**Honest limits:** these are 20 simulated buyers. They are good at showing which objections move, and bad at predicting real conversion. Treat 15% as an upper bound. A move from 0 to 3 is a direction, not a forecast. Confirm with real agencies: a founding-offer waitlist with the price visible.

### 7. What to change next

1. **Build the import first and make it boringly reliable.** Every buyer made it the condition.
2. **Add the public compatibility log** to the pitch and the site from the first release.
3. **Add a "familiar mode"** to handover: the client sees standard WooCommerce minus the clutter, so there's no retraining.
4. **Cap the founding 40% at two years.**
5. Run `/founder-cfo` to put real numbers under §4, then `/founder-marketing`.

## The numbers

**Status: agreed on 11 Dec 2026** (founder-only setup: development with Claude, automated email support, own time, no marketing cash).

*11 Dec 2026, revised. Offer agreed (Client-Proof Agency Kit). The one-click import is assumed built and working. **Setup as stated by the founder:** all development is done with Claude (vibe coding), support is automated by email, and the only investment is the founder's own time, with no other people or money. So this model counts **cash costs only**. The founder's hours sit outside it, as the price of the bet. Most inputs are estimates; see `cfo-sources.md`. Prices are before VAT; Freemius, as merchant of record, adds and remits it. This is not financial, tax or legal advice. An accountant should check the structure and tax before money moves.*

**How to read the tables:** one unit is one paying licence for one month. The tool counts in days, so it was run with one "day" per month: every "a month" volume below is a count of **paying licences**. €8.72 is the blended year-1 price per licence per month (€104.60 a year), with the founding 40% off on every agency plan. The mix is Store 35%, Studio 35%, Agency 22%, Unlimited 8%.

### The CFO's note

**The margin.** Each paying licence leaves **€6.98 a month (80%)** after Freemius, refunds, the compatibility promise, staging leakage and AI support replies. Fixed cash costs are only **€205 a month**: the Claude subscription, helpdesk and AI tooling, test sites and the sync server, and accounting. **Break-even is 30 paying licences** at founding prices, or 18 at list prices.

**Year 1 (estimated ramp to 80 licences):**
- Revenue: about **€3,600**.
- Operating profit: **+€437**, profitable from month 7.
- After the €650 startup spend: **-€213**. Payback slips just past month 12; at list prices it comes in month 10.
- **Cash needed: about €1,250**, the deepest point, in month 6.

The money risk is close to zero. **The real investment is your time.** The thing to track is profit per hour you put in, not cash.

**At the v2 target (235 paying licences at list prices, year 2–3):** about €10.76 contribution per licence × 235 − €205 ≈ **€2,300 a month, or ≈ €28k a year**, at an 80% margin. If you spend 20 hours a month on it (an estimate; track it), that is **≈ €115 per hour**. A yearly figure like that only holds if the ramp holds.

**The line to watch: the ramp, not costs.**
- Halve sales: year 1 goes to **-€1,000** and cash needed to €1,770. Still small.
- Price -10%: year 1 is +€75.
- Unit costs +15%: year 1 is +€328.
- With fixed costs this low, nearly every risk is "too few paying licences". That makes `/founder-marketing` the most important next step.

**What vibe coding and automated support change, and what they don't:**
- **Cash:** about €2,700 a month of dev and support time leaves the model. That is the difference between -€29,800 and +€437 in year 1.
- **The compatibility promise** (a fix within 5 working days or a free month) now depends on you plus Claude turning fixes round quickly every WooCommerce release. Keep an automated test suite (Playwright on a WooCommerce test site, run against WooCommerce betas). That suite is what makes the promise cheap. Without it, one missed week costs about a month of revenue.
- **Board risk "one broken save loses trust":** the plugin edits product data. Generated code needs tests for save, undo and switch-off before 1.0. That is founder time, not cash.
- **Automated support:** fine for how-to questions. Anything about lost data, billing or refunds should go to you within a working day; that is what the pitch promises.
- **Claude subscription:** if you already pay for it for agency work, the real extra cost here is about €0, and break-even drops to about 15 licences.

**Three ways to improve the margin (what-ifs run):**
1. **End the founding 40% after two years.** Price per licence €8.72 → €13.38. Break-even 30 → **18**, year 1 +€437 → **+€2,371**, payback in month 10.
2. **Push agency plans over Store plans.** Every 10 points of mix moved from Store to Agency adds about €1.25 a licence-month at list prices, so the target needs fewer licences. Not run separately.
3. **Sell lifetime licences in the Black Friday week.** Not modelled. Each one brings about 2.5 years of revenue up front, which cuts the €1,250 cash need to zero, but it lowers renewals later. Keep it to one week a year, as planned.

**Board money conditions** (`board.md`):
- [x] *Guarantee affordable.* Refund plus compatibility promise ≈ €0.68 a licence-month.
- [~] *Install-to-paid share and the cost of the first 100 agencies.* The model assumes about 2% of installs pay; this is unverified. With €0 marketing cash, the first 100 agencies cost **founder hours**, not money: WordPress.org listing, content, agency outreach.
- [ ] *Date on the founding offer.* Proposed: closes at 100 agencies or 30 June 2027, discount lasts two years.
- [ ] *Prepaid annual plans during the beta.* Not needed for cash anymore. Still useful as proof of demand.

**Verdict.** Financially this is a low-risk bet: about €1,250 of cash at worst, profitable on operations in year 1 if the ramp holds, and ≈ €28k a year at the v2 target. What can still go wrong is not money. It is whether enough agencies pay (marketing) and whether quality holds with AI-built code (tests). Both cost your time.

---


Every number below comes from the input file. Nothing is looked up or guessed.

### One paying licence-month

| line | per paying licence-month |
| --- | ---: |
| Price | €8.72 |
| Freemius share + gateway fees (est. 10%; Freemius cites 7% for WP + gateway, newer 3.8% + 50c) | -€0.87 |
| Refunds under 30-day money-back (est. 5%) | -€0.44 |
| Compatibility promise free months (est. 1 miss every 3 years = 2.8%) | -€0.24 |
| Free staging-use leakage (est. 1%) | -€0.09 |
| AI support replies (API usage, est. €0.10 per licence-month) | -€0.10 |
| **Contribution** (what each paying licence-month leaves to pay the fixed costs) | **€6.98** (80%) |

### The margin that matters

Fixed costs: €205 a month (Claude subscription for development (est., Max plan) €100, Automated email support: helpdesk + AI tooling (est.) €40, Test sites, CI, sync server, domain, email (est.) €40, Accounting share (est.) €25).

- **Break-even: 30 paying licences.** Below that you lose money every month.
- **Profit margin at your plan** (235 paying licences, the v2 revenue shape): **70%** of every sale, after every cost.

### Year 1, month by month

| month | paying licences that month | revenue | profit | cumulative (after €650 startup) |
| ---: | ---: | ---: | ---: | ---: |
| 1 | 3 | €26 | -€184 | -€834 |
| 2 | 7 | €61 | -€156 | -€990 |
| 3 | 12 | €105 | -€121 | -€1,111 |
| 4 | 17 | €148 | -€86 | -€1,198 |
| 5 | 23 | €201 | -€44 | -€1,242 |
| 6 | 29 | €253 | -€3 | -€1,245 |
| 7 | 35 | €305 | €39 | -€1,206 |
| 8 | 41 | €358 | €81 | -€1,124 |
| 9 | 47 | €410 | €123 | -€1,001 |
| 10 | 53 | €462 | €165 | -€836 |
| 11 | 68 | €593 | €270 | -€567 |
| 12 | 80 | €698 | €353 | -€213 |

- **Year 1 operating profit: €437** on €3,619 of revenue.
- After the €650 startup spend: -€213.
- Startup money earned back: not within year 1.
- Cash you need before it pays for itself: **€1,245**.

### What if

| scenario | margin at plan | break-even a month | year 1 profit |
| --- | ---: | ---: | ---: |
| Base plan | 70% | 30 | €437 |
| Price -10% | 67% | 34 | €75 |
| Volume -20% | 68% | 30 | -€143 |
| Unit costs +15% | 67% | 31 | €328 |

### Red flags

- The startup spend is not earned back within year 1.

## Marketing

**Status: agreed on 12 Dec 2026.**

*11 Dec 2026. Built on the agreed offer (`offer.md`), the agreed CFO numbers (`cfo.md`), the buyer panels (launch 20, six-month 100, offer re-test 20) and the competitor map (`competitors.md`). **Constraint: €0 marketing cash; the only budget is the founder's time.** Panel quotes below are research, never customer quotes. Nothing here may be used as a testimonial.*

**Launch date used: Tuesday 16 February 2027.** That allows 7 weeks of build from mid-December plus 1 week of beta. Submit the free plugin to WordPress.org by **Monday 25 January** at the latest, because review can take days to weeks. If the listing isn't approved by 9 February, move every date below by the same number of days.

### 1. Who we market to first

| Segment | Evidence | Role |
|---|---|---|
| **Small agencies (2–10 people, 10–40 client stores, care plans)** | Highest buy rate in the six-month panel (3%). 1 of 3 buyers in the offer re-test, and the closest no's. White label (35 mentions) and "replaces plugins I pay for" (23) are their flip reasons | **First audience for paid plans** |
| **Freelancers on care plans (3–12 stores)** | 2 of 3 buyers in the re-test, both for "replaces my licences" and "handover cuts support calls" | First audience, Studio plan |
| Store owners with variable products | 0 paid in every run; love the free variations editor | **Channel:** installs and reviews on WordPress.org, not revenue |
| Mid-sized agencies (40–150) | Trust-heavy; want lifetime at a deal price | Later: Black Friday and case studies |

**The objections the marketing has to answer**, in order of how often they came up:
1. "The free version is enough." Answer: show what paid adds *for agencies*, never hold features back from free.
2. "Six months / 45 reviews is too young." Answer: the public compatibility log, the sunset promise, building in the open.
3. "My clients know the normal admin; retraining costs me." Answer: show handover mode as *less* to learn, not new.
4. "One more bill." Answer: replacement import, total plugin bill stays the same or goes down.
5. "I can't test it on a real store." Answer: free on staging.

### 2. Positioning

Competitors (BrikPanel, Dashify, ShopPanel) all lead with a "Shopify-like look", and they're free. **We never lead with the look.**

**A: Client-proof agencies (recommended for everything paid)**
> For WooCommerce agencies on care plans, who lose Monday mornings to "how do I add a size?" emails, Simplified Admin is the client-proof WooCommerce admin that clients can run on their own, under your agency's name, unlike stacking a menu editor, a white-label plugin and a swatches plugin.

*Evidence:* all three buyers in the offer re-test gave the same two reasons, licences replaced and handover cutting support calls. The six-month panel's top flip themes were white label (35) and replace plugins (23).

**B: The variations editor (recommended for the free WordPress.org listing)**
> For WooCommerce stores that sell sizes and colours, Simplified Admin is the admin where a T-shirt in 6 colours and 5 sizes takes minutes and every price changes at once, like a spreadsheet, unlike the default WooCommerce variations screen.

*Evidence:* store owners and freelancers named the variations editor as the pain they feel weekly; competitor reviews rank clumsy variation editing and slowness with many variations among the top complaints. It wins installs. It doesn't win payments (0 store owners paid).

**C: The Shopify stopper**
> For agencies whose clients keep asking to move to Shopify, Simplified Admin makes WooCommerce feel as simple as Shopify, so the client stays, and so does the care plan.

*Evidence:* the Shopify-curious small agency was a re-test buyer; two other Shopify-curious agencies said a client staying on WooCommerce would flip them. Strong as **a hook**, too narrow and too close to the "Shopify look" competitors as a whole position.

**Use A on the Pro site and in outreach, B on WordPress.org, and C as one of the hooks.**

### 3. Channels

| Channel | Why it fits | Cost | How we know it worked |
|---|---|---|---|
| **1. WordPress.org listing** (readme, screenshots, demo GIF, fast support replies) | Where agencies and store owners search for plugins; reviews here are the trust proof the panels asked for | ≈ 6 h setup, 2 h/week | New installs per week, rating, support threads answered within a working day |
| **2. Direct agency outreach**: your own network first, then Dutch and Belgian WooCommerce agencies (LinkedIn, email), offering a 20-minute demo on their own staging copy | Small agencies are the buyers; a demo on their own store answers "can't test" and "retraining" at once | ≈ 5 h/week | Demos booked; demo → paid (target ≥ 20%) |
| **3. Communities and newsletters**: WooCommerce and WordPress agency Facebook groups, r/woocommerce and r/Wordpress (follow each group's self-promotion rules), WordPress newsletters and news sites pitched once with the launch story | Agencies ask "which plugin for X" here; one useful answer with a short demo video beats an ad | ≈ 3 h/week | Visits from each source (UTM links), installs in launch week |

**Supporting asset, made once and used everywhere:** a 30-second screen recording of the variations editor (6 colours × 5 sizes, then every price +10% in one go), plus a 60-second handover-mode clip (agency view, then client view). Record with Claude-built demo data on a test store.

**Not doing now, and why:**
- **Paid ads:** €0 budget, and a year-1 licence is worth about €84 in contribution. WordPress plugin keywords are competitive and no conversion data exists yet. Revisit once there are weekly conversion numbers.
- **AppSumo or other lifetime marketplaces:** deep discounts undercut the founding offer and Black Friday, and bring lifetime support with no renewals.
- **Product Hunt, TikTok, Instagram:** the wrong audience for a WooCommerce admin plugin.
- **Affiliates:** need a track record first. Revisit with the agency partner programme after 50 paying agencies.

### 4. Ten hooks

Each answers one objection or uses one buyer reason. Formats: **V** = first 3 seconds of a video; **H** = headline (post, email subject, landing section); **R** = WordPress.org readme line.

| # | Hook | Format | Answers |
|---|---|---|---|
| 1 | "6 colours, 5 sizes, 30 variations. Watch me set them up before this video ends." | V | Variations pain (free) |
| 2 | "Your client's Monday-morning email, 'how do I add a size?', is now one screen." | H | Support calls in care plans |
| 3 | "Cancel your menu editor and white-label plugin. Import their settings in one click." | H | "One more bill" |
| 4 | "Test it on a copy of a real client store first. Paid licences are free on staging." | H | "Can't test it" |
| 5 | "Every WooCommerce release, tested and logged in public. Here's this month's." | H / R | "Too young" / breaks after updates |
| 6 | "If we ever stop, every paid feature goes free, forever. It's in writing." | H | "What if they disappear" |
| 7 | "Your clients don't need to learn a new admin. They need to see less of the old one." | V | Retraining / habit |
| 8 | "Clients asking to move to Shopify? Show them this first." | V / H | Shopify-curious clients (position C) |
| 9 | "The free version is the full editor, not a demo. Paid is for agencies running 10 stores." | R / H | "Free versions are crippled" and "free is enough" |
| 10 | "Switch it off and WooCommerce is exactly as it was. Nothing to migrate back." | R / V | "What if I want out" |

### 5. The 30-day campaign

The founding offer runs from launch day: **40% off for the first 100 agencies, for two years from purchase, closing at 100 agencies or 30 June 2027, whichever comes first.** It's true, so it is the only urgency used. No countdowns beyond that date, and the live count of seats left must be real.

| Day | Date | Channel | What goes out | Message / hook |
|---|---|---|---|---|
| L-14 | Tue 2 Feb | Outreach | Personal email to 20 agencies in your network: "launching in 2 weeks, want an early look on a staging copy?" | 4 |
| L-13 | Wed 3 Feb | Pro site | Pro site live with the waitlist, plans and promises (sunset, compatibility, money-back) | A, 6 |
| L-12 | Thu 4 Feb | All | Record the 30-second variations clip and the 60-second handover clip | 1, 7 |
| L-11 | Fri 5 Feb | LinkedIn | First "building in public" post: why an agency built this, with a screenshot | 2 |
| L-10 | Sat 6 Feb | — | Rest. Answer replies only | |
| L-9 | Sun 7 Feb | — | Rest | |
| L-8 | Mon 8 Feb | Outreach | Book early-look demos from the replies (aim: 5) | 4 |
| L-7 | Tue 9 Feb | WordPress.org | Listing approved? Final readme, screenshots, GIF (position B) | B, 9, 10 |
| L-6 | Wed 10 Feb | Outreach | Demos 1–2 on agencies' staging copies; note every question, which becomes the FAQ | 3, 4 |
| L-5 | Thu 11 Feb | LinkedIn | Post the variations clip | 1 |
| L-4 | Fri 12 Feb | Outreach | Demos 3–5; offer founding seats to start on launch day | 3 |
| L-3 | Sat 13 Feb | Site | Publish the first compatibility log entry (latest WooCommerce + beta) | 5 |
| L-2 | Sun 14 Feb | — | Rest. Queue launch posts | |
| L-1 | Mon 15 Feb | Email | Waitlist: "tomorrow, founding seats open at 10:00 CET" | Founding offer |
| **L0** | **Tue 16 Feb** | All | **Launch.** Free plugin live, paid plans open. Waitlist email, LinkedIn post with the handover clip, network email, founding counter at 100 | A, 2, 3 |
| L+1 | Wed 17 Feb | Communities | One useful post in 2 WooCommerce/agency groups: the variations clip, explained (within group rules) | 1, 9 |
| L+2 | Thu 18 Feb | Newsletters | Pitch the launch story to WordPress news sites and newsletters (one email each, no follow-up spam) | 6, 10 |
| L+3 | Fri 19 Feb | WordPress.org | Answer every support thread; ask early free users, politely and once, for an honest review | — |
| L+4 | Sat 20 Feb | — | Rest | |
| L+5 | Sun 21 Feb | — | Rest | |
| L+6 | Mon 22 Feb | Outreach | 10 new agencies (Dutch/Belgian WooCommerce agencies with care plans): demo offer on staging | 4, 8 |
| L+7 | Tue 23 Feb | LinkedIn | "Week 1 in numbers": real installs and seats taken, plus one thing that broke and how it was fixed | 5 |
| L+8 | Wed 24 Feb | Communities | Answer "which plugin for variations / white label" threads with a genuine reply | 3 |
| L+9 | Thu 25 Feb | Site | Article: "Replacing a menu editor, a white-label plugin and a swatches plugin with one" (the import, step by step) | 3 |
| L+10 | Fri 26 Feb | Outreach | Demos from L+6; founding offer reminder with the real seats-left number | Founding offer |
| L+11 | Sat 27 Feb | — | Rest | |
| L+12 | Sun 28 Feb | — | Rest | |
| L+13 | Mon 1 Mar | Site / LinkedIn | Second compatibility log entry; post it | 5 |
| L+14 | Tue 2 Mar | LinkedIn | Behind the scenes: how handover mode was designed (client view vs agency view) | 7 |
| L+15 | Wed 3 Mar | Email | Free users on 3+ sites: "running this for clients? Here's what the Studio plan adds" (opt-in list only) | 9, 2 |
| L+16 | Thu 4 Mar | Review | Month review against the three numbers below; decide what to change | — |

**When there's nothing new to say:**
- A compatibility log entry.
- A "how we built it with Claude" post.
- A before/after of the *admin screen*. Never invented client results.
- A support question turned into a short tip video.
- A changelog walk-through.

### 6. Budget and numbers

**Cash budget: €0.** Time budget for the first 30 days: about **10 hours a week**.

| Channel | Hours/week |
|---|---:|
| WordPress.org (listing, support, reviews) | 2 |
| Agency outreach and demos | 5 |
| Communities, newsletters, LinkedIn | 3 |

**The most you can pay to win a customer** (from `cfo.md`):
- Each paying licence leaves €6.98 a month at founding prices, and each buyer buys one licence (panel: 1 purchase in month one). Over year 1 that's **€6.98 × 12 ≈ €84**. That is the ceiling for paid acquisition with a 12-month payback, and the reason there are no ads yet.
- An Agency-plan licence alone is worth more: €249 × 60% founding price × ≈ 80% contribution ≈ €120 a year.
- In time: if an outreach demo takes 1 hour including preparation and 1 in 5 converts, a paying agency costs about 5 hours. That is fine for an Agency or Studio licence over two or three years; it's not worth it for a Store plan. **So demos are for agencies only.** Store owners come in through WordPress.org.

**Three numbers to watch every Monday:**

| Number | Healthy (first 3 months) | "Change something" if |
|---|---|---|
| New WordPress.org installs per week | ≥ 80 by week 4 | < 40 for two weeks: rewrite the readme and screenshots around position B; post the variations clip again |
| New paying licences per week | ≥ 3 by week 4 (the CFO ramp needs ~5–6 a month in months 2–3, then rising) | < 1 for three weeks: the problem is the paid offer or who sees it. Do more agency demos and fewer community posts |
| Demo → paid (agencies) | ≥ 20% | < 10% after 10 demos: listen to the no's. Usually the import or handover mode isn't convincing yet |

Also check monthly: refund rate (> 10% means the pitch over-promises) and support threads answered within a working day (the trust promise).

### Rules kept

- No fake reviews, testimonials, install counts or "as seen on". The 4.7 stars and 2,000 installs in the panel scenario are **targets**, never claims.
- Ask for reviews honestly and once. Never offer anything in exchange (WordPress.org forbids it).
- Follow each community's self-promotion rules. Say you're the maker.
- Disclose any paid or gifted partnership. The EU's unfair-commercial-practices rules apply to the founding offer and the seats-left counter: they must be true. This is not legal advice.

Next: `/founder-brand` (name, look and the Pro site's words), then `/founder-launch`.

## Brand

**Status: agreed on 12 Dec 2026; Figma and the brand page updated.**

*12 Dec 2026. Starting point: the existing **Brand guide & logo kit v1.0** in Figma (file `btlfBpyiSk329il0mjps4v`: 11 pages, from brand strategy to usage guide). It is checked against what was agreed since: positioning, offer v2, the CFO setup with automated support, and the marketing plan. This document doesn't replace the guide. It lists what holds, what has to change, and the checks still open.*

### Verdict in one paragraph

**The brand guide holds up. Keep it.**
- The name, the Folded S logo, the teal/paper/blush palette with berry as accent, Inter, the "calm, clear, trustworthy" voice and the white-label rules all fit the agreed strategy. The guide's own rule, "quiet inside WordPress so white label can take over", is exactly what the agency offer needs.
- **The words have fallen behind the decisions.** The positioning text is the old one. Templates say "Pro" where there are now four plans. The deck uses the old 29× value figure. Two templates invite placeholder quotes and numbers that must never ship as-is. The licence email promises "a person on our team answers", which no longer matches automated support.
- **The brand page I published earlier uses different colours and a different font** from the guide. It should follow the guide.

### 1. What holds (no change)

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

### 2. What has to change in Figma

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

### 3. The name: checks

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

### 4. Voice and promise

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

### 5. The look as a brief

The guide covers colour, type and logo in full (pages 02–04). Only these additions are needed:

- **Colour jobs for the Pro site:**
  - **Teal:** buttons and the one clear next step.
  - **Paper:** background.
  - **Ink:** text.
  - **Blush:** the founding-offer panel and highlights.
  - **Berry:** only for the seats-left number, and only while it is true.
- **Logo:** no new work. The 16 px small cut and the white-label template (`kit/icons/wp-menu-icon.svg`) already cover the plugin. One open item: an app-icon tile for the Freemius checkout and LinkedIn avatar. Use the Symbol, Teal style, on its own.

### 6. The first five touchpoints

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

### 7. Outside Figma: the brand page I made earlier

The page published earlier (`brand-positioning-pricing.html`) uses **teal #0d7680, claret #990f3d, blush #ffe3dc and Libre Franklin**. The guide uses **#0B5C63, berry #A3123F, #FFE3DD, paper #F7F5F2 and Inter**. **Done on 12 Dec 2026:** `page.css` now uses the guide's colours (paper, ink, slate, teal, berry) and Inter, and the page is republished.

Next: `/founder-ops` (how support, releases and the compatibility log run with Claude and automation), then `/founder-launch`.

## Operations

**Status: agreed on 12 Dec 2026.**

*12 Dec 2026. Setup as agreed in `cfo.md`:*
- *Development with Claude (vibe coding).*
- *Support automated by email.*
- *Only the founder's time; no staff and no marketing cash.*

*There is no shop floor here. The "7am Monday" for this business is **WooCommerce shipping a release**, or **a client store breaking**. Prices were checked on 12 Dec 2026 where linked; everything else is marked as an estimate. None of the real prices found differs enough from `numbers.json` to change it, so the CFO numbers stand.*

### 1. The daily cycle

★ = the customer sees this step.

| # | Step | When | Who / what | Time |
|---|---|---|---|---|
| 1 | Overnight automated tests: WooCommerce stable + beta + WordPress stable, on a test site, through Playwright: save, variations, bulk edit, switch back, import | Every night | GitHub Actions | 0 |
| 2 | Read the test report; anything red becomes today's first task | Morning, 5 min | Founder | 5 min |
| 3 | Support inbox: the AI assistant has already answered how-to questions ★. The founder reads only the queue marked *data, billing, refund, bug or angry* ★ | Morning, 15 min | Assistant + founder | 15 min |
| 4 | WordPress.org support forum: answer new threads within a working day ★ (the forum is public and drives reviews and trust) | Morning | Founder (assistant drafts) | 10 min |
| 5 | Freemius dashboard: new sales, refunds, failed renewals | Morning | Founder | 2 min |
| 6 | Development block: fixes first, then the roadmap, with Claude. A human review of anything that saves product data (the board's condition) | 1–2 h, most days | Founder + Claude | 1–2 h |
| 7 | Marketing block from `marketing.md`: outreach, demos, a post ★ | 30–60 min | Founder | 30–60 min |
| 8 | Release when ready: changelog ★, WordPress.org SVN (free) and Freemius deploy (paid) ★, compatibility log entry ★ | Weekly or every two weeks | Founder | 30 min |

**Normal week after launch:** about 10–12 hours, in line with the CFO estimate of about 20 hours a month for the product plus the 10 hours a week of marketing in the first month. **Launch month:** 20–25 hours a week.

### 2. Suppliers

There are no physical inputs. The "suppliers" are the services the CFO's costs rest on.

| Input (from `numbers.json`) | Options | Published price | Terms | Pick |
|---|---|---|---|---|
| **Sales, licences, VAT** (10% est.) | [Freemius](https://freemius.com/help/documentation/getting-started/our-pricing/) as merchant of record. Alternatives: [Lemon Squeezy](https://www.lemonsqueezy.com/pricing), Easy Digital Downloads + Software Licensing on your own site (you then handle VAT yourself) | Freemius pages cite 7% for WordPress products plus gateway fees, and newer pages 3.8% + 50¢ ([2026 update](https://freemius.com/blog/new-freemius-pricing-2026/)); payment fees on top | No monthly fee; payouts monthly; refunds return Freemius' share but not the gateway fee | **Freemius:** built for WordPress plugins (licensing, updates, lifetime, coupons), and it handles EU VAT |
| **Development** (€100/month est.) | [Claude Max](https://support.claude.com/en/articles/11049744-how-much-does-the-max-plan-cost): $100 (5×) or $200 (20×) a month; Claude Pro is cheaper with lower limits | $100/month ≈ €92 | Monthly, no annual discount | Max 5×. **Matches the estimate.** If you already pay for it for agency work, the extra cost is about €0 |
| **Automated email support** (€40/month + €0.10 per licence est.) | (a) a helpdesk with an AI assistant: [Help Scout](https://www.helpscout.com/pricing/), [Freshdesk](https://www.freshworks.com/freshdesk/pricing/) (has a free tier), [Crisp](https://crisp.chat/en/pricing/); (b) a small inbox agent you build with Claude on the Claude API, reading a docs folder | Check each pricing page; not verified here | Monthly | Start with (b) or a free tier. Escalation rules matter more than the tool (see SOP 3) |
| **Test sites and CI** (part of the €40 est.) | [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) (free, local and in CI); GitHub Actions (free minutes on public repos; a quota on private ones); [InstaWP](https://instawp.com/pricing) for demo and staging sites to share in agency demos | InstaWP: free tier, paid usage-based plans (verify) | Monthly | wp-env + GitHub Actions for the nightly tests; InstaWP for demos |
| **Settings-sync server** (Agency+) | [Hetzner Cloud](https://www.hetzner.com/cloud/cost-optimized) small VPS; or run sync through Freemius licence data + WordPress REST between sites (no server) | ≈ €4–6/month (sources disagree, check the page) | Hourly billing | Design sync without a server if possible; otherwise Hetzner. **Within the estimate** |
| **Bookkeeping** (€25/month est.) | [Moneybird](https://www.moneybird.com/pricing/) (≈ €3–41/month), or the agency's existing package | From ≈ €15/month for most small firms | Monthly / yearly | Run it in the agency's existing administration if the product sits inside the agency |
| **Domain** | Any registrar (simplified-admin.com and simplifiedadmin.nl looked free; see `brand.md`) | ≈ €10–15/year | Yearly | Register before you announce anything |

**Open questions (need a quote or a check):**
- Freemius' live rate and payout terms.
- Helpdesk AI pricing.
- Whether GitHub's free CI minutes cover a nightly matrix for a private repo.

### 3. People

There is one person: you, plus Claude for code and the support assistant for how-to replies.

**Weekly rota, launch month (≈ 22 h):**

| | Mon | Tue | Wed | Thu | Fri |
|---|---|---|---|---|---|
| Morning (30 min) | tests, inbox, forum, Freemius | same | same | same | same |
| Block 1 (1.5 h) | fixes / dev | demos | fixes / dev | demos | release + compatibility log |
| Block 2 (1–1.5 h) | outreach | posts / communities | outreach | posts | weekly review (3 numbers) |

**Normal week, from month 3 (≈ 10–12 h):** morning routine every day (2.5 h/week), development 4–5 h, marketing 3–4 h, release and review 1 h.

**Wages:** none paid. If you count your own time, the CFO used €60/hour internally in the first version; that's for your own decision, not a cash cost. Payroll only matters if you hire, and then talk to your accountant first.

**Cover when you're away** (no one else can):
- The nightly tests keep running.
- The assistant keeps answering how-to questions, with an auto-reply on the escalation queue: "back on [date]; data or billing issues: [what to do now, e.g. switch back]".
- **Don't take a holiday in the week of a major WooCommerce release.** The compatibility promise is 5 working days.

### 4. Routines (one page each)

#### SOP 1: Morning (15–30 min)
1. Open the nightly test report. Green? Go to 3.
2. Red: check whether it's a WooCommerce beta or stable. Stable red = **SOP 2 now**. Beta red = add it to this week's dev block.
3. Open the escalation queue in support (data, billing, refund, bug, angry). Answer the oldest first.
4. WordPress.org forum: reply to every new thread (the assistant drafts, you send).
5. Freemius: note sales, refunds and failed renewals in the weekly sheet.
6. Done. Don't read the how-to queue unless a reply got a thumbs-down.

#### SOP 2: A WooCommerce release (the compatibility promise)
1. Release day, or a red test on stable: start a 5-working-day clock and note the date in the compatibility log.
2. Reproduce on the test site. Write the failing test first, with Claude.
3. Fix with Claude. **Read every change to code that saves product data yourself**, and run the full test suite.
4. Ship to WordPress.org (free) and Freemius (paid) at the same version.
5. Compatibility log ★: "WooCommerce X.Y: [no changes needed / fixed in vA.B on date]."
6. Missed day 5 for a paid feature? Give every affected paid licence a free month in Freemius (coupon or extension) **without them having to ask**, and say so in the log.
7. **Before** a major release, run the beta in the nightly tests from the day it is announced, so day 1 rarely starts from zero.

#### SOP 3: A complaint or a problem (the support promise)
1. **The assistant answers alone only** how-to questions found in the docs. It always says it is an assistant and offers "reply 'person' to reach the founder".
2. **It escalates to you immediately**: anything about lost or wrong data, a broken store, billing, a refund, a security issue, or an angry tone.
3. **You reply within one working day** using the template in `brand.md` §6:
   - Data is untouched; here is the switch back.
   - We're on it.
   - Here's what the compatibility promise gives you.
4. Bug confirmed: add a failing test, fix, follow SOP 2 steps 3–5.
5. **Refund asked within 30 days: refund in Freemius the same day, no questions, and no "are you sure".** Ask one optional question: "what would have made it work?" Log the answer; that's research.
6. **Public bad review on WordPress.org:** reply once, calmly, with the fix or the switch back. Never argue, never ask for it to be removed.

#### SOP 4: Security report (EU Cyber Resilience Act)
1. Have a public way to report: a `SECURITY.md` and a security@ address, or a vulnerability programme such as Patchstack's ([CRA reporting for maintainers](https://patchstack.com/articles/launching-managed-cra-article-14-reporting-for-open-source-maintainers/)).
2. Report received: confirm it within 24 hours, reproduce it, rate it.
3. **Actively exploited?** Since 11 September 2026, manufacturers must report actively exploited vulnerabilities through the EU's single reporting platform: an early warning **within 24 hours** ([European Commission](https://digital-strategy.ec.europa.eu/en/policies/cra-reporting)). Do this before anything else.
4. Fix, release (SOP 2 step 4), and tell users in the changelog and by email to paid licences.
5. Write down what happened and when, for the record the CRA expects.

#### SOP 5: Weekly release and review (Friday, 1 h)
1. Merge the week's fixes. Full test run. Bump the version, write the changelog in plain words.
2. Deploy: WordPress.org SVN + Freemius.
3. Post the compatibility log entry ★ and one line on LinkedIn.
4. Fill in the three numbers from `marketing.md` (installs, new paid licences, demo → paid) plus refunds. Below a "change something" level? Decide one change for next week.
5. Back up: the repository is on GitHub; export Freemius sales monthly into the bookkeeping.

### 5. Tools: the smallest stack

| Job | Tool | Price | Why |
|---|---|---|---|
| Code + review | Claude (Max 5×) + GitHub | ≈ €92/month + free/low | How you build |
| Tests | wp-env + Playwright + GitHub Actions | Free / CI minutes | What makes the compatibility promise cheap to keep |
| Free distribution | WordPress.org plugin directory | Free | Reach and reviews |
| Payments, licences, paid updates, VAT | Freemius | Revenue share (§2) | One tool instead of five |
| Support | Inbox agent or helpdesk with AI (§2) | ≈ €0–40/month | Automates how-to questions |
| Demo sites | InstaWP | Free tier → usage | Agency demos on a staging copy |
| Website | A simple page on WordPress (your own hosting) | Existing | Plans, compatibility log, docs |
| Bookkeeping | The agency's existing tool or Moneybird | ≈ €15/month or existing | Freemius payouts in, costs out |
| Weekly numbers | One spreadsheet | Free | Three numbers, a level to act on |

### 6. Licences, rules and insurance (Netherlands / EU)

Rules differ by place and change over time. Confirm each item with the authority or a professional. This is not legal or tax advice.

| Item | What to check | Where |
|---|---|---|
| Business registration | Run the plugin inside your existing agency, or set up a separate entity. Your accountant decides; it affects liability and a later sale | [KVK](https://www.kvk.nl/) |
| VAT | Freemius as merchant of record sells to the customer and charges their VAT. You invoice Freemius, a foreign company. Ask your accountant how to treat these payouts (likely reverse-charged or outside Dutch VAT) | [Belastingdienst](https://www.belastingdienst.nl/), accountant |
| Privacy (GDPR) | A privacy policy; data processing agreements with Freemius and the helpdesk/AI provider; usage data **opt-in only** (also a WordPress.org rule); support emails kept no longer than needed | [Autoriteit Persoonsgegevens](https://www.autoriteitpersoonsgegevens.nl/) |
| WordPress.org rules | No locked features or licence checks in the free plugin, no "phoning home" without consent, GPL-compatible licence, no trademark at the start of the name | [Plugin guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) |
| **EU Cyber Resilience Act** | Reporting of actively exploited vulnerabilities applies from 11 Sep 2026; most other obligations from 11 Dec 2027 (security by design, updates, documentation, CE marking). A plugin sold commercially is probably in scope; the GPL licence doesn't exempt it. **Plan the 2027 obligations into the roadmap** | [European Commission: CRA](https://digital-strategy.ec.europa.eu/en/policies/cra-reporting), [NCSC Ireland explainer](https://ncsc.gov.ie/cra/) |
| EU product liability for software | The new EU Product Liability Directive explicitly covers software. Check with a lawyer whether your terms and insurance cover it | Lawyer / insurer |
| Terms of sale | Licence terms, the refund, compatibility and sunset promises written down exactly as marketed. Freemius has its own customer terms; yours sit on top | Lawyer (one-off check) |
| Trademarks | Your name check (`brand.md` §3); Woo's trademark guidelines for "for WooCommerce" | BOIP / EUIPO, woocommerce.com |
| Insurance | Does the agency's professional liability (*beroepsaansprakelijkheid*) and cyber policy cover a software product sold to third parties worldwide? Often not by default. Ask your broker | Insurer |

### 7. Risk register

| # | Risk | Likely | Impact | Plan |
|---|---|---|---|---|
| 1 | **A WooCommerce release breaks a paid feature and the 5-day fix is missed** | Medium | High: a month of revenue, trust | Nightly tests on WooCommerce beta (SOP 2 step 7); no holidays in major release weeks; free month given without being asked |
| 2 | **A save bug in AI-written code corrupts product data** | Low–medium | Very high: the brand promise is "your data never moves" | Tests for save/undo/switch-off before 1.0; read every data-saving change yourself; the board's code reviewer for 1.0; one-click switch back always works |
| 3 | **The founder is ill, busy with agency work, or burns out** | Medium | High: support and the promise stall | Automation keeps the basics going; keep weekly hours capped (≈ 12); the sunset promise covers the worst case |
| 4 | **Too few paying licences** (the CFO's main risk) | Medium–high | Medium: cash risk is small, time is wasted | The three weekly numbers with "change something" levels (`marketing.md`); review at month 3 and month 6 |
| 5 | **WooCommerce ships its own simpler admin** (DataViews catalog work) | Medium | High | Build on top of WooCommerce's own components where possible; lean on the agency layer (white label, handover, sync), which core won't build |
| 6 | **The AI support assistant gives a wrong or harmful answer** | Medium | Medium | Strict escalation list; it only answers from the docs; it says it is an assistant; spot-check 10 answers a week |
| 7 | **WordPress.org review delays or rejects the plugin** | Medium | Medium: launch slips | Submit by 25 Jan; follow the guidelines checklist; shift the campaign dates as one block |
| 8 | **Security vulnerability reported or exploited** | Low–medium | High (CRA 24 h reporting, trust) | SOP 4; security address live before launch; consider a vulnerability programme |
| 9 | **Freemius changes terms or has an outage** | Low | Medium | Export sales monthly; licences keep working offline for a grace period (check Freemius settings) |
| 10 | **A competitor copies the agency features for free** (BrikPanel, others) | Medium | Medium | Speed plus trust: compatibility log, promises in writing, import from more plugins; settings sync builds switching costs |

### Changes to the numbers

None. The real prices found are within the estimates in `numbers.json`:
- Claude Max ≈ €92 a month against €100 estimated.
- A small server ≈ €4–6 a month, inside the €40 for test sites and tools.
- Bookkeeping from ≈ €15 a month against €25 estimated.

Two costs are **not yet** in the model and should be added once known:
- A one-off legal check of the terms (estimate €300–750).
- Any extra insurance premium if the agency policy doesn't cover the product.

Neither changes the picture: break-even stays around 30 paying licences.

Next: `/founder-launch` to turn the build plan, `marketing.md` and these routines into one dated launch plan.

## Launch plan

**Status: agreed on 12 Dec 2026.**

*12 Dec 2026. Compiled from the agreed offer, CFO, marketing, brand and ops documents. **Target launch: Tuesday 16 February 2027.** The build starts Monday 14 December (about 7 weeks with Claude Code, as in the build plan), followed by a short beta. Owner of every task: **you (the founder)**, with Claude for code. "Reviewer" means the WooCommerce-experienced developer from the build plan who reviews data-saving code.*

### 1. Test before you spend

Little money is at risk; the money risk in `cfo.md` is about €1,250. **The real stake is about 8 weeks of your time.** So test willingness to pay *while* building, before the expensive part: the Pro features, the import and the launch campaign.

**The test: a founding-seat page with real prices, from Monday 4 January.**
- One page on the domain (positioning A from `marketing.md`): the five plans and prices, the promises, the founding offer.
- One button: **"Reserve a founding seat"**.
- Best version: **paid up front** through Freemius, with a full refund at any time until 30 days after 1.0 ships. First check whether Freemius can sell a plan before the plugin is released.
- If it can't: a reservation form where the agency picks a plan and confirms "charge me at launch at the founding price". That's weaker evidence, so the success line below doubles for it.
- Traffic comes from your network (20 agencies), then 20 more Dutch/Belgian agencies through LinkedIn and email, each offered a 20-minute look at the build.

**Success line, written before the test starts:**

| Result by Friday 29 January | Means | Action |
|---|---|---|
| **≥ 5 paid founding seats** (or ≥ 10 "charge me at launch" reservations) from ≥ 40 agencies contacted, at least 2 on Agency or Unlimited | Real demand at the planned price | Launch on 16 Feb as planned |
| 2–4 paid seats (5–9 reservations) | Interest, but weaker than the panel | Launch, but hold the campaign for the free plugin only until you've done 5 more demos and know why the others said no |
| 0–1 paid seats (0–4 reservations) | Real buyers fall well short of the panel | **Trust the buyers, not the panel.** Ship the free plugin to WordPress.org anyway (reach and reviews cost nothing), pause the paid launch and go back to `/founder-offer` or `/founder-pricing` with the no's |

**Compared with the panel:** the offer re-test had 3 of 20 simulated buyers paying (15%). 5 of 40 real agencies is 12.5%, a fair real-world bar for a figure that was an upper bound.

**Rules for the test:**
- A real launch date on the page ("planned: 16 February 2027").
- The full refund promise in plain words.
- No fake seat counter; the founding counter starts at the true number.
- Selling before a product exists is allowed in the EU if the delivery date and refund are clear, but have your terms checked first (`ops.md` §6). This is not legal advice.

### 2. The countdown (weekly, with the critical path)

**CP** = critical path: if it slips, the launch date slips.

| Week | Dates | Build (with Claude) | Money, legal, ops | Brand and marketing |
|---|---|---|---|---|
| **1** | 14–18 Dec | Repo, wp-env, Playwright and the **nightly test job** first (save, switch back) **CP**. Write the two experience scripts from the board conditions (store owner's first 5 minutes; agency install → brand → handover) | Register simplified-admin.com and simplifiedadmin.nl. Check whether Freemius allows pre-launch sales. Ask your accountant: inside the agency or separate; VAT on Freemius payouts | Claim handles (LinkedIn page, YouTube, X) |
| **2** | 21–24 Dec | **Variations editor**: templates, table, bulk edit, plus tests for every save path **CP** | Ask your insurance broker whether the agency policy covers a software product | — |
| **3** | 28 Dec–1 Jan | Holiday week, reduced. Menu and switch-back | — | Draft the founding-seat page |
| **4** | 4–8 Jan | Product editor, Products list. **Test page live on Mon 4 Jan** | Freemius account: the 5 plans, lifetime, founding coupon (40%, 2 years, max 100) | **Test starts:** 20 network emails (hook 4) |
| **5** | 11–15 Jan | Paid layer: white label, **client handover mode** + printable sheet **CP** | Terms of sale + privacy policy: one-off legal check. security@ address and SECURITY.md live | 20 more agencies (LinkedIn/email); short calls on staging builds |
| **6** | 18–22 Jan | **One-click import** (menu editor, white label, swatches) **CP**; settings sync. **Reviewer checks all data-saving code CP** | Helpdesk / inbox assistant set up with escalation rules (SOP 3) | WordPress.org readme (position B), screenshots, GIF |
| **7** | 25–29 Jan | **Submit the free plugin to WordPress.org on Mon 25 Jan CP**. Beta on 3–5 stores (from the test agencies); measure what was agreed in advance | Freemius deploy pipeline for the paid add-on tested end to end (buy → licence → activate → update) | **Fri 29 Jan: test verdict** (§1). Go / hold / back to the offer |
| **8** | 1–5 Feb | Beta fixes. Compatibility log page with the first entry | — | **L-14 starts Tue 2 Feb** (calendar in `marketing.md`): Pro site live Wed 3 Feb, clips recorded Thu 4 Feb |
| **9** | 8–12 Feb | Release candidate; full test suite green on WooCommerce stable + beta. **WordPress.org approval needed by Tue 9 Feb CP** | Freemius in live mode; refund tested once | Early-look demos. **Soft launch Fri 12 Feb:** founding seats open to the beta stores and test agencies through a private link |
| **10** | 15–16 Feb | Version 1.0 tagged Mon 15 Feb | — | L-1 waitlist email Mon 15 Feb. **Launch Tue 16 Feb** |

**What moves the date:**
- **The nightly tests and the save tests** (weeks 1–2). Without them, the compatibility promise and the "your data never moves" promise are bluffs.
- **The import** (week 6). Every real buyer in the re-test made it their condition.
- **The reviewer's check of data-saving code** (week 6). This is the board's condition.
- **WordPress.org submission on 25 Jan and approval by 9 Feb.** Review times vary. If approval is late, move weeks 8–10 as one block. Never launch paid plans before the free plugin is listed.

**The board's beta condition**, "a beta that proves, with numbers set in advance, that setup is at least twice as fast and support calls drop":
- **Setup time can be measured in week 7.** Time to set up a 6 × 5 variable product: default WooCommerce vs Simplified Admin. Pass = at least twice as fast.
- **Support calls can't be measured in a 2-week beta.** Measure them over the first 30 days on the beta stores and report at day 30.
- If setup isn't at least twice as fast in the beta, **hold the launch** and fix the editor first.

### 3. Launch day run sheet (Tuesday 16 February, CET)

| Time | What | Channel | Notes |
|---|---|---|---|
| 07:30 | Nightly tests green? Free plugin visible on WordPress.org? Freemius checkout works (test purchase + refund)? | — | Any red: hold the announcements, fix first (risk 1/7) |
| 08:30 | Morning routine (SOP 1) so the queue is empty before traffic | Support, forum | |
| 09:30 | Founding counter set to the **true** number (soft-launch seats already taken) | Pro site | Never round up |
| 10:00 | **Founding seats open.** Waitlist email | Email | Hooks 2 and 3 |
| 10:15 | LinkedIn launch post with the 60-second handover clip | LinkedIn | Position A |
| 10:30 | Personal note to the 40 test agencies: "it's live; your founding seat is waiting" | Email | Not a newsletter: short and personal |
| 11:00–12:00 | Answer every reply, comment and forum thread | All | The day's main job |
| 13:00 | Check: installs, sales, errors in the support queue, Freemius webhooks | Dashboards | |
| 14:00 | Book demos from the replies for L+6–L+10 | Calendar | |
| 16:00 | Second pass on replies; fix anything small and release a patch if needed (SOP 2 steps 3–4) | — | No big changes on launch day |
| 17:30 | Note the day's numbers in the weekly sheet; queue L+1 posts | Sheet | |

**If something breaks:**

| Problem | Do this |
|---|---|
| A save bug on a real store (risk 2) | Tell the store to switch back (one click); pull the release on WordPress.org if more than one store is affected; fix with a failing test first; post the cause openly |
| Freemius checkout fails (risk 9) | Pause the announcement; set a "seats open at 14:00" note; contact Freemius support |
| WordPress.org listing not live | Don't announce the paid plans; announce "this week" instead |
| Too many support emails | The assistant handles how-to questions; you take only the escalation queue; reply to the rest by tomorrow |

### 4. The first 30 days

**Track every Monday:**

| Number | Source | Healthy by day 30 | Change something if |
|---|---|---|---|
| Paying licences (total) | Freemius | **≥ 30, the CFO's cash break-even** (at founding prices) | < 15 by day 30: more agency demos, fewer posts; re-read the no's |
| New paying licences per week | Freemius | ≥ 3 by week 4 | < 1 for three weeks |
| New WordPress.org installs per week | WordPress.org stats | ≥ 80 by week 4 | < 40 for two weeks: rewrite the readme around the variations editor |
| Demo → paid (agencies) | Your sheet | ≥ 20% | < 10% after 10 demos |
| Refund rate | Freemius | < 10% | ≥ 10%: the pitch over-promises; read every refund answer |
| Escalated tickets answered within 1 working day | Helpdesk | 100% | Any miss |
| WooCommerce compatibility: days to fix | Compatibility log | ≤ 5 working days | Any miss: give the free month (SOP 2) |

**Reviews:**

**Day 7 (Tue 23 Feb):**
1. Did the founding seats from the test convert into payments? How many of the 40 test agencies bought?
2. Which channel brought the installs, and which brought the paid licences?
3. What did the first 10 support tickets ask? Write the docs page that would have answered each.
4. Anything in the "if something breaks" table that happened? Was it handled within the promise?

**Day 14 (Tue 2 Mar):**
1. Paying licences against the ramp in `cfo.md` (≈ 3–7 in months 1–2). Ahead or behind?
2. Demo → paid: which objection came up most in the no's? Is it trust, habit or "free is enough" (the panel's three)?
3. Is the import working on real client stores? Which plugin failed to import, if any?
4. Hours spent this fortnight against the 20–25 h/week budget. Sustainable?

**Day 30 (Tue 16 Mar):**
1. Paying licences against cash break-even (30). Above, at or below?
2. Support calls on the beta stores: did they drop compared with the month before (the board's second beta number)?
3. Real buy rate from outreach (paid ÷ agencies contacted) against the panel's 15%. Write the real figure into `consumer-findings` and stop quoting the panel.
4. Founding seats used out of 100, and is the close date of 30 June still right?
5. Keep going as planned, change the offer (`/founder-offer`), change the price (`/founder-pricing`), or change the channel (`/founder-marketing`)? Decide one.

Next: `/founder-plan` compiles everything into the business plan.

_The panel is simulated buyers and the numbers are projections from your inputs. Confirm demand with real customers and costs with real quotes before you spend. Not financial, legal or tax advice._
