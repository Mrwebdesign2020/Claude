# Van Zweden Wonen: redirect plan for go-live

Compared on 2026-12-21:
- **Live:** https://vanzwedenwonen.nl/sitemap_index.xml (Yoast, 9 sub-sitemaps, 505 URLs)
- **Dev:** https://abc17381.sg-host.com/sitemap_index.xml (12 sub-sitemaps, 1,985 URLs)

## Result

| | URLs |
|---|---|
| Live URLs that exist on dev with the same path | **391**, no redirect needed |
| Live URLs missing on dev | **114**, all product pages `/catalogus-product/<slug>/` |
| New on dev only | 1,594 (1,591 products + 3 pages) |

All posts, pages, services, house projects, jobs, inside looks and the writer page keep the same URL.

## The 114 product redirects

Every old product still exists on dev with **the same slug** under the new base:

```
/catalogus-product/<slug>/  ->  /vloeren/pvc/<slug>/
```

**Option A (recommended for go-live):** one regex rule covers all 114 URLs. It's safe because every target exists in the dev sitemap.
- Rank Math / Yoast / Redirection (regex): `^/catalogus-product/(.+)$` -> `/vloeren/pvc/$1` (301). See `rankmath-yoast-regex.txt`
- Or individual rules: `redirection-plugin-import.csv`
- Or server level: `htaccess-redirects.txt`

**Option B (later, SEO clean-up):** the 114 legacy products now sit next to a newly imported version of the same product. Example: `/vloeren/pvc/acorn-50-lvpe-854/` and `/vloeren/pvc/coretec-naturals-2023-acorn-50-lvpe-854/`. That's duplicate content. The column "optie B" in `redirect-plan-volledig.csv` suggests the new product for each legacy item:
- 48 have exactly 1 match (high confidence: COREtec, Belakos and most VTwonen products)
- 49 have several variants (click/dryback, tile size, and so on). Someone needs to pick the right one by hand.
- 17 have no new variant (Floer Petit Beurre / Paris Tan / Toffee, the Floer "steden" range, Essenzo, Robusto natural oak/light grey, Attico 80/82, Palazzo 70/73). Keep the legacy page for these.

If you choose B, redirect the old URL straight to the final product (no chain via the legacy URL) and remove or redirect the legacy duplicate as well.

## Go-live checklist

1. Add the product redirect (option A) **before** switching DNS.
2. `/inspiratie-advies/` already redirects to `/blogs/` on live. Make sure the dev site's redirect list includes it (it's a live-database redirect).
3. Remove or noindex `/catalogus-test-tijdelijk/`. It's in the dev page sitemap.
4. `/catalogus-product/` (archive) still appears in the dev sitemap. Decide whether it stays or redirects to `/vloeren/pvc/`.
5. Run a search-replace from `abc17381.sg-host.com` to `vanzwedenwonen.nl` and resubmit `sitemap_index.xml` in Search Console.
6. Turn off the Password Protected plugin, then re-run this check on the live domain. Every old URL should return 200 or one 301 hop, with no chains.
7. Dev is set to "discourage search engines" (no index). Turn this off under Settings → Reading and in Rank Math after go-live, then check that the live pages are not sending noindex.
8. Deactivate the WPCode snippet "MRW – Uitleg-login (screenshots)" and delete the user `mrw-uitleg`. They were only needed to make the screenshots for the manual.
7. Check the categories: all 114 legacy items are in `/vloeren/pvc/`, including the Floer "eiken" products. Confirm that's correct, because the new import also has `/vloeren/hout/` and `/vloeren/laminaat/`.

## Limits of this check

- Dev is password protected, so I could only compare sitemap URLs. I couldn't open the dev pages themselves.
- Only URLs in the live sitemap are covered. Taxonomy, attachment and parameter URLs that aren't in the sitemap aren't included. For full coverage, also export the top landing pages from Search Console / GA4 (last 12 months) and run them through the same mapping.
