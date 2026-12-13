# Relaunch: positioning and pricing, v2 (draft)

13 December 2026. Rewritten to follow the board's verdict (`board.md`). Approved and copied into `relaunch-v1-spec.md` ("Pricing") on branch `claude/great-tesla-9iczxm`, 13 December 2026. **Every price is a hypothesis for the January pilot.**

What changed, in one line: **Relaunch is no longer sold as a migration plugin with credits. It is sold as a verified relaunch: one price per store, with proof nothing was lost, or you don't pay.**

---

## Part 1: Positioning

### The one sentence (no "and")

> **Relaunch moves your client's WooCommerce data into the rebuilt store, with proof that nothing was lost.**

Shorter, for headlines: **"Verified WooCommerce relaunches."**

### The category

| Not this | But this |
|---|---|
| An import/export plugin | A **verified migration** for store relaunches |
| A tool you configure | An outcome you can promise your client |
| Priced per seat, licence or credit | **One price per relaunch**, set by the store |

We don't compete with CSV importers on features or price. We sell the outcome they leave to you: the restructure, the go-live gap and the proof.

### Who it is for

- **Primary:** WooCommerce agencies and freelancers who rebuild a client's store and need to bring over products, customers and orders into a **new data structure**: new fields, rebuilt attributes, new categories.
- **The buyer:** the agency owner or project lead who signs the quote and carries the risk on go-live day.
- **The user:** the developer who runs the migration.
- **Not for (say so on the page):** platform switches from Shopify or Magento (use Cart2Cart or LitExtension); copying a site unchanged (use a cloning tool); stores whose core is subscriptions, bookings or memberships (out of scope in v1, and the scan flags them before you pay).

### The problem, in the agency's words

The review research supports each line:

- "The import ran and created 1,300 blank orders." Failed imports are 33% of bad reviews.
- "Billing data ended up in the wrong fields, and 4,500 accounts had to be reset." Orders, customers and passwords appear in 29%.
- "We spent two days mapping a CSV, then a day checking it by hand." This is the 2–5 day assumption; the pilot will measure it.
- "Orders placed between the export and the domain switch were lost." This is the go-live gap.
- And always: "How do I show the client nothing went missing?"

### The promise

> **Verified, or you don't pay.**
> If the check report doesn't match the old store and we can't fix it with you within 5 working days, that relaunch is free.

This is the board's main condition: it moves the risk from the agency to us. It is affordable because the trial run catches most problems before any money is charged (see the guarantee terms in part 2).

### Four proof points (the page structure)

1. **Map once, into the new structure.** Every old field goes to the right new field: "30x40 cm" split into width and height, "Rood / rood / Red" merged into one value. Rules come first; AI fills gaps on product fields only and never sees customer data.
2. **Rehearse before anything is written.** The full trial run produces a problem report. Nothing is charged until you start the real run.
3. **Go live without a gap.** New orders, customers and stock sync from the old store until the domain switch. The go-live checklist tells you what to do, minute by minute.
4. **Prove it to the client.** Counts and order totals per year, a field-level spot check, every changed URL redirected, no customer emails sent, the old store never touched. You get a **Relaunch Verified report** as a PDF you hand to the client.

### The Relaunch Verified report as the brand and the moat

The board's Monopoly lens asked for one moat; this is the one to start. Over time:

- The report gets a consistent look, a verification ID and a page on our server that confirms it is real ("verify.relaunch…/ID").
- Agencies put "Includes a Relaunch Verified migration report" in their proposals. We give them the sentence and a badge.
- Store owners start asking their agency for it. That is the point where a GPL fork or a WP All Import "relaunch mode" can't follow, because the trust sits in the server-signed report, not in the code.

In 1.0, the first step is a signed PDF with a verification ID. The public verify page and the badge come after the pilot.

### Help the agency sell it

Agencies bill relaunches, so we make Relaunch something they can put on a quote:

- Quote text to copy: "Data migration with verification report (products, customers, orders, redirects): €___."
- The free scan doubles as a **store audit for sales calls**. Run it on a prospect's store before you quote the relaunch.
- Reframe the price: "less than one developer hour per thousand records".

### Messaging hierarchy

