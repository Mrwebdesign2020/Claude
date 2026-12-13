# Validation: shipping labels and wishlist (13 December 2026)

Method: map every competitor on wordpress.org, read the competitors' 1–3★
reviews (139 reviews across 10 plugins), read the wishlist plugins' source code,
and check competitors outside wordpress.org with a web search.

## Verdict

| Idea | Pain real? | Gap open? | Verdict |
|---|---|---|---|
| Bulk WooCommerce shipping labels | **Yes, current** (2024–2026) | Partly: open on wordpress.org, filled by SaaS outside it | **Conditional.** Only with a narrow angle |
| Wishlist that doesn't hurt SEO | Yes, but mainly for YITH users | **No.** The #2 plugin already solved it | **Drop** |

---

## 1. Shipping labels

### The pain is confirmed and still current
Official WooCommerce Shipping (70k installs, 2.0★) and Shipping & Tax (500k, 2.1★):
- **No bulk printing.** "If you want to fulfil 50 orders… for each one you have to open the product, press Create Shipping Label, wait…" (March 2025). There's also an open feature request for bulk label printing on woocommerce.com.
- **The 2024 migration broke checkout.** USPS live rates disappeared when the new plugin replaced the old one (December 2024, several reviews).
- **Rates are no longer competitive:** "Pricing for USPS is no longer the best available… Shippo, Pirate Ship are cheaper" (May 2026).
- You can't buy a second label for a return or replacement. Labels can only be paid with the card on the WordPress.com account (no PayPal). There's a hidden Jetpack/WordPress.com dependency, and dashboard notices come back after being dismissed.

### Competitors on wordpress.org are all weak
| Plugin | Installs | Rating | Recent complaints |
|---|---|---|---|
| ShipStation for WooCommerce | 40k | 3.3★ | Sync broke after an update (March 2026); no live rates for years |
| Packlink PRO | 20k | 4.4★ | EU-focused; 1★ reviews about locked accounts and support (December 2026) |
| Sendcloud | 8k | 3.0★ | "V2 is a disaster" (June 2026); uses a deprecated API; quietly creates a Shop Manager user |
| Shippo (third-party) | 3k | 3.8★ | Design flaw with box types; slow support |
| Easyship | 2k | 4.2★ | Live rates failed on Black Friday; overcharging |

### But outside wordpress.org the job is largely done
- **Pirate Ship** (free, cheapest USPS rates) imports WooCommerce orders, buys labels **in batches** of identical packages, and writes tracking back to the order. [Source](https://support.pirateship.com/en/articles/1515789-how-does-the-woocommerce-integration-work), [batches](https://support.pirateship.com/en/articles/1068423-can-i-buy-batches-of-multiple-labels-at-one-time)
- **Packlink PRO** improved bulk label printing in July 2026, and an **EasyPost-based plugin** advertises batch label generation. WebToffee sells bulk printing of shipping labels. [Source](https://goshippo.com/blog/best-shipping-plugins-for-woocommerce-in-2026), [WebToffee](https://www.webtoffee.com/product/woocommerce-shipping-labels-delivery-notes/)
- ShipStation and Veeqo do this as full SaaS platforms.

### What's left
The gap is **not** "bulk labels exist nowhere". It's **bulk labels inside
wp-admin, done well**, for the merchant who doesn't want another SaaS tab:
- Rule-based batches (same box and weight → one click for 50 orders)
- Your own EasyPost or Shippo key (no markup, no Jetpack, no WordPress.com account)
- Re-buy and return labels, and whole-ounce weights
- US first; later a carrier pack for the EU (Sendcloud's users are unhappy)

### Risks
- You can't compete on **price**; users choose on rates, and rates come from the aggregator. Your product is the workflow.
- Money moves through the plugin (label purchases), so support is expensive and the stakes are high (failures at Black Friday).
- Free Pirate Ship sets a high bar for small US merchants.

**Before building:** post the idea in r/woocommerce and WooCommerce Facebook
groups ("would you pay $X/year for bulk labels in wp-admin with your own EasyPost
key?"), and survey the free official plugin's angry reviewers. Go only if users
say outright that they want to stay inside wp-admin.

---

## 2. Wishlist

### The technical differentiator is already taken
Code check of the current versions (only `<a>` links with a real URL can be crawled):

| Plugin | Installs / rating | Add-to-wishlist button | Crawlable? |
|---|---|---|---|
| YITH Wishlist | 400k / 3.9★ | `href="?add_to_wishlist=ID&_wpnonce=…"` + `rel="nofollow"`, and it now sends noindex headers | Yes (partly mitigated) |
| **TI Wishlist** | **100k / 4.7★** | `<a role="button">` **with no href**, works through JS | **No** |
| MoreConvert | 7k / 4.9★ | `href="#"` | No |
| WPC Smart Wishlist | 100k / 4.8★ | `href="?add-to-wishlist=ID"` + nofollow, no nonce | Yes |
| WCBoost | 40k / no ratings | `href` with `add-to-wishlist` + nofollow | Yes |

The #2 plugin (TI, 4.7★ with 506 ratings) already avoids the problem, so "no
bot or SEO damage" is not a unique selling point.

### The competitors' weaknesses are not product gaps
- **TI:** the complaints are about the *company*: double billing, no refunds, unanswered premium support, and a critical CVE (CVE-2025-47577, unauthenticated file upload, CVSS 9.8, fixed in 2.10.0). [Wordfence](https://www.wordfence.com/threat-intel/vulnerabilities/wordpress-plugins/ti-woocommerce-wishlist/ti-woocommerce-wishlist-292-unauthenticated-arbitrary-file-upload), [Patchstack](https://patchstack.com/articles/unpatched-critical-vulnerability-in-ti-woocommerce-wishlist-plugin/?web_view=true)
- **WPC:** only 3 low-star reviews, all about looks ("ugly button, no icon on the thumbnail").
- Free, well-rated options exist, so there is little room to charge.

**Verdict: drop it.** At most it's a content angle ("is your wishlist hurting SEO?").

---

## What this says about the method

- Review mining finds **real pain** reliably, but validation must also check
  **competitors outside wordpress.org** (SaaS) and the **source code**. Both
  changed the conclusion here.
- Add to `CRITERIA.md` step 5: "Search for a SaaS that solves it via the WooCommerce
  REST API" and "Check whether the top-rated alternative already fixes the complaint."
