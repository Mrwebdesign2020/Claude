# WordPress plugin gap research: criteria

The goal is to find **niches where people clearly have a problem, are already
installing plugins to solve it, and are unhappy with what exists.** Every
criterion below can be measured from public wordpress.org data.

## Data sources (all public, no login)

| Source | What it gives | Endpoint |
|---|---|---|
| Plugins API: search | Up to 250 plugins per page for a keyword or tag, with installs, star distribution, support stats, last update, "tested up to" | `api.wordpress.org/plugins/info/1.2/?action=query_plugins` |
| Plugins API: detail | The same per plugin, plus description and FAQ | `?action=plugin_information&request[slug]=…` |
| Review listings | 30 reviews per page, **filterable by star rating** (`?filter=1` … `?filter=5`) | `wordpress.org/support/plugin/{slug}/reviews/` |
| Review topic page | Full review text, date, author, and whether the developer replied | `wordpress.org/support/topic/{topic}/` |
| Core version check | Current WordPress version, used to measure neglect | `api.wordpress.org/core/version-check/1.7/` |

The reviews RSS feed only returns the latest 15 reviews and does not page, so
the tool reads the HTML listings instead.

## Step 1: pick the niche (the market filter)

A niche is a search keyword or tag, for example `booking`, `invoice` or
`membership`. Take the top 20 plugins for that keyword and keep the niche only if:

| # | Criterion | Threshold (default) | Why |
|---|---|---|---|
| M1 | **Real demand**: total active installs of the top plugins | ≥ 50,000 | People need this badly enough to install something |
| M2 | **Not owned by one player**: the leader's share of installs | < 80% | Otherwise you are competing with a giant |
| M3 | **Enough review signal**: low-star reviews (1–3★) in the niche | ≥ 20 | Too few reviews means the analysis is guesswork |

## Step 2: score the niche (opportunity score, 0–100)

| Weight | Signal | How it is measured |
|---|---|---|
| 25 | **Demand** | log-scaled total installs (10k → low, 1M+ → full score) |
| 25 | **Dissatisfaction** | install-weighted share of 1–3★ ratings, plus the share of support threads left unresolved |
| 15 | **Neglect** | install-weighted share of plugins not updated in 12+ months or not tested with the latest WP major version |
| 15 | **Weak incumbents** | no plugin with ≥ 4.5★ **and** ≥ 100k installs; average leader rating below 4.3 |
| 20 | **Fixable pain** | share of negative reviews in a theme a new plugin can actually fix (see step 3) |

A score above ~60 is worth a manual look; above ~75 is a strong candidate.

## Step 3: classify the complaints (the gap signal)

Each 1–3★ review is tagged with one or more themes. Fixable themes count
toward the opportunity score; the others are context only.

| Theme | Fixable? | Example phrases | What it suggests |
|---|---|---|---|
| **missing_feature** | yes | "no option to", "can't", "wish it had", "doesn't support" | A feature gap: build the missing piece, or an add-on |
| **paywall / pricing** | yes | "pro version", "upsell", "everything is paid", "subscription" | Room for a fairer or one-time-price alternative |
| **complexity / UX** | yes | "confusing", "too complicated", "hard to set up", "bloated" | A simpler, focused plugin |
| **abandoned / support** | yes | "no reply", "no updates", "abandoned", "dead" | Users will switch to a maintained alternative |
| **performance** | yes | "slow", "heavy", "database", "too many queries" | A lightweight alternative |
| **bugs / compatibility** | partly | "broke my site", "conflict", "error", "after update" | Quality gap; only an opportunity if it is chronic |
| **other** | no | spam, off-topic, account issues | Ignored |

The tool tags themes with keyword rules so it runs free and fast. For the
final read, the collected reviews go to Claude for clustering into concrete
"people want X but get Y" statements (see the test report).

## Step 4: extra gap patterns worth flagging per plugin

- **Orphaned demand**: ≥ 10,000 installs and not updated in 2+ years. The users are there, the maintainer is not.
- **Popular but disliked**: ≥ 50,000 installs and a rating under 4.0★.
- **Feature-request clusters**: the same missing feature named in reviews of 3 or more different plugins. Nobody covers it.
- **Pro-wall anger**: more than 30% of negative reviews mention the paid version.

## Step 5: validate before building (manual)

1. Read the 10 most recent negative reviews of the top 3 plugins yourself.
2. Check the support forums (not only reviews) for the same request.
3. Check whether a newer plugin already fixes it (search for the feature by name).
4. Check that people would pay: do the paid competitors have a Pro version with real sales signals?
5. Look outside wordpress.org: is there a SaaS that already solves it through the WooCommerce REST API (for example Pirate Ship for shipping labels)?
6. Check whether the best-rated alternative already fixes the complaint. Read its code if the complaint is technical.
