# Simplified Admin for WooCommerce – brand, positioning and pricing

11 Dec 2026 · draft for discussion · companion to the v1 build plan

## Summary

**Story in one line:** WooCommerce is powerful enough; it just doesn't feel that way. We give store owners an admin as calm as Shopify's, on a store they still fully own.

**Who we sell to first:** small and mid-sized agencies (2–25 people) that build and maintain WooCommerce stores, and through them their clients. Store owners who find us on WordPress.org are the second audience, not the first.

**What we're really selling:** fewer support calls, faster handovers and clients who stay on WooCommerce (and with the agency) instead of leaving for Shopify.

**Pricing:** a fully useful free plugin on WordPress.org; Pro at €79 / €169 / €399 / €799 a year (1, 5, 25 and unlimited sites); agency plans include white label. A founding-member offer for beta stores and the first 100 agencies.

**Decisions this document needs from us:**

1. Agree the positioning statement and the five core values (they become copy, readme and sales deck).
2. Agree the Free/Pro split proposed under *Pricing* (closes an open question in the build plan).
3. Pick the sales platform: recommendation is Freemius for launch (closes the other open question).
4. Agree which numbers we measure in the beta, so the value story rests on our own data instead of estimates.

## Brand story: we kept losing good clients to a simpler screen

### The origin

We build WooCommerce stores for clients. The stores worked. The clients still called.

*"How do I add a size?" "Why are there 48 variations and which one is the black medium?" "My friend's on Shopify and it looks so easy."*

The calls were rarely about something WooCommerce couldn't do. They were about something it made hard to *see*: twelve menu items that mean nothing to a shop owner, a variations panel built for developers, settings spread across screens. Every handover ended with a training session, a PDF manual, and a quiet worry that next year the client would move to Shopify — giving up their data ownership, their freedom, their lower costs, and us.

So we stopped trying to train people into WooCommerce and started reshaping WooCommerce around people. Not a new platform, not a fork, not a page builder: a calmer admin on top of the one they already have. Same data, same plugins, same URLs. Switch it off and everything is exactly where it was.

### The story structure we tell everywhere

| Role | In our story |
|---|---|
| **Hero** | The store owner who wants to run a shop, not learn software — and the agency that wants happy clients without endless support |
| **Problem (external)** | Products with variations take too long and go wrong; the admin is crowded and inconsistent |
| **Problem (internal)** | "I feel stupid in my own store." / "We're paid to build, not to answer the same question every week." |
| **Problem (philosophical)** | Owning your store shouldn't mean putting up with a harder tool |
| **Guide** | Us: an agency that had the same problem and solved it for our own clients first |
| **Plan** | Install free → set up a variable product in minutes → brand it as your own |
| **Success** | Clients manage their own catalogue confidently; agencies hand over in an hour; nobody migrates |
| **Failure avoided** | A costly migration to a rented platform, lost data control, lost clients |

**Our antagonist is complexity, never WooCommerce.** We love WooCommerce and say so; the WooCommerce community is where our users and partners are. We compare with Shopify only on ease of use, never by attacking it.

## Positioning: the admin layer that makes WooCommerce feel as easy as Shopify

### Best-fit customers

| Segment | Who | Why they care most | Priority |
|---|---|---|---|
| **Agencies & freelancers** | 2–25 people, maintaining 10–150 WooCommerce stores, often on care plans | Support hours on care plans are fixed-price: every "how do I…" call eats margin. Losing a client to Shopify loses the build *and* the retainer | First |
| **Store owners with variable products** | Fashion, shoes, jewellery, print-on-demand, food & drink with sizes; 20–2,000 products | Variations are their daily work and their biggest pain | Second (mostly via WordPress.org and agencies) |
| **Developers / implementers** | Freelance WP devs who build for others | Want a client-proof admin without writing custom code per project | Third (often become agency buyers) |

Not for: stores with heavily customised admin workflows built in-house, or enterprise teams with their own back-office.

### Competitive alternatives (what customers do today)

| Alternative | What they get | Where it falls short |
|---|---|---|
| **Move to Shopify** | Simple admin | Migration cost, monthly subscription and app fees, transaction fees without Shopify Payments, loss of WordPress freedom and content, the agency often loses the client |
| **Do nothing + train clients** | No cost upfront | Repeated training, manuals, unbilled support hours, unhappy clients |
| **Admin customisers** (menu editors, white-label plugins) | Hidden menu items, a logo | Cosmetic only; the product and variations screens stay just as hard |
| **Variation plugins** (bulk editors, swatches, variation tables) | One part fixed | Yet another screen in another style; no coherent admin; often 2–3 plugins stacked |
| **WooCommerce's new product editor** | Modern product form | Still experimental, limited extension support, no menu or branding |
| **Custom admin built by the agency** | Exactly right | Expensive per client, breaks on updates, hard to maintain |