| Level | Message |
|---|---|
| Headline | Verified WooCommerce relaunches. |
| Subhead | Move your client's products, customers and orders into the rebuilt store, with proof that nothing was lost. Verified, or you don't pay. |
| For the developer | Map into the new structure, rehearse with nothing written, sync until go-live. |
| For the agency owner | One fixed price per store, known before you quote. A report you hand to your client. |
| Proof (after the pilot) | "[Agency] moved 18,000 orders in [X] hours instead of [Y] days." *Do not publish until measured.* |
| Call to action | Scan a store free: you'll see exactly what's there and what it costs. |

### Words to use and to avoid

- **Use:** relaunch, verified, proof, rebuilt store, go-live, report for your client, one price per store.
- **Avoid:** import, CSV, credits, entities, tiers, unlimited, "AI-powered" in headlines (AI is a helper, not the promise), "migrate any platform".

---

## Part 2: Pricing

### The rule the buyer reads (ten-second test)

> **The free scan tells you the price. One payment per relaunch, everything until go-live included. Verified, or you don't pay.**

### Price per relaunch

| Store size (measured by the free scan) | Price | Example |
|---|---|---|
| **Small:** up to 5,000 records | **€149** | 800 products, 1,500 customers, 2,500 orders |
| **Medium:** up to 50,000 records | **€349** | 2,300 products, 9,000 customers, 18,000 orders |
| **Large:** up to 250,000 records | **€749** | 10,000 products, 60,000 customers, 150,000 orders |
| **Very large:** over 250,000 | **From €1,500**, quoted after the scan | Comes with a call and our help on go-live day |

- **Records** = products, customers and orders. Variations count lightly. The buyer never has to calculate this: the scan shows "This store: Medium, €349". The formula from v1 stays inside the code and goes in the FAQ, not on the pricing page.
- **Free, always:** connect, scan report, mapping, full trial run with problem report. Stores with up to 100 products and no orders migrate free, for small sites and for trying it out.

### What one relaunch includes

Everything until go-live: reruns, undo, mapping changes, sync, final sync, the check report, the Relaunch Verified PDF and redirect exports. **Included for 90 days** from the first real run. Most relaunches slip, and 90 days removes the extension question for nearly all of them. If go-live is later: €49 per extra month. That goes in the FAQ, not the pricing table.

The price is locked when you run the trial run and holds for 30 days, so new orders during the project never push the store into a higher size.

### For agencies doing several relaunches: prepaid balance

No credits, no units. Money in, more money to spend:

| Prepay | You get to spend | Bonus | Valid |
|---|---|---|---|
| €1,500 | €1,800 | +20% | 24 months |
| €4,000 | €5,200 | +30% | 24 months |

The balance works on any relaunch at the normal prices, and any developer on the agency account can use it. It is the same economics as the old credit packs, explained in one line.

### The guarantee, in full ("Verified, or you don't pay")

The relaunch is refunded in full if the final check report shows a mismatch we can't resolve with you within 5 working days. That covers counts or order totals per year that don't match, a changed URL without a redirect, or a field-level spot check that finds data in the wrong field.

Conditions, which are fair and stated up front:
- You ran the trial run and resolved, or knowingly accepted, the problems it reported.
- The data is within scope. The scan lists what's out of scope (subscriptions, bookings, memberships) **before you pay**, and those parts aren't covered.
- The fault isn't caused by changes to the new store outside Relaunch during the migration.

Also: a refund for any relaunch not yet started, within 30 days, no questions asked. Prepaid balance not used within 30 days is refundable.

### Founding agencies (first 25)

- **The first relaunch is free, done together with us.** In return: a case study and hours measured against the last comparable project. This is the January pilot.
- After that, **30% off for 12 months** (Small €104, Medium €244, Large €524), locked in.

### What's gone compared with v1, and why

