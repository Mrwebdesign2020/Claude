# Relaunch website: sitemap

The homepage is designed (Figma, Homepage page). This is the map for everything else. It follows the brand-story rules: no competitor names, no time-saved claims before the pilot, guarantee wording exactly as in the terms.

**Launch** = needed on the day the site goes live (21 pages plus the docs articles). **Later** = after the pilot, mostly for search traffic.

## Main navigation

| Item | Goes to |
|---|---|
| How it works | `/how-it-works` |
| Verified report | `/verified` |
| Pricing | `/pricing` |
| For agencies | `/agencies` (replaces "FAQ"; the FAQ lives on the homepage and on Pricing) |
| Docs | `/docs` |
| Sign in | `app.` login |
| Start a free scan (button) | `/scan` |

## Pages

### Product
| Page | URL | What it does | When |
|---|---|---|---|
| How it works | `/how-it-works` | The five steps on one page (Scan, Map, Rehearse, Sync, Verify), each with an anchor. Feature buttons on the homepage link here. | Launch |
| Verified report | `/verified` | What the report checks, how the signature works, the match and mismatch versions. Sample report PDF to download (`#sample`). | Launch |
| Works with | `/compatibility` | Supported plugins and data (HPOS, ACF, Redirection, Rank Math, WP-CLI), and what is out of scope in v1: platform switches, identical site copies, subscriptions, bookings, memberships. The scan flags these before you pay. | Launch |
| Scan | `/product/scan` | Own page per step, for search. Until then the footer links point to the anchors on How it works. | Later |
| Map | `/product/mapping` | | Later |
| Rehearse & sync | `/product/rehearse-and-sync` | | Later |

### Pricing
| Page | URL | What it does | When |
|---|---|---|---|
| Pricing | `/pricing` | Four tiers (€149 / €349 / €749 / from €1,500), what a record is, free for small stores, the guarantee in short, pricing FAQ. | Launch |
| Guarantee terms | `/guarantee` | "Verified, or you don't pay" in full: refund rules, the 5 working days, the trial-run and scope conditions, the 30-day refund for relaunches not started. | Launch |

### For agencies
| Page | URL | What it does | When |
|---|---|---|---|
| For agencies | `/agencies` | How to put a relaunch on a quote as one fixed line, the report as a deliverable for the client, who does what on go-live night. | Launch |
| Pilot programme | `/pilot` | Sign-up for pilot agencies (the board's condition before launch claims). Remove or archive after the pilot. | Launch |
| Partner programme | `/partners` | Volume pricing or referral terms once they exist. | Later |

### Resources
| Page | URL | What it does | When |
|---|---|---|---|
| Docs | `/docs` | Hub plus articles: Getting started, The scan and the price, Mapping fields, Trial runs and undo, Sync until go-live, Go-live, The check report, WP-CLI reference, Troubleshooting. | Launch |
| Go-live runbook | `/runbook` | The written runbook as a page and a PDF (lead magnet, email optional). | Launch |
| Changelog | `/changelog` | Plugin versions and what changed. | Launch |
| Blog / guides | `/guides` | Search articles: a WooCommerce relaunch checklist, moving to HPOS, keeping SEO through a rebuild. | Later |

### Company and legal
| Page | URL | What it does | When |
|---|---|---|---|
| About | `/about` | The brand story (long version), the agency behind it. | Launch |
| Contact | `/contact` | Form plus "send us the store you are rebuilding". "Talk to us" links here. | Launch |
| Security and data | `/security` | Relaunch handles customer and order data: what is read, where it is processed, how long it is kept, GDPR. | Launch |
| Terms | `/terms` | | Launch |
| Privacy | `/privacy` | | Launch |
| Data processing agreement | `/dpa` | Agencies need this for their clients' data. | Launch |

### Outside the marketing site
| Page | URL | What it does | When |
|---|---|---|---|
| Start a free scan | `/scan` | Account plus plugin download, then the scan. All "Start a free scan" and "Scan for a quote" buttons. | Launch |
| Sign in | `app.…/login` | | Launch |
| Report check | `/r/{report-id}` | Public page where a client enters or opens a report ID and sees that the report is genuine and unchanged. Linked from every report. | Launch |
| Not found | `404` | | Launch |
| Dutch version | `/nl/…` | Only if the first market is Dutch agencies (open question from the board). | Later |

## Where the homepage links go

| Homepage link | Destination |
|---|---|
| Announcement "See a sample" / "See a sample report" | `/verified#sample` |
| How mapping works | `/how-it-works#map` |
| See the go-live flow | `/how-it-works#go-live` |
| Start a free scan / Scan for a quote | `/scan` |
| Talk to us | `/contact` |
| Footer: Scan, Map, Rehearse & sync, Verify | anchors on `/how-it-works` until the Later pages exist |
| Footer: Sample report, Go-live runbook, Docs, Changelog | `/verified#sample`, `/runbook`, `/docs`, `/changelog` |
| Footer: About, Contact, Terms, Privacy | as above; add Security and DPA to the footer |

## Open decisions

- Swap "FAQ" in the nav for "For agencies"? (recommended; the homepage nav still says FAQ)
- Is the runbook behind an email field or open?
- English only at launch, or Dutch too?

## Designed in Figma (13 Dec 2026)

Every Launch page is designed at desktop width (1440) and follows the Nerdstack layout patterns.

| Figma page | Frames |
|---|---|
| Homepage | Homepage |
| How it works | How it works |
| Pages · Product & pricing | Verified report, Works with, Pricing, Guarantee terms |
| Pages · Agencies & resources | For agencies, Pilot programme, Docs, Docs article (Mapping fields), Go-live runbook, Changelog |
| Pages · Company & legal | About, Contact, Security and data, Legal (Terms · Privacy · DPA) |
| Pages · App & utility | Start a free scan (1 Account, 2 Connect), Sign in, Report check, 404 |

### Mobile (390)

Each desktop frame has a mobile frame next to it on its own page. The mobile nav is a shared component (Nav/Mobile) and the mobile type styles are Relaunch/Mobile/*.

| Figma page | Frames |
|---|---|
| Mobile · Homepage & How it works | Homepage, How it works |
| Mobile · Product & pricing | Verified report, Works with, Pricing, Guarantee terms |
| Mobile · Agencies & resources | For agencies, Pilot programme, Docs, Docs article (Mapping fields), Go-live runbook, Changelog |
| Mobile · Company & legal | About, Contact, Security and data, Legal (Terms · Privacy · DPA) |
| Mobile · App & utility | Start a free scan (1 Account, 2 Connect), Sign in, Report check, 404 |

Mobile rules:
- **Card rows and column rows become sliders.** Cards are about 84% of the screen wide, so the next one peeks in, with dots underneath.
- **Tabs, filters, logo rows and doc sections become rows of chips that scroll sideways.**
- **Short items (for example "What moves") become a 2-column grid.**
- **Only text-plus-visual splits, forms, tables and FAQs stack.** The checks table becomes one row per check.

Not designed yet: the Later pages and the Dutch version.
