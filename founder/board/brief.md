# Board brief: WordPress AI-assistent (werknaam)

## The idea (from founder/idea.md)

- What it is: a SaaS product that lets site owners manage their WordPress site in plain language through an AI assistant. It is built on Anthropic's Claude API with ready-made WordPress "skills" (task workflows), delivered as a plugin with a chat window inside wp-admin, backed by a paid hosted platform.
- Who it is for: (1) small businesses and freelancers with a WordPress site or WooCommerce shop and no web team, who want to change or publish something at least monthly; (2) web agencies who want to offer it white-label to their own clients. Start market: the Netherlands and Belgium (Dutch), English later.
- What it sells, at what price (first proposal, untested): per-site subscription with AI usage credit included.
  - Starter EUR 19/month: 1 site, content, SEO, basic management (EUR 5 AI credit included)
  - Pro EUR 49/month: plus bulk actions, WooCommerce, reports, translations (EUR 15 credit)
  - Agency EUR 199/month: 10 sites, white-label, multi-site dashboard, custom skills (EUR 60 credit)
  - 14-day free trial; extra AI usage sold separately; annual plan = 2 months free.
- Where and how: online. Free plugin in the WordPress.org plugin directory, paid platform behind it. Acquisition via the plugin directory, content marketing, and an agency partner programme. First users are the existing clients of the founder's agency.

## Founder context

- The founder runs a Dutch web agency that builds and maintains WordPress sites. This is a new product line beyond the agency.
- Product would be built largely by "vibe coding" with Claude (AI-assisted development). The founder's own estimate: 150–200 hours for the first public version (vs ~500 hours hand-coded).
- No budget set. Founder's own spreadsheet-level estimate (all assumptions, not validated): average revenue EUR 35 per paying site per month; churn 4%/month; marketing cost ~EUR 100 per new paying site; AI usage + hosting ~30% of revenue; break-even around year 3 at ~2,000 paying sites, needing roughly EUR 100,000 cumulative before that.
- Not yet decided: inside the agency or a separate company; product owner and weekly hours available; brand name; Dutch-only or English from the start.

## Planned features

- Content drafts (blogs, landing pages) in the client's tone of voice; SEO meta fields, finding pages without meta; redirects; image alt texts; menus.
- Later: WooCommerce bulk price/stock/product text edits, WPML translations, monthly reports from Google Analytics and Search Console, recurring tasks.
- Integrations: Yoast, Rank Math, WooCommerce, Elementor, ACF, WPML.
- Safety layer: everything saved as a draft first; client approves before anything goes live; per-action undo; action log; hard usage limits; EU hosting and a data processing agreement.
- Technical basis: WordPress 6.9's Abilities API and the official WordPress MCP adapter.

## Known landscape (named by the founder, not researched in depth)

- 2md AI (by Dutch agency 2manydots): AI marketing assistant with its own WordPress plugin, sold to their own clients, pay-per-use within a budget, EU hosting.
- WPVibe: AI management of WordPress from Claude/ChatGPT, aimed at builders/developers.
- AI features inside single products (Jetpack AI, Elementor AI) and AI plugins such as AI Engine.
- Anyone can already connect Claude to a WordPress site through an MCP connector.
- Founder-identified threat: Automattic (WordPress), large hosts or page builders building the same thing in for free.

## Founder's planned path

1. Validate: landing page + waitlist, 15–20 interviews; target 200 waitlist sign-ups and 5 test agencies.
2. Build MVP (8–10 skills), test on own clients.
3. Closed beta with 50 sites; go/no-go if ≥30% of beta users will pay and AI cost stays under 30% of price.
4. Public launch on WordPress.org, Dutch + English, agency partner programme.
5. Scale: webshop, translations, reports, more languages, other EU markets.
