# Relaunch: SEO strategy, top to bottom of funnel

Data: DataForSEO (Labs keyword overview, keyword suggestions, SERP competitors), Google US English and Google Netherlands Dutch, pulled 16 December 2026. Volumes are monthly averages over the last 12 months. The full keyword list is in `seo-keywords.csv`.

## 1. What the data says

**The buying searches are tiny.** People who already know they need what Relaunch does barely search for it:

| Search (US) | Per month | Difficulty (0–100) |
|---|---|---|
| woocommerce migration | 50 | 9 |
| migrate woocommerce to woocommerce | 50 | 21 |
| woocommerce migration plugin | 10 | 57 |
| wp all import alternative | 10 | low |
| litextension alternative / cart2cart alternative | 10 | low |

So Relaunch can't live on bottom-of-funnel keywords. Traffic has to come from the jobs around a relaunch: redesigning a store, protecting SEO during a migration, and moving products, orders and customers by hand. Those searches have real volume, and the people making them are exactly the people Relaunch replaces manual work for.

**The money is in "SEO + redesign".** "website redesign seo" and its variants are about 390 a month in the US with a $107 CPC. The CPC is that high because agencies pay for these clicks, and agencies are Relaunch's buyer. Difficulty is 3–15, which is low enough for a new site to rank.

**Manual migration searches are the bridge.** People searching how to export or import orders, customers and products are halfway into the job Relaunch automates:

| Search (US) | Per month | Difficulty |
|---|---|---|
| woocommerce import products (and 12 variants) | 170 | 31–40 |
| woocommerce export orders (and variants) | 140 | 28 |
| woocommerce export products | 110 | 30 |
| export woocommerce customers | 50 | 2–14 |
| import orders into woocommerce | 40 | 14–17 |
| how to export woocommerce orders | 70 | 11–18 |

**The brand name fits a real search.** "website relaunch checklist" is 140 a month with difficulty 6, and it is the same cluster as "website launch checklist". The name Relaunch can own this term.

