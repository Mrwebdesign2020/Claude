# Board summary: Simplified Admin for WooCommerce

11 Dec 2026 · memos in `board/offers.md`, `board/monopoly.md`, `board/product.md`

## The vote

**3 fund if, 0 pass · average score 4.7 / 10**

| Lens | Score | Vote |
|---|---|---|
| Offers | 5 | Fund if |
| Monopoly | 4 | Fund if |
| Product | 5 | Fund if |

The board agrees the pain is real, the "always a way back" design removes the buyer's biggest fear, and the agency channel is a reachable beachhead. Nobody is willing to fund it as it stands, because nothing has been proven yet. Every number in the value story is still an assumption.

## Risks raised by more than one member (most dangerous first)

1. **WooCommerce builds it into core.** (Monopoly, Product; Offers asks too.) WooCommerce's own block-based product editor could ship a simpler product and variations screen. The free tier's reason to exist would shrink overnight, and Pro would be left in crowded categories (branding, bulk edit).
2. **The value is unproven.** (Offers, Monopoly.) The €11,700/year agency model rests on assumed numbers: 45 minutes of support per store, a 40% reduction. If the beta shows a 15% saving, this is a nicer UI, not a must-have.
3. **One broken save loses trust in public.** (Offers, Product.) The promise is "safe". A batch save that corrupts prices or stock on a client store breaks that promise in WordPress.org reviews, in front of both the agency and its client. Two weeks of beta on 3–5 stores and 15 extensions is thin proof.
4. **The free/Pro line.** (Offers; Monopoly sees the upside.) The free plugin delivers the dream outcome, so Pro risks selling extras. The Monopoly lens sees the agency features (white label, per-role menus, settings sync) as the only real switching cost and therefore the right thing to charge for. Both agree: **the agency tier has to carry the business, not single-store owners.**

## Where the board disagrees

- **Scope: too much or too little?** The Product lens says v1 is already a whole admin platform and should be cut to the variations editor and Products list, plus a minimal menu and the way back. The Offers lens says the opposite problem: without orders, "Shopify-simple" is only half delivered, and perceived value drops. Both are right about different buyers. A store owner judges the whole admin. An agency demo is won on variations.
- **Pricing headroom.** The Offers lens asks whether the 25-site plan could be €799. The Monopoly and Product lenses don't question price; they question whether the value is real at all.

## Conditions checklist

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

## The strongest version the board can see

This is narrower than the pitch, and the board says so plainly. Not "a Shopify-simple admin for everyone who uses WooCommerce", but **the client-proof WooCommerce admin for agencies**. The variations editor is the wedge that wins the demo. The free plugin earns reviews and reach on WordPress.org. Pro is the agency layer: one branded, role-aware admin set up once and synced across every client store, with a handover mode and white label. That layer is what an agency resells in its care plans and won't rip out after training 30 clients on it. Store owners stay welcome, but they are a channel, not the business. It launches only after a beta that proves, with numbers set in advance, that setup is at least twice as fast and support calls drop. It is built to sit on top of WooCommerce's own editor as that matures, not to race it.
