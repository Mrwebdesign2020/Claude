# Sitemap: Simplified Admin website

A plan for every page after the homepage. Each page is listed with its purpose, its one main action, its sections, and which existing Figma components it can reuse. The pages are grouped into launch phases.

## Who the site serves, and what each visitor should do

| Visitor | Arrives from | What we want them to do |
| --- | --- | --- |
| Agency owner or developer (first audience) | LinkedIn, the WordPress.org listing, referrals | Buy Agency or Studio, or install the free plugin on one client store |
| Store owner (second audience) | WordPress.org, search ("WooCommerce product page too complicated") | Install the free plugin, then upgrade to Store |
| Existing customer | The plugin's admin links, email | Find a docs answer, manage their license, read what changed |

Every page has one main action. Depending on the page it is **Get it free** (WordPress.org), **Choose a plan** (pricing or checkout), or **Read the docs** (help pages).

## Site tree

```
/                                   Home (built: Homepage v3)
├── /features                       Features overview
│   ├── /features/simple-view       Simple product screens
│   ├── /features/variations        Variations table and bulk edit
│   ├── /features/roles             Views per user role
│   └── /features/white-label       White label
├── /agencies                       For agencies
├── /store-owners                   For store owners
├── /pricing                        Pricing and plan comparison
│   └── /pricing/founding           Founding offer (40%, time-limited, unlisted)
├── /compare                        Simple view vs the standard product screen
├── /calculator                     Time-saved calculator
├── /compatibility                  Plugins and themes we test with
├── /case-studies                   Case studies (once we have real ones)
│   └── /case-studies/{slug}
├── /docs                           Docs home
│   ├── /docs/getting-started
│   ├── /docs/{topic}/{article}
│   └── /docs/developers            Hooks, filters, REST
├── /changelog                      Release notes
├── /roadmap                        What's next
├── /partners                       Partner program for agencies
├── /support                        Support options and contact
├── /about                          Who makes it and why
├── /blog                           Guides (phase 3)
│   └── /blog/{slug}
├── /account                        License and downloads (hosted by the licensing provider)
└── /legal
    ├── /legal/privacy
    ├── /legal/terms
    └── /legal/refunds              14-day money-back guarantee
```

## Navigation

**Main nav, 4 links plus 1 button.** It keeps the current homepage nav, but each link now goes to a real page:

| Label | Goes to | Was (homepage prototype) |
| --- | --- | --- |
| Features | /features | Scroll to the feature tabs |
| Pricing | /pricing | Scroll to pricing |
| For agencies | /agencies | Scroll to the audience tabs |
| Docs | /docs | Scroll to the FAQ |
| **Get it free** (button) | WordPress.org plugin page | Scroll to Get started |

The nav has no dropdowns. "For store owners" is reached from the homepage audience tabs and the footer; adding it to the nav would make five links and split the focus away from agencies.

**Footer columns.** These match the current homepage footer, with a page behind every link:

