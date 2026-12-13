# Broad scan: 40 more niches (13 December 2026)

Run: `--deep 3 --reviews 9`, 1,068 requests, 0 failures.
Raw data: `results/scan-20261213-1721.{json,md}`.
Together with the first 6 niches, 46 niches have now been scanned.

## Niche ranking (all 46)

| # | Niche | Score | | # | Niche | Score |
|---|---|---|---|---|---|---|
| 1 | lms ⚠ | 59.0 | | 24 | search | 39.4 |
| 2 | calendar | 56.1 | | 25 | marketplace | 39.3 |
| 3 | shipping | 56.0 | | 26 | testimonials | 39.2 |
| 4 | product filter | 54.6 | | 27 | table | 39.1 |
| 5 | hotel | 52.2 | | 28 | real estate (gate fail) | 38.8 |
| 6 | wishlist | 48.2 | | 29 | subscription | 38.4 |
| 7 | newsletter | 48.2 | | 30 | quiz | 38.3 |
| 8 | rental ⚠ | 47.0 | | 31 | gallery | 38.1 |
| 9 | booking | 46.7 | | 32 | popup | 37.7 |
| 10 | membership | 46.0 | | 33 | sms | 36.4 |
| 11 | crm | 44.4 | | 34 | classifieds | 36.2 |
| 12 | cookie | 44.2 | | 35 | job board | 35.9 |
| 13 | directory | 43.8 | | 36 | redirect | 35.5 |
| 14 | forum | 43.5 | | 37 | affiliate | 35.0 |
| 15 | multilingual | 43.3 | | 38 | coupon | 34.6 |
| 16 | image optimization | 43.1 | | 39 | chat | 34.6 |
| 17 | survey | 41.0 | | 40 | invoice | 34.0 |
| 18 | accessibility | 41.0 | | 41 | maps | 32.1 |
| 19 | backup | 40.9 | | 42 | helpdesk (gate fail) | 32.1 |
| 20 | two factor | 40.7 | | 43 | donation | 31.5 |
| 21 | faq | 40.4 | | 44 | recipe | 29.5 |
| 22 | podcast | 39.8 | | 45 | restaurant menu (gate fail) | 29.4 |
| 23 | migration | 39.7 | | 46 | auction (gate fail) | 17.7 |

⚠ **Inflated by noise.** "lms" also matched wp-user-avatar (ProfilePress), and
"rental" matched a Japanese hosting auto-login plugin. Without them, LMS is
still in the top 10: its real leaders (Tutor 4.4★, LearnPress 4.3★) are weak.

**No niche scores 60 or more.** Mature WordPress categories all have maintained
leaders, so the neglect signal is 0 almost everywhere. The value is in
**outlier plugins**: lots of installs combined with a poor rating.

## Outlier plugins (≥ 20k installs, poor rating)

| Plugin | Niche | Installs | Rating | 1–3★ share |
|---|---|---|---|---|
| WooCommerce Shipping & Tax (`woocommerce-services`) | shipping | 500,000 | **2.1★** | 75% |
| YITH WooCommerce Wishlist | wishlist | 400,000 | 3.9★ | 30% |
| BackWPup | backup | 400,000 | 4.0★ | 26% (1,323 ratings) |
| ProfilePress (`wp-user-avatar`) | membership | 100,000 | **3.1★** | 47% |
| bbPress | forum | 100,000 | 3.9★ | 30% |
| Crowdsignal (`polldaddy`) | survey | 100,000 | **2.7★** | 67% (34 ratings) |
| Simple 301 Redirects | redirect | 100,000 | 3.9★ | 28% |
| UserWay accessibility widget | accessibility | 80,000 | 4.0★ | 28%, not updated in 12 months |
| YITH Ajax Product Filter | product filter | 70,000 | **3.5★** | 37% |
| WooCommerce Shipping (new) | shipping | 70,000 | **2.0★** | 83% |
| Simple Calendar (`google-calendar-events`) | calendar | 50,000 | 3.8★ | 29% |

## Gap candidates from the reviews (ranked)