**Who ranks today:**
- woocommerce.com is #1 for most WooCommerce terms.
- wpallimport.com is #3–4 and litextension.com is #2 for "woocommerce migration".
- Reddit and YouTube appear on almost every search (Reddit is #1 for "website redesign seo" and #2 for "import orders into woocommerce").
- Semrush, Webflow and Search Engine Land own "seo website migration".
- Most of these results show a Google AI Overview.

What this means:
- Each piece needs a **video** version and a **Reddit** presence, not just a blog post.
- Content should be built so AI answers can quote it: short definitions, numbered steps and tables.

**Competitor brand searches are shrinking fast** year on year: WP All Import −63%, LitExtension −71%, Cart2Cart −67%. Part of that demand is moving to AI answers. Being the tool that ChatGPT, Perplexity and AI Overviews name for "migrate WooCommerce to a new WooCommerce store" matters as much as blue links.

**The Netherlands is too small for SEO alone.** The biggest Dutch searches:
- "website redesign" (the English term) at 1,900 a month;
- seo migratie 70, website migratie 50, website vernieuwen 50 and website verhuizen 50;
- webshop migratie 10.

Dutch pages are worth having for trust, but Dutch agencies are better reached directly: partners, communities, events.

**Watch out when adding up volumes.** DataForSEO groups synonyms, so the 13 "import products" variants share the same 170. Count each cluster once.

## 2. The funnel

Relaunch's buyer is the **agency developer or project lead** doing a client relaunch, not the store owner. Every stage is written for them.

### TOF: they are planning a redesign and worry about SEO and data

Goal: be the trusted source on "relaunching a store without losing anything". Collect email addresses.

| Page | Main keywords (US/month) | Format |
|---|---|---|
| **Website relaunch checklist (ecommerce edition)** | website relaunch checklist / website launch checklist 140, website redesign checklist 90 | Pillar page + downloadable checklist (lead magnet) |
| **SEO during a website redesign: how to keep your rankings** | website redesign seo ~390 (cluster, $107 CPC), seo friendly website redesign 320 | Pillar page, with a section on redirects |
| **SEO website migration checklist** | seo website migration 260, website migration checklist seo 210, website migration checklist 140 | Guide + checklist, comparison table |
| **Ecommerce replatforming: what changes and what you must keep** | replatforming 480, ecommerce replatforming 140, ecommerce migration 90 | Guide |
| **Ecommerce website redesign: a project plan for agencies** | ecommerce website redesign 90, ecommerce website redesign services 210 | Guide |
| **Website redesign proposal template for agencies** | website redesign proposal template 170, website redesign rfp 390 | Template download (lead magnet); includes a "data migration" line item |
| **How much does a website redesign cost (and the hidden migration cost)** | website redesign cost 260, how much does a website redesign cost 110 | Article with a calculator |

### MOF: they are migrating by hand and hitting problems

Goal: solve the manual step honestly, then show the hours it costs and offer Relaunch.

| Page | Main keywords (US/month) | Hook to Relaunch |
|---|---|---|
| **How to export WooCommerce orders (and move them to a new store)** | woocommerce export orders 140, how to export woocommerce orders 70, export woocommerce orders csv 40 | CSV loses refunds, notes and order numbers. Relaunch keeps them. |
| **How to import orders into WooCommerce** | import orders into woocommerce 40, woocommerce import orders 40 | Statuses, HPOS and old order numbers |
| **How to import products into WooCommerce (with variations and custom fields)** | woocommerce import products 170, woocommerce csv import 50 | Field mapping when the new design changed the structure |
| **How to export and import WooCommerce customers (and keep their passwords)** | export woocommerce customers 50, import customers into woocommerce 20 | Password hashes move, so customers don't have to reset |
| **Moving WooCommerce products to another site** | transfer woocommerce products to another site, woocommerce export products 110 | Images, attributes, upsells re-linked |
| **WooCommerce redirects after a redesign: 5 formats** | woocommerce redirects, 301 redirect, website migration seo | Relaunch's redirect export (CSV, Redirection, Rank Math, .htaccess, nginx) |
| **Keeping orders when you push a staging site live** | woocommerce staging site, woocommerce staging (small, but exact intent) | Relaunch's sync until go-live |
| **HPOS migration explained** | woocommerce hpos 30, hpos woocommerce 20 | Relaunch writes to HPOS and the old order tables |

Each MOF page shows the manual way in full, then one box: "Doing this for a client relaunch? Relaunch moves products, customers and orders in one run and proves nothing was lost."

### BOF: they are comparing tools

Goal: convert. These pages get little traffic, but almost every visitor is ready to buy. The call to action on every BOF page is the **free scan**: no account, and it shows the exact price before the agency writes its quote. Every BOF page also carries the promise from the pricing spec: *"One payment per relaunch, everything until go-live included. Verified, or you don't pay."*

| Page | Main keywords | Notes |
|---|---|---|
| **WooCommerce to WooCommerce migration** (main product landing) | woocommerce migration 50, migrate woocommerce to woocommerce 50, woocommerce migrate 50, woocommerce migration plugin 10 | LitExtension sits at #2 with a page aimed at platform switches; ours is the only one built for WooCommerce → redesigned WooCommerce |
| **Relaunch vs WP All Import** | wp all import alternative, wp all import pro 170 (brand), wp all import orders | WP All Import needs one import per type plus manual linking; show the hours |
| **Relaunch vs LitExtension / Cart2Cart** | litextension alternative, cart2cart alternative, litextension review, cart2cart review | Both are built for switching platforms. Compare prices per relaunch (Small €149 / Medium €349 / Large €749, free under 100 products) and "verified or you don't pay". Relaunch runs on your own server and the old store stays read-only. |
| **Relaunch vs cloning plugins (Duplicator, All-in-One WP Migration)** | all in one wp migration 720, duplicator pro 260, wordpress website migration plugin 590 | Big volume, different job: cloning overwrites the new design and loses orders placed since the copy. Explain when to use which. |
| **Pricing** | (brand) | One price per relaunch, set by the free scan; prepaid balance for agencies (+20% / +30%) |
| **Case study: [first client relaunch], X products, Y orders, 0 lost** | website migration case study, website redesign case study | Use the check report and the Relaunch Verified PDF from the January pilot |
| **WordPress.org plugin listing** | the directory's own search: "migration", "woocommerce export", "import orders" | Title, short description and tags are BOF SEO too |

## 3. How the stages link

- Every TOF pillar links to 2–3 MOF guides ("the data part of your relaunch") and to the product landing.
- Every MOF guide ends with the product box and links to the comparison page that fits (export orders → vs WP All Import; staging → sync feature).
- Every BOF page links back to the checklist download, for visitors not ready yet.
- The lead magnets (relaunch checklist, proposal template) start an email sequence: SEO during a relaunch → the data you'll forget → how Relaunch does it → case study → trial.

## 4. Beyond Google

- **YouTube:** YouTube ranks on 8 of the 9 core searches, #2 for "woocommerce export orders". Make a 3–6 minute screen recording for each MOF guide.
- **Reddit:** Reddit is #1–3 on several searches. Answer migration and redesign threads in r/woocommerce, r/Wordpress and r/webdev, disclosing that you're the maker. Write answers people would upvote, not ads.
- **AI answers:** each page starts with a one-paragraph answer, then numbered steps and a comparison table. Make sure the WordPress.org listing and docs are crawlable. Check every month what ChatGPT and Perplexity name for "migrate WooCommerce to a new WooCommerce store".
- **Netherlands:** four Dutch pages (website migratie, SEO bij een nieuwe website, webshop overzetten, redirects), plus direct outreach to Dutch WooCommerce agencies. That reaches more buyers than Dutch SEO can.

## 5. Order of work

| When | What |
|---|---|
| Month 1 | Product landing (WooCommerce to WooCommerce migration), pricing, WordPress.org listing copy, "Website relaunch checklist" pillar + download |
| Month 2 | "SEO during a website redesign" pillar, the 3 order/customer MOF guides, first 3 videos |
| Month 3 | Comparison pages (WP All Import, LitExtension/Cart2Cart, cloning plugins), redirects guide, staging guide |
| Month 4 | Case study from the first real relaunch, proposal template, replatforming guide, Dutch pages |
| Ongoing | Reddit answers weekly, one MOF guide + video every two weeks, monthly AI-answer check |

## 6. What to measure

Traffic will stay modest, so success is measured in buyers, not visits.

- **BOF:** product landing and comparison page visits, then **free scans**, then paid relaunches. Free scans are the main metric: agencies do about one WooCommerce relaunch a year (per the pricing research), so a scan done today may only turn into a payment months later.
- **MOF:** clicks from guides to the product box; target 5% or more.
- **TOF:** checklist and template downloads, then how many of those people run a free scan within 12 months. The email list matters because the buying moment comes about once a year.
- **Rankings:** top 3 for the 10 BOF terms and top 10 for the TOF pillars within 6 months. Track with DataForSEO's rank tracking or Search Console.
- **AI mentions:** whether Relaunch is named for the 5 core questions, checked monthly.

## 7. Caveats

- The volumes are Google Ads estimates. For small numbers (10–50) they are rough and often rounded up.
- Agencies also find tools through WordPress.org, Facebook groups, Slack communities and recommendations, and none of that shows up in this data.
- The product isn't public yet: no domain, no backlinks. The low difficulty scores (most under 30) are what make this plan realistic for a new site, but expect 3–6 months before rankings show up.