### What only we combine

1. **A whole simplified admin, not one fixed screen:** menu, product editor, variations, products list and branding designed as one product.
2. **The best variations editor in WooCommerce:** set up a 40-variation product in minutes, edit like a spreadsheet, bulk-adjust prices with rounding.
3. **Nothing locked in:** native WooCommerce data, no own tables, a "full WordPress menu" switch on every screen, off is off.
4. **Plays well with the 20–40 plugins a real store runs:** their fields and menus stay, grouped under "More settings".
5. **Built by an agency, for agencies:** white label, per-role menus, branding per client.

### Category

We name the category plainly so WordPress.org search and buyers understand it at once: **"a simplified admin for WooCommerce"**. We avoid inventing a category ("commerce experience layer") that we'd have to explain.

### Positioning statement

> For **agencies and store owners** who find the WooCommerce admin harder than it should be, **Simplified Admin for WooCommerce** is the **simplified admin** that makes managing products — above all products with variations — as easy as on Shopify. Unlike admin menu editors or single-purpose variation plugins, it redesigns the whole admin as one product, while every product, order and plugin stays native WooCommerce, so it can be switched off at any time without losing anything.

### Messaging hierarchy

**One-liner:** The WooCommerce admin, made simple.

**Value proposition:** Manage your WooCommerce store as easily as on Shopify — without leaving WooCommerce.

**Three pillars (the order of every landing page, readme and deck):**

| Pillar | Headline | Proof |
|---|---|---|
| **Simple** | Variations in minutes, not an afternoon | First-time templates, spreadsheet-style table, bulk edit, colour and image swatches |
| **Safe** | Your data never moves | Native WooCommerce data, works with your plugins, one click back to the standard admin |
| **Yours** | Your brand, your client's store | Logo, colours, login page and emails; white label for agencies |

**By audience:**

- **Agency:** "Hand over WooCommerce stores your clients can actually run. Fewer support calls, a branded admin, and no more losing clients to Shopify."
- **Store owner:** "Add a T-shirt in 6 colours and 5 sizes in minutes. Change every price at once. See your store the way you think about it."
- **Developer:** "Hooks, not hacks. Native CRUD and REST, no custom tables, no core edits, WordPress naming everywhere. Deactivate and it's gone."

**Tagline candidates** (to test, pick one): *"WooCommerce, without the learning curve."* · *"All of WooCommerce. None of the clutter."* · *"Own your store. Enjoy running it."*

**Words we use / avoid:**

| Use | Avoid |
|---|---|
| simple, clear, calm, your store, switch back any time, works with your plugins | revolutionary, AI-powered, Shopify-killer, "Woo" as a name, jargon like CRUD in customer copy |
| WordPress terms: Publish, Update, Regular price, Attributes & Variations | renamed concepts ("Items", "Listings") that agencies wouldn't recognise |

Naming note: WordPress.org doesn't allow a plugin name or slug to *start* with a trademark, so "Simplified Admin for WooCommerce" (trademark last) is the right pattern. If we later want a short brand name for the Pro site and agency programme, keep "for WooCommerce" as the descriptor.

## Core values: five promises we can keep in every release

Each value comes from the build plan's principles and is phrased as a promise to customers. A feature or a piece of copy that breaks one is changed.

| Value | Promise to customers | What it means for us |
|---|---|---|
| **Clarity over cleverness** | "You'll understand every screen the first time." | Fewer options, WordPress naming, no hidden gestures; we cut features before we add settings |
| **Your store stays yours** | "Your data never leaves WooCommerce." | No own tables, no lock-in, no data sent anywhere without opt-in; Pro never holds features hostage in the free plugin |
| **Always a way back** | "Switch back any time. Nothing breaks, nothing is lost." | Full-menu and classic-editor links on every screen; deactivation is tested every release |
| **A good neighbour** | "Your other plugins keep working." | Test the top extensions, fix conflicts fast, credit and support the WooCommerce ecosystem |
| **Built by makers, for makers** | "Made by an agency that uses it on real client stores." | We dogfood on our own client stores, answer support ourselves, and publish a public changelog and roadmap |

## Value-based selling: price against the hours and clients it saves

Sell outcomes, not features. Every conversation lands on one of four value drivers, with numbers the buyer fills in themselves.

### The four value drivers

