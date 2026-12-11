# The offer: Client-Proof Agency Kit

**Status: agreed on 11 Dec 2026.** Next: `/founder-cfo` (run with the one-click import assumed built and working).

*Built with the Offers lens (a summary of the framework in Alex Hormozi's* $100M Offers*). Sources: the launch panel (20 buyers), the six-month panel (100 buyers), the competitor reviews, the board's conditions and v2 pricing. No CFO numbers exist yet (`founder/numbers.json` is missing), so every cost below is an estimate. Treat it as a first pass until `/founder-cfo` has run.*

## In one paragraph

The product stays the same: a simpler WooCommerce admin, and it stays free. What changes is the paid offer, which is now sold as a **kit that replaces plugins agencies already pay for and cuts the support calls they absorb in their care plans**. It comes with four promises that cost little to keep: test free on staging, money back in 30 days, a fix within 5 working days or a free month, and a sunset promise. We re-tested on the same 20 buyers from the six-month panel. **Buyers moved from 0 of 20 to 3 of 20.** "I don't need Pro" fell from 11 reasons to 5. The objections left are about trust ("six months is too young") and habit ("my clients know the normal admin"). A better offer can only partly fix those. Time and proof fix the rest.

## 1. The problem list (in the buyer's words)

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

## 2. Solutions, scored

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

## 3. The stack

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

## 4. What the promises cost (estimates, no CFO model yet)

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

## 5. Value equation, before and after

Scores out of 10. Before = the six-month pitch (`pitch-v1.md`). After = this offer (`pitch.md`).

| Element | Before | After | What moved it |
|---|---|---|---|
| Dream outcome | 5 | 7 | The core is now described as an outcome ("clients stop emailing you, under your name") instead of features. Handover mode is the reason. |
| Perceived likelihood | 4 | 6 | Staging use, money-back, the compatibility and sunset promises, and the import. Still capped by "six months old"; the compatibility log is the next lever. |
| Time to result | 5 | 7 | The one-click import and settings sync turn a day per site into minutes. |
| Effort and sacrifice | 4 | 6 | Cancelling old licences turns "extra cost" into "swap". Client retraining is still a sacrifice (habit objection). |

## 6. Re-test: the same 20 buyers, same seed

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

## 7. What to change next

1. **Build the import first and make it boringly reliable.** Every buyer made it the condition.
2. **Add the public compatibility log** to the pitch and the site from the first release.
3. **Add a "familiar mode"** to handover: the client sees standard WooCommerce minus the clutter, so there's no retraining.
4. **Cap the founding 40% at two years.**
5. Run `/founder-cfo` to put real numbers under §4, then `/founder-marketing`.
