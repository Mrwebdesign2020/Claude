# Build plan: simplified-admin.com in WordPress

How the Figma designs become the live site, in what order, and what has to be decided first.

## Where the site stands today

Checked through WPVibe on 13 December 2026.

| Item | State |
| --- | --- |
| WordPress / PHP | 7.2 / 8.4, hosted on SiteGround |
| Active theme | Ipsum (SiteGround's starter theme). Twenty Twenty-Three to Twenty-Five are also installed. |
| Content | "Sample Page" (published) and "Privacy Policy" (draft). Nothing else. |
| Plugins | SG AI Studio, SG Security, SiteGround Wizard, Speed Optimizer (caching), Vibe AI (the WPVibe connector) |

The site is a clean slate, so nothing has to be migrated or kept.

## Approach

**A custom block theme called "Simplified Admin", with no page builder.**

- **Why a block theme:**
  - The Figma color variables, fonts and spacing map one-to-one onto `theme.json`.
  - Pages stay editable in the normal block editor.
  - There's no page-builder code, so pages load fast.
  - Nothing has to be licensed or kept up to date.
- **Why no page builder:** the designs are a small set of repeating sections (hero, tabs, plan cards, FAQ, CTA, sliders). Those become reusable patterns, which is all a builder would add here.
- **Safe workflow:**
  - WPVibe builds the theme as a draft that the public never sees.
  - You review each step through a preview link.
  - Nothing goes live until you say "publish", and only after a SiteGround backup.

### Design tokens in `theme.json`

| Figma variable | Slug | Use |
| --- | --- | --- |
| teal | `teal` | Main brand color, Pro cards |
| tealL | `teal-light` | Light panels |
| ink | `ink` | Text, dark buttons, dark cards |
| paper | `paper` | Page background |
| white | `white` | Cards |
| blush | `blush` | Warm panels |
| berry | `berry` | Accent |
| LIFT (#ECEAE5) | `lift` | FAQ cards, accordion bar |

- **Type:** Inter for text and headings; IBM Plex Mono for labels and code. The Figma type scale (72 down to 17px, and 44 down to 17 on mobile) becomes fluid font sizes, so desktop and mobile come from one setting.
- **Fonts are hosted on our own server, not loaded from Google.**
  - Loading Google Fonts from Google's servers has led to GDPR complaints in the EU.
  - WordPress's built-in Font Library downloads the font files onto the site. You click "Install" once for each font in the Site Editor, and the theme then points at those files.

### How the interactive parts are built

| Design element | How it's built | Script needed |
| --- | --- | --- |
| Compare accordion (Pricing) | The core Details block, which is a real HTML open/close element | None |
| Short FAQ | Details blocks | None |
| Sliders on mobile (feature cards, plan cards, CTA cards) | CSS scroll snap, with the next card peeking in | None (the dots are drawn with CSS) |
| Swipeable tab strips | A horizontally scrolling row | None |
| Feature tabs, plan tabs on mobile, FAQ topics | The WordPress Interactivity API (built into core) | A few lines, nothing loaded from outside |
| Mobile menu | The core Navigation block's mobile overlay | None |

### Pictures

- The product-screen illustrations in Figma are made of real layers. They get exported as SVG, which stays sharp and small, and uploaded to the Media Library.
- No stock photos and no made-up screenshots.
- Once the plugin is finished, real admin screenshots can replace the illustrations.

## Theme structure

- **Templates:**
  - `front-page`: the homepage
  - `page`: a marketing page
  - `page-read`: the shared "Read" template for docs, changelog and legal, with a sidebar
  - `404`
  - `index`
- **Parts:**
  - `header`: logo, the 4 links and the "Get it free" button, with the mobile menu
  - `footer`: the 4 columns from the sitemap
  - `sidebar-docs` and `sidebar-legal`
- **Patterns,** each matching a Figma section:
  - hero
  - feature tabs
  - feature cards slider
  - pricing (Free row plus 4 plans)
  - compare accordion
  - short FAQ
  - two-path CTA
  - "What it never changes"
  - Free or Pro
  - compatibility list
  - support options
  - docs topic cards

## Pages to build (phase 1)

| Page | URL | Template | Main action |
| --- | --- | --- | --- |
| Home | `/` | front-page | Get it free / See Pro plans |
| Features | `/features` | page | Get it free |
| For agencies | `/agencies` | page | Choose Agency |
| Pricing | `/pricing` | page | Choose a plan |
| Compatibility | `/compatibility` | page | Get it free |
| Support | `/support` | page | Read the docs / contact |
| Docs home | `/docs` | page-read | Read the docs |
| Docs: Getting started, Licenses and billing | `/docs/...` | page-read | Read the docs |
| Changelog | `/changelog` | page-read | Get updates |
| Privacy, Terms, Refunds | `/legal/...` | page-read | (none) |

- **Docs:** for phase 1, I recommend child pages under `/docs`, because that's simple and needs no extra plugin. If the docs grow past about 30 articles, they can move to a dedicated docs plugin without changing the URLs.
- **Changelog:** for phase 1, one page with one block per release. From phase 2, a "Release" post type, so each release gets its own URL and RSS feed.
- **Not published until the content is real:**
  - the "Sample entries" in the changelog
  - the placeholder proof sections (already removed from the trimmed pages)
  - the legal text that a lawyer must write
- **Legal pages:** they get the structure from Figma, with clear notices where the lawyer's text goes. No legal wording is invented.

## Order of work

Every step ends with a preview link for you to check. I don't move on until you've looked.

1. **Foundation.**
   - Create the draft theme "Simplified Admin".
   - Add `theme.json` (colors, type, spacing, widths), the header, footer and an empty homepage.
   - You install Inter and IBM Plex Mono through the Font Library.
2. **Homepage.** Build every section of the trimmed Homepage v4 as a pattern, on desktop and mobile.
3. **Pricing and Features.** Reuse the homepage patterns; add the compare accordion and the feature slider.
4. **For agencies, Compatibility, Support.**
5. **Read template.** Build Docs home, the two docs articles, Changelog and the three legal pages.
6. **Site-wide setup.**
   - Settings:
     - permalinks (`/%postname%/`)
     - homepage set as the front page
     - the menus
     - favicon and logo, from the Figma logo kit
     - the 404 page
     - removing "Sample Page"
   - Speed Optimizer settings, then a cache purge.
7. **Checks before going live.**
   - Every page at 390, 768 and 1440px.
   - Keyboard focus and contrast.
   - Every link and button goes somewhere real.
   - Page speed.
8. **Go live.**
   - A SiteGround backup (Site Tools → Backups).
   - You say "publish".
   - The theme goes live.
   - SiteGround Wizard is deactivated.
   - Ipsum stays installed as a fallback for a few weeks.

## Decisions

Decided on 13 December 2026:

| # | Topic | Decision | Notes |
| --- | --- | --- | --- |
| 1 | Checkout | Freemius | Not set up yet. Until it is, every "Choose plan" button opens the waitlist popup. |
| 2 | WordPress.org listing | Waiting for approval | Until it is approved, every "Get it free" button opens the waitlist popup. |
| 3 | Forms | Fluent Forms | The waitlist, contact and conflict-report forms. Install waiting for approval. |
| 4 | Newsletter for "Get updates" | Open | Can reuse the Fluent Forms waitlist list at first. |
| 5 | SEO | Rank Math | Installed in step 6. |
| 6 | Analytics | GA4 | GA4 sets cookies, so EU visitors need a consent banner (Consent Mode v2) before it loads. Set up in step 6. |
| 7 | Docs | On the main site | Uses the Read template in step 5. |

## What I can and can't do through WPVibe

- **Can:**
  - write all theme files
  - create pages, menus and settings
  - upload pictures from a URL
  - install plugins (each one after your OK)
  - purge the cache
- **Can't:**
  - upload font files directly. The Font Library click covers this.
  - take the SiteGround backup. You do this in Site Tools; it takes one click.
- **Your call:** publishing the theme, installing plugins, and deleting anything.

## Progress

### Step 1: foundation (done, draft only)
- The draft theme "Simplified Admin" (`simplified-admin-wpvibe-draft`) is a block theme. The live site still runs Ipsum.
- `theme.json`:
  - the brand palette (9 colors)
  - Inter and IBM Plex Mono
  - a fluid type scale from 12 to 72px
  - spacing from 4 to 96px
  - content width 720px and wide width 1376px
  - pill buttons with a white "outline" style
  - the Details block styled as the FAQ and accordion card
- **Header part:**
  - the logo (from `logo/kit/masters`, in `assets/logo.svg`)
  - the 4 nav links and Get it free
  - it stays at the top while scrolling
  - on mobile it becomes a menu button
- **Footer part:**
  - the logo, the line about the plugin, and Get it free
  - the Product, For agencies, Help and Legal columns
  - the trademark line
- **Templates:**
  - `front-page`: hero only for now
  - `page`
  - `404`
  - `index`
- "Get it free" points to `/pricing/#free` until the WordPress.org URL exists (decision 2).
- Checked at 1440 and 390px with a headless browser. The hero headline sits on two lines on desktop.
- **Still to do for step 1:** install Inter (400, 500, 600) and IBM Plex Mono (400, 500) through the Font Library. The theme then points at those files in `/wp-content/uploads/fonts/`.

### Step 2: homepage (done, draft only)
- **Content:** the Home page (ID 13, slug `home`) holds every section of the trimmed Homepage v4 as normal blocks, so it can be edited in the block editor:
  - the hero, with the product screen picture
  - the 3 feature tabs: Simple view, Variations and White label
  - pricing: the Free row and the 4 plan cards, with the guarantee line and a link to the compare table
  - the FAQ (4 questions)
  - the two-path "Get started" cards
- **Draft-only setup:** the page stays private for now. `front-page` prints it through a small server block (`simplified-admin/page-content`), so the preview link shows it. At launch the page is published, set as the front page, and the template switches to Post Content.
- **Pictures:** exported from Figma at 2x and uploaded to the media library (IDs 9–12), with alt text.
- **Interaction:** `assets/js/site.js`, plain JavaScript, no library.
  - The tabs have proper roles and arrow-key support.
  - On phones the plan cards and the CTA cards become swipeable sliders, with dots.
  - The waitlist popup is a native `<dialog>`. Every link to `#waitlist` opens it, and the plan the visitor clicked is preselected in the form.
- **Waitlist popup:** a server block (`simplified-admin/waitlist`) in the footer part. It shows the Fluent Forms form whose ID is stored in the `simplified_admin_waitlist_form` option.
- **Checked** on the preview at 1440 and 390px:
  - tabs switch
  - sliders and dots work
  - the popup opens
  - the FAQ opens and closes
  - every image loads
  - nothing scrolls sideways
- **Open:**
  - **Fluent Forms:** waiting for install approval. After that: the waitlist form (email, optional name, plan, consent with a link to the privacy page) and its ID in the option.
  - **Fonts:** neither font is installed yet. The Font Library has no families and there are no font files in the media library. Until they are installed, visitors who don't have Inter on their own computer see the system font.
  - **Pattern files:** new pattern files in `patterns/` did not load in the draft, so the dynamic parts are server blocks registered in `functions.php`.

