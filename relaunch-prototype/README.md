# Relaunch website prototype

A clickable HTML/CSS/JS prototype of every desktop page in the Figma file *Relaunch – Logo concepts* (`mWqWXfxsOhPoPVZPRo3DlM`), built at 1440 px. Start at `index.html`; there is no build step. Fonts load from Google Fonts (Inter, JetBrains Mono).

## Pages

| Page | File | Figma frame |
|---|---|---|
| Homepage | `index.html` | 17:37 |
| How it works | `how-it-works.html` | 25:38 |
| Verified report | `verified.html` | 29:38 |
| Works with | `works-with.html` | 29:952 |
| Pricing | `pricing.html` | 30:216 |
| Guarantee terms | `guarantee.html` | 30:527 |
| For agencies | `agencies.html` | 31:38 |
| Pilot programme | `pilot.html` | 31:268 |
| Docs | `docs.html` | 32:98 |
| Docs article · Mapping fields | `docs-mapping-fields.html` | 32:300 |
| Go-live runbook | `runbook.html` | 33:136 |
| Changelog | `changelog.html` | 33:329 |
| About | `about.html` | 34:38 |
| Contact | `contact.html` | 34:205 |
| Security and data | `security.html` | 35:101 |
| Terms · Privacy · DPA | `legal.html#terms` / `#privacy` / `#dpa` | 35:223 |
| Start a free scan (Account → Connect → Scan) | `scan.html` | 36:38, 36:128 |
| Sign in | `signin.html` | 36:189 |
| Report check | `check.html` | 36:243 |
| 404 | `404.html` | 36:340 |

Navigation and links follow the Figma **Sitemap** page: the main nav is How it works, Verified report, Pricing, For agencies, Docs (For agencies replaces FAQ), and the footer adds Security and DPA. Links to things that have no design (other docs articles, the app itself) show a toast.

## Structure

- `styles.css`: design tokens, type styles, shared components, announcement/nav/CTA/footer, and the homepage sections
- `partials/chrome.html`: the shared announcement, nav, CTA and footer markup every page copies, plus the route table
- `motion.css`, `motion.js`: micro animations on every page (see below)
- `app.js`: shared behaviour (placeholder-link toasts, active nav item, FAQ accordion, `window.RL` helpers); `home.js`: homepage only
- `css/<page>.css`, `js/<page>.js`: per-page styles and interactions; `css/forms.css`, `js/forms.js` and `css/auth.css` are shared by the form and sign-in/scan pages
- `assets/`: SVGs exported from Figma (page-specific ones are prefixed with the page slug)

## Micro animations

Shared by every page through `motion.css` and `motion.js`, and switched off when the visitor's system asks for reduced motion:

- Page fade on load and between pages; hero headline words rise in one after another
- Headings, copy, buttons, cards and grid items fade and rise in as they scroll into view, staggered left to right
- Numbers (prices, counts, report stats) count up when they appear; MATCH status pills pop in; live status dots breathe
- Nav gains a soft shadow once the page scrolls; logo symbol tilts on hover; nav and footer links draw their underline
- Buttons press down on click and their arrow nudges forward on hover; visible focus rings for keyboard users
- FAQ icons turn as answers open and the answer text fades in; form fields shake when they turn invalid
- A thin green reading-progress bar on the long article pages (docs article, guarantee, legal, security, runbook, changelog)

## Not in the Figma design (prototype additions)

- All form validation, sending/success states, the simulated scan, connection and sign-in, copy buttons and toasts
- Filters and search (docs, works with, changelog), the report reader on the Verified page, the runbook checklist, the pricing estimator, sticky step bars and scroll highlighting
- FAQ answers beyond the first on each page, go-live step descriptions 2–5 on How it works, contact topic options 2–5, and all Terms and DPA section headings (placeholders for the lawyer's text). Check these before reusing the copy, especially the VAT answer on Pricing and the Dutch-version answer on Verified.
- Error states use a red (`#b42318`) that isn't in the design tokens
- Desktop only: the mobile frames are not built yet
