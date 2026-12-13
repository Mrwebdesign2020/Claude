# How many WooCommerce relaunches do agencies do? (13 December 2026)

This answers the board's shared risk: unknown market size and unknown frequency per agency. Script: `relaunch_market_size.py`; output: `market-size-output.txt`.

**No public source counts WooCommerce relaunches directly.** This estimate combines two kinds of data:
- **Hard data:** live store counts, platform switching, and a 622-agency survey.
- **Assumptions:** the ratios linking them. These are marked as assumptions, and the pilot or one paid data pull can replace them.

## Answer in short

| Question | Estimate | Confidence |
|---|---|---|
| Agency-led WooCommerce relaunches into a **new install**, worldwide, per year | **~15,000 (low) · ~70,000 (base) · ~140,000 (high)** | Medium: hard store counts, assumed ratios |
| In the Netherlands, per year | **~350 · ~1,700 · ~3,400** | Low to medium |
| Per typical agency that offers e-commerce, per year | **~0.5–1** | Medium: derived from survey revenue and price data |
| Per WooCommerce-specialist agency, per year | **~2–5** (top 10%: 5+) | Low to medium |
| Share of the market Relaunch needs for €60k a year | **0.15–1.4%** of agency-led Woo relaunches (about 215 paid relaunches) | Follows from the above |

**What it means:**
1. **The total market is not the problem.** Even the low scenario has tens of thousands of relaunches a year worldwide. A few hundred paid relaunches is a small share.
2. **Frequency per agency is the problem.** It is lower than the pricing model assumed. Most agencies do about one WooCommerce relaunch a year, not 4 or 12.
3. **So the business depends on reach, not on repeat use.** You need many agencies buying once or twice a year. This supports per-relaunch pricing. It argues against subscriptions, and against prepaid packs for anyone except specialists.

## 1. Top-down: from live stores

