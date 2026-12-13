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
- **Resolved since:**
  - **Fluent Forms:** installed. The waitlist form is form 3 ("Launch waitlist"). Its fields: email (required), name (optional), plan, and a consent box that links to the privacy page. Its ID is stored in the `simplified_admin_waitlist_form` option.
  - **Fonts:** installed. Inter (400, 500, 600, 400 italic) and IBM Plex Mono (400, 500) are in the Font Library, and `theme.json` points at their files in `/wp-content/uploads/fonts/`. The browser check shows both fonts loading.
  - **Pattern files:** new pattern files in `patterns/` don't load in the draft, so the dynamic parts are server blocks registered in `functions.php`.

### Step 3: Pricing and Features (done, draft only)
- **Pricing (page 57, slug `pricing`, private):**
  - hero
  - the Free row and the 4 plan cards (a slider on phones) and the assurance line
  - "Compare every feature", closed by default: a table with a "Choose" link per plan
  - 6 billing questions
  - the two-path CTA cards
- **Features (page 58, slug `features`, private):**
  - hero
  - 4 feature rows (Simple view, Variations, Views per role, White label), with the Figma panels as pictures (media IDs 53–56). On phones the rows become slider cards with the picture first.
  - the dark "What it never changes" band (a slider on phones)
  - "Free to start, Pro when you grow" with a Free card and a Pro card
- **Templates:** WordPress checks a page's `template` against the live theme (Ipsum), so a draft-only custom template can't be assigned yet. Slug templates (`page-pricing.html`, `page-features.html`) are used instead. They need no setting and keep working after launch.
- **Draft-only preview of private pages:** a `pre_get_posts` rule lets the preview link show the private pages. It only runs while the active stylesheet ends in `-wpvibe-draft`, so it switches itself off once the theme is published.
- **Waitlist:** every "Get it free", "Choose …" and "Choose →" link opens the popup with that plan preselected. Checked with the compare table's Agency link.
- **Checked** on the preview at 1440 and 390px:
  - both web fonts load
  - sliders and their dots work
  - the compare table opens
  - the popup and the form render
  - every image loads
  - nothing scrolls sideways
  - no script errors
  - headlines sit on two lines or fewer
- **Open:**
  - The "More about …" links point to `/docs/` until the docs pages exist (step 5).
  - The waitlist consent text must be reviewed by a lawyer, together with the privacy policy.
  - The site title is still "My WordPress"; it gets set in step 6.

### Step 4: For agencies, Compatibility and Support (done, draft only)
- **For agencies (page 65, slug `agencies`, private):**
  - hero with "Choose Agency" (opens the popup with Agency preselected) and "Talk to us" (goes to the Support form)
  - the client-admin picture (media 59)
  - the support-tickets problem section (media 60)
  - three setup steps with pictures (media 61–63), a slider on phones
  - white label before and after (media 64)
  - Studio, Agency and Agency Unlimited cards (a slider on phones), with a link to the Store plan
  - the partner program card with a "Notify me" form (Fluent Forms form 4)
  - 6 questions and the two-path CTA
- **Compatibility (page 66, slug `compatibility`, private):**
  - hero with plugin search and category filters. Both work without a reload; when nothing matches, a note points to the report form.
  - the results list by category. On phones each row becomes a small card.
  - the "Using a plugin that isn't listed?" form (form 5) and "How we test"
  - the two-path CTA
- **Support (page 67, slug `support`, private):**
  - hero with a docs search (it uses the normal WordPress search) and popular topics
  - three ways to get help (docs, forum, email), a slider on phones
  - 4 quick answers
  - the "Write to us" form (form 6), next to "What to include" and the response times
- **Forms:**
  - 4 Partner program: email and consent
  - 5 Plugin conflict report: plugin, what happened, email
  - 6 Support contact: name, email, optional license key, topic, message
  - Entries are only stored in Fluent Forms. No email notification is sent yet; that is set up in step 6.
- **Templates:** `page-agencies.html`, `page-compatibility.html` and `page-support.html`, like step 3.
- **Checked** on the preview at 1440 and 390px:
  - the search and filters work, including the "no match" note
  - the popup opens with the right plan
  - all three forms render
  - sliders and dots work
  - every image loads
  - nothing scrolls sideways
  - no script errors
  - headlines sit on two lines or fewer
