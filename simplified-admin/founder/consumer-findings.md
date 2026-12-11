# Buyer panel findings (quick run, 20 simulated buyers)

11 Dec 2026 · seed 681813 · raw results in `panel/results.md`. Simulated buyers, not customers: good for objections and wording, an upper bound on conversion at best.

**Question tested:** would buyers pay for Pro if they have never heard of BrikPanel or any free "simple WooCommerce admin"? The pitch mentioned no alternatives, and no buyer raised BrikPanel.

**Result: 0 buy · 20 pass.** Every buyer would install the free version first.

## Why they pass

| Reason | Buyers | Gist |
|---|---:|---|
| Trust | 14 | Brand new, no reviews or installs, touches the product and variations editors on client stores; wants 6+ months of track record through WooCommerce updates |
| Need | 4 | The free version already has what saves them time (variations editor, menu, swatches); Pro extras don't justify the price |
| Price | 2 | Yearly renewals; wants a lifetime deal |

Competition was not the reason. Unknown competitors don't help when the first barrier is "new plugin on client stores".

## What would flip a no (most repeated)

1. A track record: about 6 months on WordPress.org, 4.5+ rating, answered support threads, clean updates through WooCommerce releases. (most buyers)
2. Proof from peers: other agencies saying it cut support tickets. (several)
3. Pro replacing a plugin they already pay for (swatches, bulk edit, white label), so the total bill goes down. (4)
4. A lifetime licence. (2, both lifetime-deal hunters)
5. A plan between 5 and 25 sites: freelancers with 6–12 stores were pushed to the €399 plan. (3 priced it this way)

## Price answers, grouped by the plan each buyer priced (per year)

| Plan | Buyers | Median "bargain" | Median "getting expensive" | Median "too expensive" | Our price |
|---|---:|---:|---:|---:|---:|
| 1 site | 3 | €35 | €69 | €99 | €79: just past "expensive" |
| 5 sites | 3 | €89 | €199 | €299 | €169: fits |
| 25 sites | 11 | €149 | €299 | €450 | €399: past "expensive"; founding €239 fits |
| Unlimited | 3 | €299 | €599 | €999 | €799: past "expensive" (thin) |

Groups of 3 are thin. Run `/founder-pricing` for the full price analysis.