**Hard data** (StoreLeads, "[State of WooCommerce in 2026](https://storeleads.app/reports/woocommerce)", updated 11 Dec 2026):
- **4,302,967 live WooCommerce stores.** BuiltWith counts more, about 6 million detected sites ([BuiltWith trends](https://trends.builtwith.com/shop/WooCommerce)). StoreLeads is the stricter count of real stores.
- **Stores by number of products:** 1,200,349 sell 1–9 products and 681,828 sell 10–24. **970,758 stores (22.6%) sell 100 or more products**, and 601,524 sell 250 or more. Small stores with a handful of products rarely need a migration tool, so 100+ products is used as the "serious store" base.
- **Netherlands:** 103,999 live WooCommerce stores, eighth in the world.
- **Leaving WooCommerce:** 44,444 merchants moved to other platforms in the last 90 days, and 27,343 joined from other platforms. That is about 4% of stores a year leaving, which caps how many redesigns end up on another platform.

**Assumptions** (no neutral survey exists; see section 4):

| Factor | Low | Base | High | Basis |
|---|---|---|---|---|
| Store base | 250+ products | 100+ products | 100+ products | StoreLeads bands |
| Years between major redesigns | 4 | 3 | 2.5 | Agency blogs commonly say 2–3 years for e-commerce ([example](https://websitemaintenanceservices.org/how-often-should-you-redesign-your-website/)). One Databox survey cited by Orbit Media found 49% of 145 SMBs fully redesigned within two years ([via Kite](https://kite.ai/blog/should-you-redesign-your-website-the-signs-it-s-time-a-refresh-versus)). |
| Stays on WooCommerce | 80% | 85% | 90% | About 4% a year leave, and more are likely to leave at a redesign |
| Rebuilt as a **new install** with data moved (not redesigned in place) | 25% | 40% | 50% | **The weakest number.** Many redesigns keep the live database and deploy only the new theme ("code up, data down"). That stops working once the structure changes or the page builder changes ([Business Bloomer](https://www.businessbloomer.com/how-to-migrate-a-woocommerce-site-to-a-new-design-without-losing-data/)). |
| Done by an agency or freelancer | 50% | 65% | 80% | Assumption |

**Result:** about **15,000 / 71,500 / 140,000** relaunches a year worldwide. Applying the same rate to the Netherlands gives **about 360 / 1,700 / 3,400**.

## 2. Bottom-up: from agencies

**Hard data:** [The Admin Bar, State of the WordPress Agency 2026](https://theadminbar.com/2026-survey/). It surveyed 622 WordPress agencies and freelancers in March 2026 about 2025 (raw CSV downloaded and analysed; not stored in the repo).
- 59% are solo, the median team is 1 person, and the mean team is 2.4 people. 299 are in the US and 15 in the Netherlands.
- **263 of 622 (42%) offer e-commerce.** There is no WooCommerce-specific question.
- The most common average project price is $2,500–4,999 (232 respondents), then $5,000–9,999 (150).
- The survey doesn't ask how many websites a respondent builds. **I estimated it** per respondent as revenue × (1 − recurring share) ÷ average project price, using band midpoints. That counts all non-recurring revenue as website builds, so it is an **upper bound**.

| Agencies offering e-commerce (n = 261) | Website projects per year |
|---|---|
| Median | 12.7 |
| 25th–75th percentile | 7–23.5 |
| 90th percentile | 44 |
| Teams of 3 or more, median | 17.7 |

**Assumptions:**
- WooCommerce stores make up 20% (generalist), 30% (typical) or 60% (Woo specialist) of their builds.
- Half of those builds replace an existing Woo store.
- 40% of those are new installs with data moved (the top-down base).

**Result: WooCommerce relaunches per agency per year**

| | Generalist | Typical | Woo specialist |
|---|---|---|---|
| Median agency offering e-commerce | 0.5 | 0.8 | 1.5 |
| Team of 3+ | 0.7 | 1.1 | 2.1 |
| Top 10% by volume | 1.8 | 2.6 | 5.3 |

**Cross-check:** the base scenario's 71,500 relaunches a year at about 1 per agency implies tens of thousands of agencies and freelancers doing WooCommerce rebuilds worldwide. Curated directories list far fewer **specialists**: Ecommerce Guide lists [436](https://ecommerceguide.com/agencies/woocommerce/), RevenueBase finds [2,823](https://revenuebase.ai/companies/browse/woocommerce-development-agencies) and DesignRush [6,267](https://www.designrush.com/agency/ecommerce/woocommerce). That fits a market where most relaunches are done by generalists and freelancers who do one now and then. Those are exactly the people who don't want to master WP All Import for a once-a-year job.

## 3. What changes in the business model

The pricing model assumed 1.5 / 4 / 12 migrations a year for freelancers / small agencies / mid agencies. The research points to **about 0.8 / 1.5 / 5** (generalist freelancer / typical agency / Woo specialist).

| | Old frequency assumption | Revised |
|---|---|---|
| Relaunches per paying account per year (same 45/40/15 mix) | 4.1 | **1.7** |
| Revenue per account at v2 prices (€279 average, 5% refunds) | ~€1,030 | **~€450** |
| **Paying accounts needed for €60k a year** | 58 | **~130** |

Consequences:
- **Per-relaunch pricing is right.** Subscriptions and "unlimited" would ask a once-a-year buyer to pay all year.
- **Prepaid balance is for specialists only.** Keep the €1,500 tier and question the €4,000 tier until the pilot shows an agency doing 10 or more relaunches a year.
- **Price matters more than volume per account.** The v2 price increase is what keeps the target within reach. At the v1 prices with the revised frequency, you would need about 240 accounts.
- **Marketing has to catch the moment.** An agency needs Relaunch about once a year, at the point of quoting a rebuild. That makes the free scan as a sales audit, the quote text, and showing up in "how do I migrate WooCommerce orders to a new site" searches more important than anything that relies on staying top of mind. Support threads on exactly this problem keep appearing ([1](https://wordpress.org/support/topic/migrating-woocommerce-from-an-old-site-to-new), [2](https://wordpress.org/support/topic/2758461), [order history lost after a rebuild](https://freshysites.com/resources/woocommerce-order-history-restoration/)).
- **The Netherlands alone is too small** for the base case: about 1,700 relaunches a year, and reaching a large share is unrealistic. Launch in English from day one, using Dutch agencies as the pilot and case studies.

## 4. Correction: WP All Import is not only WooCommerce

You're right. WP All Import imports **any post type**: custom post types, ACF and other custom fields, taxonomies and users. WooCommerce products, orders and customers are handled by add-ons. That changes three things:

1. **Its 100,000 installs are not a measure of WooCommerce migration demand.** Many agencies own it for content imports, feeds and CPT work. I don't use that number for market size anywhere above.
2. **The switching barrier is higher.** Agencies already pay for WP All Import for other jobs, so "I already have a tool" is the main objection. Relaunch has to win on what WP All Import leaves to you in a relaunch: building the mapping, syncing until go-live, and the proof. It can't win on "import". The positioning (v2) already avoids competing on import.
3. **It shows the larger next market.** Most agency builds are not shops: 42% of agencies offer e-commerce at all, and Woo stores are a fraction of their builds. A non-shop relaunch with CPTs and custom fields (a directory, a property site, a knowledge base) has the same problem: restructure the content, keep it in sync until go-live, prove nothing was lost, redirect the URLs. **"Relaunch for any WordPress content"** is the expansion market the Monopoly lens asked for. It is probably several times larger than WooCommerce alone. It is **not for v1**. Mention it in the roadmap and test interest in the pilot ("would you use this for a non-shop rebuild?").

## 5. How to replace the assumptions with facts

In order of cost:

1. **Your own agency:** count WooCommerce relaunches over the last 24 months, and how many were new installs with data moved. Free, today.
2. **Pilot and network poll (January):** three questions to 20–50 agencies:
   - "How many WooCommerce rebuilds did you deliver in 2026?"
   - "How many of them were on a new install?"
   - "How did you move orders and customers?"

   This replaces the bottom-up ratios.
3. **Measure the redesign rate directly (paid, about one month of StoreLeads or BuiltWith):** take WooCommerce stores with 100+ products and count those whose theme or page builder changed in the last 12 months. That gives the redesign rate. Stores whose domain kept its name but whose order numbering or product URLs changed suggest a new install. This replaces the weakest assumption.
4. **`/founder-competitors` and `/founder-consumer`** for the buyer side, and **`/founder-cfo`** with about 130 accounts as the new target.

## Sources

- [StoreLeads: State of WooCommerce in 2026](https://storeleads.app/reports/woocommerce): store counts, product bands, countries, platform switching
- [BuiltWith: WooCommerce usage](https://trends.builtwith.com/shop/WooCommerce)
- [The Admin Bar: State of the WordPress Agency 2026](https://theadminbar.com/2026-survey/), and its raw CSV
- [Kite (citing Orbit Media and Databox)](https://kite.ai/blog/should-you-redesign-your-website-the-signs-it-s-time-a-refresh-versus): the redesign survey
- [Website Maintenance Services: redesign guide](https://websitemaintenanceservices.org/how-often-should-you-redesign-your-website/): the 2–3 year rule of thumb
- [Business Bloomer: migrating a WooCommerce site to a new design](https://www.businessbloomer.com/how-to-migrate-a-woocommerce-site-to-a-new-design-without-losing-data/)
- [Kinsta: WooCommerce staging](https://kinsta.com/blog/woocommerce-staging/)
- [Freshy: order history restored after a rebuild](https://freshysites.com/resources/woocommerce-order-history-restoration/)
- [Ecommerce Guide](https://ecommerceguide.com/agencies/woocommerce/), [RevenueBase](https://revenuebase.ai/companies/browse/woocommerce-development-agencies), [DesignRush](https://www.designrush.com/agency/ecommerce/woocommerce): agency directory counts
- WordPress.org support threads: [1](https://wordpress.org/support/topic/migrating-woocommerce-from-an-old-site-to-new), [2](https://wordpress.org/support/topic/2758461)