| v1 | v2 | Board reason |
|---|---|---|
| €79 / €179 / €399 | €149 / €349 / €749 | Too cheap against 2–5 days of work. It looked like a commodity (Offers). |
| Credits (S=1, M=2, L=4), packs of 5/15/40 | Prepaid balance in euros with a bonus | Credits plus a formula failed the ten-second test (Offers, Product). |
| Price formula on screen | Plain size names; formula in the FAQ | Same. |
| 60 days, then 1 credit per 60 days | 90 days included, then €49/month in the FAQ | Fewer decisions at the moment of buying (Product). |
| Credits back if a bug isn't fixed in 5 days | Verified, or you don't pay | The outcome guarantee (Offers). |
| Agency kit add-on with Simplified Admin at launch | **Postponed** (see below) | Focus and split attention (Product, Monopoly). |
| No unlimited plans | Still no unlimited plans | Unchanged. |

**The agency kit** is not on the launch pricing page. Revisit it in March with the pilot data. If the market turns out small (the board's fallback), Relaunch becomes a feature of a Simplified Admin agency plan instead of a separate business. In that case the kit is the main offer, not an add-on.

### The numbers (same assumptions as before)

From `wp-gap-research/pricing/positioning_v2_model.py`, using the same segments and store mix as the earlier model, with 5% of revenue refunded under the guarantee:

| Prices | Per freelancer / small agency / mid agency per year | Paying accounts needed for €60k in year 1 |
|---|---|---|
| v1 (79/179/399) | €180 / €584 / €2,004 | **98** |
| **v2 launch (149/349/749)** | €326 / €1,060 / €3,067 | **58** |
| v2 high test (249/549/1,190) | €529 / €1,425 / €4,676 | **40** |

**How to read this:** the model assumes the same buyers at every price, which won't be true. Fewer agencies will buy at €349 than at €179. The useful number is the last column: **the v2 price needs about 40% fewer paying agencies to reach the same revenue.** That directly answers the board's top shared risk, an unknown and possibly small market. The question for the pilot is whether you lose fewer than 40% of buyers by doubling the price. The value anchor of €1,200–4,000 of agency time suggests you will.

### Price test in the pilot

The board asked for at least one price well above the current tiers. During the pilot:

1. **After each scan, quote a real price** from one of two sets, alternating per agency: launch (€149/€349/€749) or high (€249/€549/€1,190). Record accepted, declined or negotiated.
2. **Ask three questions** after the first migration:
   - "What did you bill the client for data migration on this relaunch?"
   - "How many hours did this take compared with your last relaunch?"
   - "At what price would this be too expensive to consider?"
3. **The ten-second test:** show the pricing page to five agency owners for ten seconds, then ask them what a Medium store costs and what's included. Fix whatever they get wrong.

**Decision rule (March):** if more than half accept the high set, launch at the high set. If fewer than a third accept the launch set, check the positioning before you lower the price.

---

## Part 3: What this changes elsewhere

- **The spec** (`relaunch-v1-spec.md`, "Pricing and credits"):
  - Replace credits with euro prices and the prepaid balance; the server ledger keeps the balance in euros.
  - Set the included period to 90 days.
  - Add the guarantee flow: a refund button when the final check report fails, reviewed by support.
  - Add the verification ID to the PDF.
- **Product (from the board's checklist):** a field-level spot check in the check report, and a written go-live runbook. Both are needed before the guarantee can be offered.
- **Rollout stays the same:** no billing in the January pilot; a payment link plus the server ledger in February; Freemius in 1.1. Freemius now handles one-time purchases and prepaid balance only, with no credit products and no subscription.
- **WordPress.org rule to check before launch:** the directory doesn't allow free plugins that lock built-in features behind payment ("trialware"). Ship the paid migration run in a separate premium build delivered through Freemius, and keep scan, mapping, trial run and the free small migration in the wordpress.org plugin. Server-side features (the signed report and verify page, AI mapping) are allowed as a service.
- **Focus rule for January** (a board condition, to be decided by you): one suggestion is that Relaunch pilot work comes first on any day a pilot migration is running, and Simplified Admin gets the rest.

## Still open (the pack answers these next)

- How many agencies do WooCommerce relaunches, and how often? `/founder-competitors`, `/founder-consumer`
- Hours saved per relaunch: the pilot.
- Cost of winning each agency, and whether €349 covers it: `/founder-cfo`
- Willingness to pay at €349 against €549 for a Medium store: the pilot price test above, and `/founder-pricing`