| Driver | For whom | How to measure |
|---|---|---|
| **Support hours saved** | Agencies on care plans | Admin "how do I…" tickets per store per month × time per ticket × hourly rate |
| **Clients retained** | Agencies | Clients lost to Shopify (or at risk) per year × yearly value (retainer + hosting + small projects) |
| **Product setup time saved** | Store owners | Variable products added per month × minutes saved × value of their hour |
| **Migration avoided** | Store owners considering Shopify | One-off migration cost + subscription and app fees + possible transaction fees, over 3 years |

### Worked examples (illustrative, to replace with beta data)

These figures are assumptions for the sales calculator, not results. The beta is there to replace them.

**Agency with 30 client stores on care plans, €75/hour**

| Item | Assumption | Per year |
|---|---|---|
| Admin support time today | 45 min per store per month | 270 hours = €20,250 |
| Reduction with a simpler admin | 40% | **€8,100 saved** |
| Faster handover training | 2 hours saved per new store, 8 new stores a year | **€1,200 saved** |
| One client kept from migrating | €2,400 yearly retainer | **€2,400 kept** |
| **Total value** | | **≈ €11,700** |
| Agency licence (25 sites) | | €399 |
| **Return** | | ≈ 29× |

**Store owner, clothing, adds 15 variable products a month**

| Item | Assumption | Per year |
|---|---|---|
| Time per variable product today | 35 min | |
| Time with variations editor | 10 min (25 min saved) | 75 hours |
| Value of the owner's hour | €40 | **€3,000** |
| Pro, 1 site | | €79 |

**Migration avoided:** a Shopify migration for a mid-size catalogue typically costs an agency fee in the thousands, plus monthly plan and app fees, plus a transaction fee on third-party payment providers if Shopify Payments isn't used. Against that, €79–169 a year is an easy sell. *(Use the client's real quotes and Shopify's current price list in each conversation; plans and fees change.)*

Rule of thumb: our price should stay below **10% of the value** a customer can see on their own calculator. That leaves room for a clear "yes" without a discount.

### Discovery questions

**Agencies**

1. How many WooCommerce stores do you maintain, and how many are on fixed-price care plans?
2. Roughly how many support questions a month are "how do I do X in the admin"?
3. How long does a handover or training session take for a new store?
4. Have you lost a client to Shopify (or had one ask about it) in the last two years? What was that client worth per year?
5. What do you install today to make the admin client-friendly? What does that stack cost and break?

**Store owners**

1. How many products have sizes, colours or other options? How many variations does your largest one have?
2. How long does it take to add a new variable product? To change prices across a range?
3. Who updates the store: you, staff, or your agency (and do they bill for it)?
4. Have you considered moving to Shopify? What held you back?

### Objection handling

| Objection | Answer |
|---|---|
| "Another plugin on an already heavy site." | It replaces several (menu editor, white label, variation bulk editor, swatches). It loads only in the admin, plus swatches on product pages. |
| "What if you stop maintaining it?" | Your data is plain WooCommerce. Deactivate and the standard admin is back, untouched. That's a design rule, not a promise in small print. |
| "Will it break my other plugins?" | Their fields and menus stay, under "More settings" and the full menu. We test the 15 most-used extensions every release. Try it free on staging first. |
| "My client is already used to the WooCommerce admin." | Each user can switch the simplified view off. Nobody is forced to change. |
| "Why not just move them to Shopify?" | Because migrating costs more than a decade of our licence, and the client gives up ownership and freedom. Make WooCommerce easy instead. |
| "The free version is enough." | Great: use it, and leave a review. Pro is for agencies who want white label, advanced bulk edit and branded emails across many sites. |

### Proof to collect during the beta

Because we don't have customer results yet, we don't claim any. During the 2-week beta (and with opt-in usage data), measure:

- Time to set up a variable product, before and after (the plan already logs this).
- Number of admin support tickets per beta store, the month before vs. the beta month.
- Save errors and conflicts, per store and per plugin.
- A short interview per beta store at the end; quotes only with written permission.

Those numbers become the first case studies, the calculator defaults and the landing-page proof.

## Pricing: generous free plugin, Pro priced per site with agency tiers

### Pricing principles

1. **Free must be genuinely good.** WordPress.org reviews and installs are our main acquisition channel; a crippled free plugin gets bad reviews. (It is also a WordPress.org rule: no locked features or licence checks in the free plugin.)
2. **Charge for agency value, not for basic ease.** The person who pays is usually the agency, for scale, branding and time saved.
3. **Value metric: number of sites.** Agencies understand it, it grows with their success, and it's how comparable WordPress plugins sell.
4. **Annual licences with renewal.** Funds compatibility work as WooCommerce changes. No lifetime deals at launch, except the capped founding offer below.