- **Open, before launch:**
  - **The compatibility results are samples.** The page says so in red. Replace them with real test results; none may be invented.
  - **Response times are placeholders**, labelled on the page. Confirm them.
  - "Go to the forum" opens the waitlist until the plugin is approved on WordPress.org. Then it points to the plugin's support forum.
  - Docs links (popular topics, guides, "Read the guide") point to `/docs/` until step 5.
  - The consent text on the partner form needs the same legal review as the waitlist.

### Step 5: Docs, Changelog and legal pages (done, draft only)

- **The Read template.** It has three columns: the side menu, the article, and an "On this page" list.
  - **Side menu:** a `<details>` element. On phones it folds into a dropdown, and it marks the current page.
  - **"On this page":** built from the article's h2 headings. It highlights the section you are reading and only shows when there are two or more headings.
  - **Tablets:** the "On this page" list is hidden.
  - **Phones:** one column, with the side menu as a dropdown above the article.
  - **Templates:** `page-switch-back.html`, `page-privacy.html`, `page-terms.html`, `page-refunds.html`, with `parts/sidebar-docs.html` and `parts/sidebar-legal.html`.
  - **After launch:** turn it into an assignable custom template once the theme is live. REST only accepts templates of the live theme, so for now these are slug templates.
- **Docs (page 70, `/docs/`, private):**
  - a hero with a docs search (press "/" to focus it)
  - "New here? Start with these three", a slider on phones
  - 8 topic lists
  - the "For developers" card with a code sample
  - "Can't find what you need?"
  - Topics without a guide are plain text, and the page says so.
- **Docs article (page 74, `/docs/switch-back/`, child of Docs):** "Switch back to the standard screens", with numbered steps, a screenshot (media 68), a note and a code filter.
  - Only this article is built, because only one is designed. The plan said two.
  - Dropped because nothing exists behind them yet: "Getting started guide", "Developer docs", the previous/next links and "Was this page helpful?".
- **Changelog (page 75, `/changelog/`, private):**
  - filters (All / New / Improved / Fix) that hide the other kinds and any release left empty
  - a versions list
  - release entries with Pro/Agency tags
  - "Get updates" and "Report a problem"
  - Dropped: the RSS feed, the Roadmap link and "Older versions on WordPress.org".
- **Legal:**
  - Legal hub (page 69, `/legal/`) with three link cards.
  - Privacy (71), Terms (72) and Refunds (73) under `/legal/`.
- **Checked** on the preview at 1440 and 390px:
  - headlines sit on two lines or fewer
  - nothing scrolls sideways, no script errors, every image loads
  - "On this page" fills (3, 7, 7 and 5 items) and leaves out the refund page's "The short version" heading
  - the side menu marks the current page and is closed on phones
  - the changelog's Fix filter leaves only the fix entries
  - "/" focuses the docs search
- **Open, before launch:**
  - **The changelog entries are samples,** labelled in red. Replace them with real release notes.
  - **Privacy and Terms are placeholders,** shown in red boxes. A lawyer writes them.
  - **The refund policy is the design's draft wording,** labelled "review with a lawyer". The renewals rule is still to decide.
  - **The docs content comes from the design.** Check it against the real plugin:
    - the `sa_product_fields` and `sa_use_simple_view` hooks
    - the Simplified Admin → Views menu
    - the Simple/Standard switch
  - **Write the missing guides,** then link them from the side menu and topics.
  - "Ask on the forum" opens the waitlist until the WordPress.org forum exists.
  - **WordPress's own "Privacy Policy" draft page still exists.** In step 6, point Settings → Privacy at page 71 and remove the draft.

### Step 6: site-wide setup (done, draft only; GA4 skipped for now)

- **Settings (these apply to the whole site, live one included):**
  - site title "Simplified Admin", tagline "The WooCommerce admin, made simple"
  - timezone Europe/Amsterdam
  - new comments off
  - permalinks were already `/%postname%/`
- **Site icon:** media 76, a 512px full-square version of the app icon from the logo kit. WordPress makes the favicon and the home-screen icon from it. The theme also adds the kit's SVG favicon (`assets/favicon.svg`).
- **Cleanup:**
  - "Sample Page" (2) is in the trash.
  - WordPress's own "Privacy Policy" draft (3) is in the trash.
  - Settings → Privacy now points at the new Privacy page (71).
- **Form emails:** these forms now email the site's admin address, with reply-to set to the person who filled them in:
  - Support contact (6), subject "Support: topic from name"
  - Plugin conflict report (5)
  - Partner program (4)
  - The waitlist (3) only stores entries, so it doesn't send an email per signup.