- **Product:** Features, Pricing, Compare, Changelog, Roadmap
- **For agencies:** For agencies, White label, Agency plans (/pricing#agency), Partner program
- **Help:** Docs, Developer docs, Support, Compatibility, Contact
- **Company:** About, Blog (phase 3), Privacy, Terms, Refunds

## Pages

Some sections below reuse components that already exist in Figma: Web/Feature tabs, Web/Audience tabs, Web/FAQ topics, Web/Tab pill, Web/Pill button, Web/Icon, Web/Admin view, and the plan cards and comparison table from Homepage v3.

### Features `/features` (phase 1)
- **Purpose:** show every feature in one place, for visitors who want details before they install.
- **Main action:** Get it free.
- **Sections:**
  1. Centered hero over the admin screen, using the homepage stage pattern with a different crop.
  2. Four feature rows, one per subpage, with image and text alternating sides.
  3. "What it never changes": your data, other plugins, the switch back. This is the Safe pillar, expanded.
  4. A comparison table teaser that links to /pricing.
  5. CTA.
- **Feature subpages** (phase 2, for search): one template, made up of a hero with the feature name and one sentence, a large product crop, how-it-works steps, plan availability, the FAQ for that feature, and a CTA. White label's main action is Choose Agency.

### For agencies `/agencies` (phase 1, highest priority after Pricing)
- **Purpose:** the sales page for our first audience.
- **Main action:** Choose Agency (/pricing#agency). Second action: book a demo or contact us.
- **Sections:**
  1. Hero: "Set it up once, for every client store", with a client-sites widget.
  2. The support-call problem told maker to maker: "Your clients edit products. You get the support tickets."
  3. Setup flow in three steps: save a view, apply it to client sites, add the client's logo.
  4. White label shown on a client admin.
  5. A license-to-sites explainer for Studio, Agency and Agency Unlimited.
  6. Partner program teaser.
  7. FAQ filtered to agency questions, using Web/FAQ topics.
  8. CTA.
- **Proof:** case-study placeholder slots only until real stores agree to be named.

### For store owners `/store-owners` (phase 2)
- **Purpose:** a calm, practical page for owners who run their own store.
- **Main action:** Get it free. Second action: Store plan.
- **Sections:**
  1. Hero: "Fewer fields, faster edits."
  2. A before-and-after view of the product screen, using Web/Admin view Simple vs Standard.
  3. A bulk-edit demo: €49 → €39 across 30 variations.
  4. "Your data stays in WooCommerce."
  5. Store plan card.
  6. FAQ.
  7. CTA.

### Pricing `/pricing` (phase 1)
- **Purpose:** choose a plan. It reuses the homepage pricing section as the full page.
- **Main action:** Choose (opens checkout).
- **Sections:**
  1. Header.
  2. Free plus four plan cards.
  3. Money-back line.
  4. Comparison table with a sticky header.
  5. Billing FAQ: renewals, what happens when Pro lapses, refunds, VAT, upgrading between plans.
  6. "Not sure? Start free" CTA.
- **Anchors:** #store, #studio, #agency, #unlimited, so other pages can link to a specific plan.
- **Founding offer `/pricing/founding`:** the same page showing founding prices. It is unlisted and shared by email and LinkedIn. It has a real end date and states it once; no countdown timers.

### Compare `/compare` (phase 2)
- **Purpose:** show the difference against the standard WooCommerce product screen, not against competitors. The voice guide rules out attacking WooCommerce or Shopify.
- **Main action:** Get it free.
- **Sections:**
  1. Side-by-side screens, Simple vs Standard.
  2. A field count (6 of 24).
  3. A task table, e.g. "Add a T-shirt in 6 colors and 5 sizes", with steps for each screen. Only real, measured numbers go here.
  4. CTA.

### Calculator `/calculator` (phase 2)
- **Purpose:** the value calculator from the positioning document. Visitors enter their stores, product edits per week and hourly rate, and see the time and money saved.
- **Main action:** Choose the plan the result points to.
- **Note:** this is the site's "live" element. The calculation has to be honest and its assumptions shown on the page. Numbers use IBM Plex Mono, as the identity brief specifies.

### Compatibility `/compatibility` (phase 1, short)
- **Purpose:** answer "does it work with my plugins?" before visitors install.
- **Main action:** Get it free. Second action: report a conflict.
- **Sections:** a searchable list grouped by type (SEO, translation, caching, page builders, product add-ons), with a "last tested" version for each. Plugin names stay text-only unless the brand owner gives permission to show their logo.

### Docs `/docs` (phase 1: getting started only)
- **Purpose:** help existing users. This is a Read surface: no marketing, a plain layout, and search.
- **Structure:**
  - Getting started: install, first view, switch back.
  - Product screens.
  - Variations and bulk edit.
  - Roles and views.
  - White label.
  - Licenses and billing.
  - Troubleshooting.
  - Developers: hooks such as `sa_product_fields`, filters, REST.
- **Decision needed:** the docs live either on the main site or on a docs tool under the same domain. The URLs above work with both.

### Changelog `/changelog` (phase 1)
Terse, user-facing entries, as the voice guide specifies ("New: …", "Fix: …"), with version and date. It is linked from inside the plugin.

### Roadmap `/roadmap` (phase 2)
Three columns: Now, Next, Later. No dates, plus a "Suggest a feature" link. The footer already links to it.

### Partner program `/partners` (phase 2)
For agencies that resell or install the plugin on many stores. It covers the terms, the benefits, an application form and the partner FAQ. It goes live only once the terms are decided.

### Support `/support` (phase 1)
- Free users are sent to the WordPress.org forum. Pro users get email support, with the response time stated.
- The page also links to the docs and the conflict report.
- The contact form lives here; /contact redirects to it.

### About `/about` (phase 2)
Why the plugin exists ("We kept getting the same support call"), told maker to maker. It never names the agency unless you decide to, and it uses real photos only.

### Case studies `/case-studies` (phase 3)
This page is built only once at least two real customers agree to be named. Until then, the homepage placeholder section stays hidden on the live site.

### Blog `/blog` (phase 3)
Practical WooCommerce guides for search, such as "How to bulk edit variation prices". Each post ends with a soft Get it free CTA.

### Account `/account` and checkout
These are hosted by the licensing provider. They need the same logo, colors and wording on the provider's checkout and receipt emails.

### Legal `/legal/*` (phase 1)
Privacy, terms, and refunds (14 days, stated plainly). Plain layout; legal text is reviewed by a professional.

## Launch phases

| Phase | Pages | Why |
| --- | --- | --- |
| **1. Launch** | Home, Features, For agencies, Pricing, Compatibility, Docs (getting started + licenses), Changelog, Support, Legal | Everything needed to install, buy, and get help |
| **2. Growth** | Feature subpages, For store owners, Compare, Calculator, Roadmap, Partners, About, Founding offer | Search traffic, second audience, agency deals |
| **3. Proof and content** | Case studies, Blog, the rest of the docs including developer docs | Needs real customers and time |

That makes 10 page designs in phase 1. Several share templates: the docs article, the legal page and the changelog can use one plain "Read" template. That leaves about **6 unique layouts** to design: Features, Agencies, Pricing, Compatibility, Support, and the Read template.

## Homepage links to update

When these pages exist, the homepage prototype links change:

- "How it works" → /features (now: scrolls to the feature tabs)
- "See agency plans" → /pricing#agency
- "See Studio plan" → /pricing#studio
- "See Store plan" → /pricing#store
- "All case studies" → /case-studies (phase 3; hidden until then)
- "See compatible plugins" → /compatibility
- "Get support" → /support
- "Choose …" buttons → checkout for that plan

## Open decisions

1. **Licensing and checkout provider.** This decides the /account and checkout URLs and how much of checkout we can brand.
2. **Docs location:** docs on the main site, or a docs tool on a subpath.
3. **Domain and product URL style.** This plan uses short root paths (/pricing, /agencies).
4. **Demo:** whether For agencies offers a booked demo call or a sandbox store visitors can try themselves. A sandbox would be the stronger proof.
5. **Partner program terms**, before /partners goes live.

## Design status

- **/agencies:** designed in Figma as "For agencies (v1)" (frame 51:453), with prototype start point "For agencies". Sections:
  1. Nav, with For agencies shown as active.
  2. Centered hero: a client-branded admin screen with a white-label card and the client-sites widget floating over its edges. "Choose Agency" scrolls to the licenses.
  3. Problem told maker to maker, with three sample support tickets. The tickets are an illustration, not real ones.
  4. How it works: save a view, apply it to client sites, add the client's logo.
  5. White label before/after: standard menu with 9 pages vs Northwind Coffee with 5.
  6. Licenses: the Studio, Agency and Agency Unlimited cards from the homepage, plus a link to the Store plan.
  7. Partner program teaser, marked "Coming soon", with an email signup.
  8. Agency FAQ with six questions.
  9. Get started CTA and footer.
- **/pricing:** designed in Figma as "Pricing (v1)" (frame 55:568), with prototype start point "Pricing". Sections:
  1. Nav, with Pricing shown as active.
  2. Header: "Clear plans. Pay per site."
  3. A Free band (€0 on WordPress.org) above the four plan cards.
  4. A trust line: money-back guarantee, data kept if Pro lapses, priced per site.
  5. "Which plan fits?" guide: one row per situation, pointing to a plan.
  6. Comparison table with a sticky header.
  7. Billing FAQ with six questions.
  8. "Not sure yet? Start with the free plugin." CTA, and the footer.

  To confirm before launch:
  - the free plugin's feature list (sample content);
  - the renewal, upgrade and VAT answers, which depend on the licensing provider.
- **/features:** designed in Figma as "Features (v1)" (frame 56:619), with prototype start point "Features". Sections:
  1. Nav, with Features shown as active.
  2. Centered hero: "Everything it does, and what it leaves alone." Below it, the Standard and Simple product screens overlap on teal, with field-count chips.
  3. Four feature rows with image and text on alternating sides, each linking to its phase 2 subpage:
     - Simple view (light teal);
     - Variations and bulk edit (blush, with the bulk-edit card);
     - Views per role (teal, screens-per-role widget);
     - White label (before/after).
  4. "What it never changes" dark band: your data, your other plugins, the way back.
  5. "Free to start. Pro when you grow." teaser with Free and Pro cards.
  6. Get started CTA and footer.

  The field counts (24 vs 6) and the user counts in the roles widget are sample values.
- **/compatibility:** designed in Figma as "Compatibility (v1)" (frame 58:868), with prototype start point "Compatibility". Sections:
  1. Nav.
  2. Split header: "Works with the plugins your store already runs." on the left; on the right, a search field and category filter pills (Web/Tab pill).
  3. Status legend: Works / Works, with a note / Not affected / Known issue.
  4. The plugin list grouped by type: SEO, Translation, Caching, Page builders, Product fields, Payments, Email. Columns: plugin, what we checked, status, last tested.
  5. "Using a plugin that isn't listed?": a conflict report form next to a dark "How we test" panel.
  6. Get started CTA and footer.

  To replace before launch:
  - All rows are sample results, tagged on the page as "Sample results, replace with real test results". Replace them with real test data.
  - The "How we test" steps are a proposal.
  - Plugin names stay text-only: no logos without each brand owner's permission.
- **/support:** designed in Figma as "Support (v1)" (frame 59:915), with prototype start point "Support". Sections:
  1. Nav.
  2. Centered header: "How can we help?", a docs search field and "Popular" topic pills.
  3. Ways to get help: three cards. Read the docs (everyone), Ask on the forum (free plugin), Email us (Pro plans, teal card).
  4. Quick answers: four common questions, each with a short answer and a link to its guide.
  5. Contact: a "Write to us" form (name, email, optional license key, topic pills, message) next to a "What to include" panel and a "When you'll hear back" table.
  6. Footer.

  To confirm before launch:
  - The quick answers describe planned product behavior (field settings, where Switch back sits).
  - "Copy details for support" and its menu path are planned plugin features.
  - Response times per plan are placeholders, tagged on the page.
- **/docs:** designed in Figma as two frames, each with its own prototype start point.
  - "Docs home (v1)" (frame 62:998), start point "Docs". A plain reading page, with no marketing sections:
    1. Nav, with Docs marked as the current page.
    2. Header: the title "Docs" on the left and a search field on the right ("/" opens search).
    3. "New here? Start with these three.": install, set up the first view, switch back. It links to the getting started guide.
    4. "Browse by topic": eight topics with four articles each, laid out as two rows divided by lines.
    5. "For developers": a dark panel with a filter example for `sa_product_fields`.
    6. "Can't find what you need?": links to the forum, email support and the changelog.
    7. Footer.
  - "Docs article (v1)" (frame 64:1037), start point "Docs article". This is the shared "Read" template for docs articles, the changelog and the legal pages:
    1. A docs sidebar on the left with search and the topics, with the current article highlighted.
    2. The article in the middle, 720px wide: breadcrumb, title, lead paragraph, plan and version tags, steps, figure, note box, code block, "Was this page helpful?", and previous/next links.
    3. "On this page" on the right, with a "Still stuck?" link to Support.
    4. The sidebar and "On this page" are meant to stay in place while the article scrolls.

  To confirm before launch:
  - Phase 1 ships Getting started and Licenses and billing only. The other topics show the full structure.
  - The example article and the article titles describe planned plugin behavior: the Simple/Standard switch and Simplified Admin → Views.
  - The filter names `sa_product_fields` and `sa_use_simple_view` are proposals.
  - The version tag is a placeholder.
  - The article figure is the design mock; replace it with a real screenshot.
- **/changelog:** designed in Figma as "Changelog (v1)" (frame 65:1110), with prototype start point "Changelog". Built on the Read template:
  1. Nav.
  2. Header: the title "Changelog" and the line "Every change to Simplified Admin, newest first.", with a visible "Sample entries" tag.
  3. A left column with type filters (All / New / Improved / Fix) and a version list. The latest version is highlighted.
  4. The entries in the middle. Each version shows its number, its date, an optional one-line summary, and one line per change with a New, Improved or Fix label. Pro and Agency changes carry a plan tag.
  5. A right column, "Get updates": how updates arrive, plus links to RSS, the roadmap and "Report a problem".
  6. The left and right columns are meant to stay in place while the entries scroll.
  7. Footer.

  To replace before launch: every version, date and change is sample content that shows the format.
- **/legal:** designed in Figma as three frames on the Read template:
  - "Legal: Refund policy (v1)" (66:1134), with prototype start point "Legal: Refunds".
  - "Legal: Privacy policy (v1)" (66:1252).
  - "Legal: Terms of service (v1)" (66:1371).

  Each page has:
  - A Legal sidebar with Privacy / Terms / Refunds. The current page is highlighted, and in the prototype the sidebar links open the other two pages.
  - The article, 720px wide: title, "Last updated", and a draft tag.
  - "On this page" on the right, with a "Questions? Contact us" link.

  Content:
  - **Refund policy** has a full plain-language draft: a "short version" box and five sections, built on the 14-day money-back guarantee. The renewal rule is left open and marked "To decide".
  - **Privacy and Terms** have the section structure only. Each pink block marks text a lawyer has to write; no legal wording was invented.

  To do before launch:
  - A lawyer writes Privacy and Terms and reviews the Refund policy.
  - Decide whether the 14 days apply to renewals.
  - Fill in the "Last updated" dates.

**Phase 1 design status:** all 10 phase 1 pages are designed: Home, Features, For agencies, Pricing, Compatibility, Docs (home and article), Changelog, Support and Legal.

## Mobile layouts

Every phase 1 page has a 390px mobile frame in Figma. They sit in a row below the desktop pages (y = 11200), each one under its desktop page, and are named "<page> (mobile)". Prototype start point: "Homepage (mobile)".

**Rules applied to every page:**
- **Rows:** rows of similar cards or columns become horizontal sliders (see below). Rows that pair text with a picture, FAQ columns and form fields stack. Small items (pills, footer link columns) wrap.
- **Type scale:** 72→44, 64→40, 56→36, 48→34, 44→32, 36→28, 28→24. Body text stays 15-17px.
- **Spacing:** side padding 20px; section padding 40px top and bottom; hero 64px top.
- **Nav:** the logo, "Get it free" and a menu button. The menu opens the full link list (noted in Figma).
- **Pictures:** product screens and illustrations are the desktop artwork, scaled to fit. The homepage hero uses a larger, cropped view of the admin screen.
- **Equal-height cards:** on mobile they hug their content.

**Page-specific changes:**
- **Plan comparison** (Homepage, Pricing): plan tabs plus one plan's column (Agency shown), instead of the five-column table.
- **Docs article, Legal:** the side lists become a "Section selector" at the top that opens a sheet. "On this page" is hidden.
- **Changelog:** the version list is hidden. The type filters and "Get updates" stay.
- **Compatibility:** the column headings are hidden. Each plugin shows as a stacked item with its status tag.
- **Interactive tabs** (Feature tabs, Audience tabs, FAQ topics): detached into plain frames on mobile, so the tab switching only works in the desktop prototype.

**Prototype links fixed on all inner pages, desktop and mobile:**
- Nav and footer links copied from the homepage used to scroll to homepage sections. They now open the matching page: Features, Pricing, For agencies, Docs, Changelog, Support, Compatibility and the legal pages. Links that name no page go to Home.
- Mobile links go to mobile pages.
- "Get it free" still has no destination (WordPress.org is external).

**Sliders (mobile):** each one is a horizontal row that scrolls sideways in the prototype:
- Cards are 280px wide with a 12px gap, so the next card peeks in at the right edge.
- The row runs to the screen edge, or to the edge of the colored panel it sits in.
- Dots under the row show how many cards there are; the first is larger.
- A Figma note on each slider says the cards snap into place.

Where they are:
- **Home:** the three pillars, the case studies, the stats, the plan cards and the two "Get started" cards.
- **For agencies:** the three steps, the license plans and "Get started".
- **Pricing:** the plan cards, "Which plan fits?" and "Get started".
- **Features:** "What it never changes" (light dots on the dark panel), "Free or Pro" and "Get started".
- **Compatibility:** "Get started".
- **Support:** the three ways to get help.
- **Docs home:** the three "Start here" steps, the eight topic cards (one slider) and "Can't find what you need?".

Kept stacked: the Compatibility conflict-report form, the Docs article previous/next links, the FAQ, the Quick answers and the footer.

### Mobile tabs (swipeable)
- **Compare plans (mobile)** component set `78:2357`: one variant per plan (Store, Studio, Agency, Agency Unlimited). Tapping a plan tab swaps the column (smart animate, 0.25s). Used on Homepage and Pricing mobile.
- **Feature tabs** `79:2398`, **Audience tabs** `79:2618` and **FAQ topics** `79:2729` (mobile): each tab switches its variant. Instances are placed on Homepage mobile.
- Every tab row on mobile is a single-line strip. It runs to the screen edge and scrolls sideways, so the next tab peeks in. Page filter rows work the same way: Support (Popular, contact topics), Compatibility (categories) and Changelog (Show).
- Hover reactions are removed inside the mobile sets because touch screens have no hover.

## Homepage v4: focused on two actions
The homepage now has two jobs: install the free plugin, or choose a Pro plan. Every section leads to one of those two buttons.

| Order | Section | Job |
| --- | --- | --- |
| 1 | Hero | "Get it free" plus "See Pro plans", with the line "Free on WordPress.org · Pro from €79 a year · 14-day money-back" |
| 2 | Feature tabs | Shows what the product does |
| 3 | Pricing: "Start free. Go Pro later." | A Free row (€0, Get it free) above the four Pro plans, then a link to the full comparison on the pricing page |
| 4 | Short FAQ | Four questions people ask before buying: data, switching back, stopping Pro, refund |
| 5 | Get started | Two cards: "Install the free plugin" and "Get more with Pro" |

- Length: desktop went from 10,555px to about 5,000px, and mobile from 11,987px to about 6,000px.
- Removed from the homepage:
  - three pillars
  - testimonial and stats
  - case studies
  - audience tabs (the For agencies page covers this)
  - metrics
  - plugin logos (the Compatibility page covers this)
  - the comparison table (the Pricing page covers this)
  - FAQ topic tabs
- The long versions are kept as "Homepage v3 (archive: long version)" (`83:2412`) and its mobile version (`83:3448`). The proof sections can return once real quotes, case studies and numbers exist.

## Features and Pricing: trimmed
Both pages got the same treatment as the homepage. The long versions are kept as "… v1 (archive: long version)":

| Archive | ID |
| --- | --- |
| Pricing | `85:3015` |
| Features | `85:3462` |
| Pricing mobile | `85:3850` |
| Features mobile | `85:4133` |

**Pricing:** 4,571 → 3,183px on desktop, 5,381 → 4,339px on mobile.
- Removed "Which plan fits?". It repeated the one-line description on each plan card.
- The comparison table now sits in a closed accordion, "Compare every feature". Tapping the bar opens it.
  - Desktop component: Web/Compare accordion `85:2921`.
  - Mobile component: Web/Compare accordion (mobile) `85:3010`. When open, it shows the swipeable plan tabs.
- The Get started cards are shorter (280px).

**Features:** 5,836 → 4,348px on desktop, 6,573 → 5,661px on mobile.
- Removed the large screen picture from the hero. The first feature section, right below, shows the same screen.
- Removed the Get started section. The "Free to start. Pro when you grow." block already gives both choices.

### Features mobile: feature slider
- The four feature sections are now one section, "Features (slider)" (`86:3067`). Each card is 300px wide. You swipe sideways, and slider dots sit underneath.
- Each card has the feature's picture (fit into a 300×240 area on the panel color), its label, title, short text and "More about…" link.
- The checklists were left off the cards to keep them short. The full lists are still on desktop and in the archive (`85:4133`).
- Page length: 5,661 → 3,149px.