### Free vs Pro (proposal)

| Feature | Free | Pro |
|---|---|---|
| Simplified admin menu + full-menu switch | ✓ | ✓ |
| Menu per user role (pin, hide, reorder) | Basic (hide/reorder) | Per role, presets, export/import between sites |
| Variations editor: setup templates, attributes, table, inline edit | ✓ | ✓ |
| Bulk edit: set price, sale price, stock | ✓ | ✓ |
| Advanced bulk edit: % or € adjust, round to ,95, images per group, weight & shipping, scheduled sale prices | – | ✓ |
| Storefront colour & image swatches | ✓ | ✓ + swatch styles, tooltips, "out of stock" display options |
| Product editor and Products list | ✓ | ✓ + saved custom views |
| Admin branding: logo and colours | ✓ | ✓ |
| Branded login page and WooCommerce emails | – | ✓ |
| White label (remove our name, own plugin name in menu) | – | Agency tiers |
| Settings sync across client sites, multisite tools | – | Agency tiers |
| Support | WordPress.org forum | Priority email; agency: priority + onboarding call |

Why this split: everything that fixes the core pain (variations, menu, swatches) stays free and earns reviews. Pro adds what saves time *at scale* (advanced bulk edit) and what agencies sell on to clients (branding, white label, multi-site tools). This refines the build plan's suggestion: basic bulk edit moves to free, because the variations story is weak without it and free users would otherwise hit a wall in the first five minutes.

### Pro plans

| Plan | Sites | Price / year | For |
|---|---|---|---|
| **Store** | 1 | €79 | A single store owner |
| **Studio** | 5 | €169 | Freelancers, small portfolios |
| **Agency** | 25 | €399 | Agencies — includes white label and settings sync |
| **Agency Unlimited** | Unlimited | €799 | Larger agencies, hosting companies by agreement |

Prices excluding VAT; show USD at the same numbers ($79 / $169 / $399 / $799) for the international WordPress.org audience. Renewals at the same price (no big renewal jump: it causes churn and bad reviews). 14-day money-back guarantee, no questions asked.

Why these levels: €79 sits in the usual range for premium WooCommerce extensions, and our value story (thousands of euros a year for agencies) supports it easily. The jump from Studio to Agency is where white label lives, because that is what an agency resells. Anchor the page on Agency: it's the plan we most want sold, so it carries the "Most popular" label.

### Launch and agency programme

- **Founding members:** beta stores and the first 100 agencies get 40% off for as long as they renew. Creates urgency without a lifetime deal.
- **Agency partners:** agencies on Agency or Unlimited can include Pro in their care plans and resell it to clients. Listed in a partner directory on our site once they have 3+ client stores live.
- **Referrals:** 25% of the first-year payment for referred customers (affiliate link via the sales platform).
- **Hosting partners (later):** a bundled offer for WooCommerce-focused hosts, priced per install. Not before v1.2.

### How we sell Pro: Freemius for launch

| Option | Pros | Cons |
|---|---|---|
| **Freemius** (recommended for launch) | Built for WordPress plugins: licensing, automatic updates for Pro, free-to-Pro upgrade flow, opt-in usage analytics in the same SDK, affiliates; acts as merchant of record, so it handles EU VAT and sales tax | Revenue share (around 7% plus payment fees at the time of writing — check current rates); less control over checkout |
| **Lemon Squeezy** | Merchant of record, simple checkout, licence keys | Not WordPress-specific: we'd build the Pro update server and licence checks ourselves |
| **Own WooCommerce store + licence plugin** | Full control, lowest fees, we use our own product | We handle VAT/OSS, invoicing, refunds and the update server ourselves: weeks of work before we've sold anything |

Recommendation: start on Freemius to ship fast and get usage analytics with the required opt-in. Revisit our own store when Pro revenue makes the fee worth a few weeks of work (roughly at €100k/year).

## Next steps

| Step | When |
|---|---|
| Agree positioning statement, values and Free/Pro split | This week |
| Write WordPress.org readme and landing page from the messaging hierarchy | Week 2–3 |
| Build the agency value calculator (inputs from this document) | Week 4 |
| Set up Freemius account, plans and founding offer | Week 5 |
| Pick 3–5 beta stores and agree what we measure | Before week 6 |
| Turn beta measurements into the first two case studies | Weeks 7–8 |
| Launch: WordPress.org listing, Pro site, announcement to agency network | After 1.0 |