- **Analytics (GA4) with consent:**
  - The measurement ID goes in the option `simplified_admin_ga4_id`. Without it, nothing is printed.
  - With it, a small banner asks first. Google's script is only added after "Accept", and the choice is kept in the browser.
  - "Cookie settings" in the footer opens the banner again. Declining after accepting stops GA and clears its `_ga` cookies.
  - Tested with a dummy ID and Google's script blocked: no request before Accept, one after, none after Decline.
- **SEO (Rank Math 1.0.284, installed after your OK):**
  - The setup wizard was skipped with Rank Math's own "skip" option. No Rank Math account is connected, and none is needed.
  - Modules on: sitemap, schema, SEO analysis, link counter. Off: Google analytics connection, AI, WooCommerce, instant indexing and the rest.
  - Titles look like "Page – Simplified Admin". Pages get no Article schema; the site is described as a company. Author and date archives are off.
  - Sitemap: pages only. No posts, authors, categories or HTML sitemap.
  - Every page has a meta description from its own copy (`rank_math_description`), and the homepage has a custom title. Checked on the preview: the descriptions print.
  - Private pages show `noindex` until they are published at launch.
  - The sitemap returns 404 while no page is public. Check `/sitemap_index.xml` again after launch, then submit it in Google Search Console.
- **"Get updates" reuses the waitlist (form 3):**
  - The waitlist consent only covered one launch email, so the form now has an optional, unticked box: "Also email me when a new version comes out." Entries show it as "Release updates".
  - The changelog's "Email me about new versions →" opens the same popup with the heading "Get updates by email." and the box highlighted. It is never ticked for the visitor.
  - The popup's main text now ends "One email, no newsletter, unless you also ask for release updates."
  - Email only people who ticked the box. When updates are sent, each email needs an unsubscribe link; Fluent Forms doesn't send newsletters, so that needs a mailing tool later.
- **Fixed:** on phones, the hero on Pricing, the homepage and other pages had no side padding. All pages now have 20px side margins at 390px.
- **Moved to launch (step 8),** because they would change the live site or the cached preview now:
  - Set the Home page (13) as the static front page, and switch `front-page.html` from the slug block to post-content.
  - Turn on Speed Optimizer and set it up, then purge the cache.
- **GA4: skipped for now.** When the measurement ID is ready, set the option `simplified_admin_ga4_id` and the banner and analytics switch on.

### Step 7: checks before going live (done, draft only)

- **How:**
  - A Playwright script opened all 13 pages plus a missing URL at 1440, 768 and 390px (42 page views).
  - It scrolled each page so lazy images load, then measured:
    - sideways scroll, h1 count and headline lines
    - broken images, missing alt text
    - script errors, failed requests
  - **Accessibility:** axe-core ran on each page at 1440 and 390, using the WCAG 2.1 A/AA rules and the best-practice rules.
  - **Keyboard:** it tabbed through 60 stops on each page at 1440 and checked that each one shows a focus indicator.
  - **Links:** every internal link and `#anchor` was opened to confirm it exists.
  - **Speed:** Lighthouse (mobile) on the homepage, Pricing and a docs article.
- **Fixed:**
  - **Keyboard focus** didn't show on Fluent Forms fields and buttons. They now get a teal outline.
  - **Contrast:**
    - The starter-card text on Docs went from 4.0:1 to 5.1:1.
    - The greyed-out menu items went from 2.5:1 to 5.4:1. Menu links are now ink, so unbuilt items still look different.
  - **Links in body text** on the article and legal pages are underlined, so they don't rely on colour alone.
  - **Sliders and code blocks** that scroll sideways can now get keyboard focus (`site.js` adds `tabindex` only while they scroll).
  - **Landmarks:**
    - The Read template's side columns are now `div`s; their menus are already labelled `nav`s.
    - The changelog's side columns got labels.
  - **Pricing:** the plan names were h3 with no h2 above them. They are now h2, with the same look.
  - **Headlines on phones and tablets:**
    - The homepage h1 is 34px, down from 46px.
    - Big section headings are 26px.
    - A heading written as "Line one.<br><span>Line two.</span>" flows as one sentence below 782px, so everything fits on two lines or fewer.
    - The homepage intro sentence is now styled as a statement (`.sa-statement`, up to 34px, 880px wide). At 22 words it runs to 3 lines on desktop.
  - **Footer:** "Agency plans" pointed to a missing anchor and now goes to `/pricing/#plans`.
