# Relaunch: the board's verdict

Members: the Offers lens, the Monopoly lens and the Product lens. They apply published frameworks only, and nobody speaks for the authors. Memos: `board/offers.md`, `board/monopoly.md`, `board/product.md`. Brief: `board/brief.md`.

## 1. The vote

**3 fund if, 0 pass · average 5.7/10** (Offers 6, Monopoly 5, Product 6)

Nobody voted FUND outright and nobody voted PASS. All three would fund Relaunch on conditions. The Offers lens says it moves to PASS if the market turns out too small.

## 2. Risks raised by more than one member

| Risk | Raised by | Why it matters |
|---|---|---|
| **The market size and how often migrations happen are unknown** | Offers, Monopoly, Product | Nobody knows how many agencies do WooCommerce relaunches, how often, or how big the stores are. The revenue model (€61.5k–€67.6k in year 1) rests on guessed volumes. Open question for `/founder-competitors`, `/founder-consumer` and `/founder-cfo`. |
| **No proof yet, and one bad migration ends trust** | Offers, Product (Monopoly: the ten-times claim is unproven) | Zero completed pilots. Live orders and customer accounts are the riskiest data an agency touches. Silent mapping errors, such as data landing in the wrong field while the counts still match, are the likeliest failure. A failure told in the same Facebook groups that are meant to sell the product would close the channel. |
| **The price is too complicated** | Offers, Product | Explaining it takes a formula, five tiers, credits, three pack sizes, an agency kit add-on and sync extensions, so nobody can grasp it in ten seconds. Offers adds that it is also too cheap against the value claimed. |
| **Attention is split with Simplified Admin** | Monopoly, Product | Both products launch in the same week, with one founder and no outside money. Relaunch's quality could end up depending on whatever time is left over. |
| **Distribution is unproven** | Monopoly, Offers | The founder's network and community groups can win a few pilots. Nobody has shown a repeatable way to reach 100 paying agencies, or what each one costs to win (`/founder-cfo`). |

Raised by one member only:
- **No moat (Monopoly).** The plugin is GPL. WP All Import could add a "relaunch mode", and LitExtension already has a Woo-to-Woo page.
- **Too many steps (Product).** The seven-step flow needs every step to be excellent.

## 3. Conditions: one checklist

Proof
- [ ] Both pilot relaunches meet the spec's measures: counts and order totals match, 100% of changed URLs redirected, no customer emails sent, no writes to the old store. *(all three)*
- [ ] Add a field-level spot check that catches data in the wrong field even when the totals match. *(Product)*
- [ ] Measure hours saved against the last comparable WP All Import project. Do not assume them. Only a large saving supports the ten-times claim. *(all three)*
- [ ] Write each pilot up as a case study before charging at scale. *(Offers)*
- [ ] Replace "credits back if a bug isn't fixed in 5 days" with an outcome guarantee: "if the check report doesn't match, we fix it with you or you don't pay". *(Offers)*

Market and money
- [ ] Get a sourced estimate of agencies doing WooCommerce relaunches and their yearly volume (`/founder-competitors`, `/founder-consumer`). If it is small, Offers moves to PASS. *(all three)*
- [ ] Rebuild the unit economics on that number, including the cost of winning each agency (`/founder-cfo`). *(Offers, Monopoly)*
- [ ] Show one repeatable channel beyond the founder's network, with a known cost per paying agency. *(Monopoly)*

Offer and price
- [ ] Write a one-sentence pitch with no "and" in it. *(Product, Offers)*
- [ ] Set a price a buyer understands without the formula: one price per migration by store size, plus packs for agencies that repeat. Test it on pilot agencies before Freemius goes in (`/founder-pricing`). *(Offers, Product)*
- [ ] Test at least one price point well above the current tiers during the pilot. *(Offers)*

Product and focus
- [ ] Write a go-live runbook for the handover from sync to the domain switch, and try it end to end in the pilot. *(Product)*
- [ ] Set a written rule for which product comes first in January when Relaunch and Simplified Admin both need the founder. *(Product, Monopoly)*

Durability
- [ ] Name one moat and show its first step in the 1.0 plan. Candidates are a shared mapping-template library, the server-side credit ledger, or a "verified migration" report that agencies and clients come to recognise. *(Monopoly)*

## 4. Where the board disagrees

- **Price direction.** Offers wants the price higher and simpler, priced against the agency's own migration line item, with a guarantee to carry the risk. Product only asks that the price be simple. Monopoly cares less about price than about whether the niche is big enough and can be defended.
- **What to build next.** Monopoly wants a moat started now: templates, data across many stores, a recognised report. Product wants fewer steps and nothing that does not serve "move it and prove nothing was lost". Building a template library during 1.0 runs into Product's call for focus.
- **The worst risk.** Offers ranks a small market first. Monopoly ranks being copied first. Product ranks one bad migration first. The checklist addresses all three, but the order of work depends on which one the founder believes.

## 5. The strongest version the board can see

The board would fund something a little different from the pitch. What it sees is a **"verified relaunch" for WooCommerce agencies**. The product is not a migration plugin with a credit system. It is a promise: the client's store moves into the new build, and the agency receives a report proving nothing was lost, or it doesn't pay. That means one plain price per relaunch by store size (higher than today's tiers, set against the days of developer time it replaces), packs for agencies that repeat, and the free scan as the way in. The check report becomes the brand and the start of a moat: agencies hand it to clients, and clients start asking for it. The seven steps stay, but the work goes into the mapping, the field-level checks and the go-live day, not into billing systems. That version only works if two numbers hold: enough agencies doing enough relaunches each year, and hours saved large enough to show in a case study. The January pilots and `/founder-competitors` / `/founder-consumer` have to answer both before any money goes into Freemius, packs or the agency kit. If the market comes back small, Relaunch is better sold as a feature of the agency kit than as a business on its own.