### 1. WooCommerce shipping labels without the official plugin's baggage
The official plugins have 570k installs combined and ratings of **2.0–2.1★**. The complaints:
- A hidden Jetpack dependency
- USPS rates no longer competitive
- **Labels must be bought one order at a time**: "if you want to fulfil 50 orders… for each one you have to open the product, press Create Label, wait…"
- Dashboard notices that come back after being dismissed
- Ounces can't be entered as whole numbers

→ A **bulk label-printing** plugin (Shippo, EasyPost or ShipStation API underneath), or a bulk add-on.
*Validate:* existing Shippo, Pirate Ship and ShipStation integrations.

### 2. A wishlist that doesn't wreck SEO and server load
YITH Wishlist has 400k installs. Its `?add_to_wishlist=` URLs are crawlable, so
bots hammer them ("5,194 PHP requests in 24 hours"), thousands of junk URLs get
indexed, and Search Console reports 5xx errors.
→ A wishlist built on REST/JS with no crawlable query URLs and bot protection
built in. It's a sharp, technical differentiator that is easy to explain on a sales page.
*Validate:* do TI Wishlist and WPC Smart Wishlist (both 4.7★+) already avoid this?

### 3. A modern forum plugin
bbPress has 100k installs. Reviews: "looks abandoned", "development stalled a
decade ago", "basic and clunky", "performs poorly on mobile".
→ A modern, mobile-first, block-based forum plugin with a bbPress importer.
*Validate:* wpForo, Asgaros Forum, and BuddyBoss's forum.

### 4. Events and ticketing (confirmed twice)
This signal shows up in both scans:
- **The Events Calendar** (600k installs) after the Liquid Web takeover: "licensing is a mess", price raised from $99, a poor block editor, hardcoded English, heavy on hosting.
- **Events Manager** (first scan): ticket sales go wrong when payments are cancelled.

→ A lightweight, block-native events plugin with reliable ticketing and fair one-time pricing.
*Validate:* the competition is heavy (Modern Events Calendar, EventPrime, Sugar Calendar), so check whether ticketing is the weak spot.

### 5. Accessibility done properly instead of an overlay
UserWay: "As a person with a disability, this plugin makes the website worse.
And it won't stop you from being sued." You must sign up before you can even
try it. It hurts page speed, and its Ctrl+U shortcut clashes with Firefox's view-source.
→ An accessibility **checker and fixer** (contrast, alt text, headings, form
labels), with no front-end overlay. Demand is growing because of the European
Accessibility Act, which has applied since June 2025.

### 6. LMS for people with real academies
Tutor LMS and LearnPress: payments, grading and notifications fail in
production; major updates (Tutor 4.0) auto-install and break sites; strings
are hardcoded in English; support is poor.
→ Hard and crowded (LearnDash, LifterLMS, Sensei); only worth it with a sharp angle.

### 7. Smaller signals
- **Backup:** BackWPup v5 forced a new wizard on 400k users ("you ruined a brilliant plugin"). It's a switching moment, but the backup market is crowded.
- **Newsletter:** MailPoet cut its free subscriber cap from 2,000 to 1,000 and then to 500: "self-hosted software limiting my own list". FluentCRM and the Newsletter plugin already fill some of this.
- **Product filter:** YITH's free version only filters by attributes and can bloat the database to gigabytes, but strong 4.6★ alternatives exist.

## Cross-niche pattern: acquisition fallout

Many of the angriest reviews follow an **acquisition or relicensing**:
- GiveWP and The Events Calendar after Liquid Web/StellarWP: price hikes and broken licences
- WP User Avatar turned into ProfilePress
- MailPoet's subscriber caps
- BackWPup v5

Watching for plugins that were recently acquired or rewritten is a repeatable
way to catch users while they are looking to switch.

## Scanner improvements this run showed

1. Match keywords as whole words, not substrings. That fixes the ProfilePress-under-"lms" noise.
2. Rank individual outlier plugins in the report, not only niches. That's where the signal is.
3. Add an "acquisition / big rewrite" detector: a spike in 1★ reviews after a given date or version.