- **Result after fixes:**
  - 0 issues on all 42 page views: no sideways scroll, broken images, script errors, axe violations or missing focus indicators.
  - Every internal link and anchor resolves.
  - Every "Get it free" / "Choose" button opens the waitlist (on all 14 pages).
- **Lighthouse (mobile, preview, before Speed Optimizer):**

  | Page | Performance | Accessibility | Best practices | SEO | LCP | Page weight |
  | --- | --- | --- | --- | --- | --- | --- |
  | Homepage | 99 | 100 | 100 | 69 | 1.5 s | 632 KiB |
  | Pricing | 100 | 98 | 100 | 66 | 1.5 s | 500 KiB |
  | Docs article | 99 | 100 | 100 | 66 | 1.6 s | 563 KiB |

  - TBT is 0 ms and CLS is 0 on all three.
  - SEO is low only because the pages are still private (`noindex`). Re-run after launch.
- **Not tested:** sending the forms, because that creates entries and emails. After launch, send one test through Support and check that the email arrives.

### Step 8: live (done, 13 December 2026)

The owner chose to publish without a SiteGround backup, because the site had no visitors yet.

- All 13 pages changed from private to published: 13, 57, 58, 65, 66, 67, 69, 70, 71, 72, 73, 74, 75.
- Front page set to a static page: `show_on_front=page`, `page_on_front=13`.
- The draft was published as the theme `simplified-admin` and activated. Ipsum stays installed, so rolling back is `theme activate ipsum` (the pages would need to go back to private too).
- Checked without the preview token:
  - Every page returns 200 and loads the new theme, with no preview banner.
  - Rank Math prints `index, follow` on pages and `noindex` on the 404 page.
  - `/sitemap_index.xml`, `/page-sitemap.xml` and `/robots.txt` return 200.
  - The waitlist dialog opens from "Get it free" on the homepage.
- Speed Optimizer (sg-cachepress) 7.8.6 activated (owner approved) and the cache purged. Pages are served from the SiteGround cache (`x-proxy-cache: HIT`); no JS errors and the waitlist dialog still opens.

Still to do before real launch traffic:

- Replace the placeholder content: changelog and compatibility samples, legal text, support response times.
- Send one test submission per form and check the notification emails arrive.
- Add GA4 by setting the option `simplified_admin_ga4_id`; the consent banner turns on by itself.
- Connect Freemius checkout to the plan buttons.

### Step 9: mobile menu, micro-animations, mobile illustrations (done, live 13 December 2026)

- **Mobile menu** (below 600px): a full-screen sheet built on the core navigation overlay, so the focus trap and Escape key still work.
  - Logo at the top left, round close button, large links with arrows, and the current page in teal (`aria-current` is set by site.js).
  - A full-width "Get it free" link (`.sa-nav-cta`) closes the sheet and opens the waitlist.
  - Small links to Compatibility, Changelog and Support (`.sa-nav-sub`). These extra items are hidden on desktop.
  - The sheet fades in with its items one after another and fades out on close. The menu button is round and sits at the far right.
- **Micro-animations**, all only with `prefers-reduced-motion: no-preference`:
  - site.js tags content blocks `.sa-r`, and they rise in when they scroll into view. The check is vertical only, so slider cards show with their row and hidden tab panels show after a tap. The CSS uses `translate`, so existing transforms keep working.
  - Buttons lift on hover and shrink when pressed; cards lift on hover.
  - The header slims down and gets a soft shadow once the page scrolls.
  - The waitlist backdrop fades in.
- **Sticky header fixed**: the sticky rule now applies to `header.wp-block-template-part`. On `.sa-header` it never stuck, because its parent is exactly as tall as it is.
- **Hero illustrations on phones**: `.sa-stage img` now shows the whole picture instead of a 180% crop.
- Checked 11 pages at 390px and 1440px: no JS errors, no sideways scroll, all animated content ends up visible, the header stays at the top, and the menu and waitlist both work.
- Rollback: `theme restore-backup simplified-admin`.
- Fix (live): on phones the Features slider stacked its cards vertically, because the desktop rule `.sa-features { flex-direction: column }` overrode the slider. Added `.sa-features.sa-slider { flex-direction: row }` in the mobile block. The cards swipe again and the dots follow.
