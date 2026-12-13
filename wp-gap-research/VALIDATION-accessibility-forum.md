# Validation: accessibility checker and modern forum (13 December 2026)

Method: map the competitors on wordpress.org, read their 1–3★ reviews (134
reviews across 11 plugins), and check outside context with a web search (EAA
enforcement, competitor pricing).

## Verdict

| Idea | Pain real? | Gap open? | Verdict |
|---|---|---|---|
| Accessibility checker (not an overlay) | **Yes, and large**: Ally by Elementor, 500k installs, 2.9★ | Partly. A loved checker exists; the gap is the EU/EAA workflow | **Conditional.** Only as an EAA compliance tool for EU agencies |
| Modern forum plugin | Yes, but on a small, shrinking base | No. Modern options exist, and "community" is moving to funded players and SaaS | **Drop** |

---

## 1. Accessibility

### The biggest find: Ally by Elementor is losing its users
`pojo-accessibility`: **500,000 installs, 2.9★, 54% of ratings 1–3★.** The
broad scan missed it: the scanner's topic filter dropped it as off-topic. Since
Elementor took over the former One Click Accessibility plugin, users report
(all of the following come from 2025–2026 reviews):
- An Elementor account is now required; the plugin "installs an Elementor menu by stealth"
- **GDPR problems:** "works only with a CDN and loads Google Analytics hidden in a JS file"
- **Fixes revert:** "after you manually fix the errors, they come back unless you pay for Pro"
- The free plan has 5 URL scans and no AI fixes, according to [Elementor's plans page](https://elementor.com/plans/). A monthly visitor cap is [reported](https://wordpress.org/support/topic/not-free-anymore-youve-reached-your-monthly-visits-limit/)
- Translations are paid: "English speakers use it free, other languages pay"
- Page caching breaks logins; some visitors get redirected to robots.txt
- "Unusable bloatware. **Replaced on every site I manage**."

What these users want back: *"a lightweight set-it-and-forget-it tool"* that
needs no account and sends no data to third parties.

### But the refugees already have good free homes
| Plugin | Type | Installs | Rating | Low-star reviews |
|---|---|---|---|---|
| OneTap | toolbar + statement generator | 60k | 4.9★ | 1 |
| WP Accessibility (Joe Dolson) | fixes | 60k | 4.8★ | 3 (old) |
| Accessibility Widget | toolbar | 30k | 4.8★ | — |
| **Accessibility Checker (Equalize Digital)** | **checker + fixes** | 10k | 4.9★ | 2 |
| UserWay / accessiBe | SaaS overlays | 80k / 10k | 4.0 / 4.1★ | "makes sites worse", "won't stop lawsuits" |

- The overlay criticism is real (disabled users and experts say overlays make sites worse), so another overlay would be the wrong product.
- **A checker already exists and is well liked.** Equalize Digital's free version gives unlimited scans and 10 automated fixes; Pro (reportedly about $99/year) adds full-site scans, an issues list and an ignore log ([pricing](https://equalizedigital.com/accessibility-checker/pricing/), [review](https://www.wpexplorer.com/accessibility-checker-equalize-digital)). Its only complaints: the ignore log resets, and Pro limits.

### What's left: EU/EAA compliance, not "a checker"
- The EAA has applied since June 2025. Enforcement is national and uneven and focuses on remediation over fines; the confirmed fines so far are small. The Czech regulator fined companies €800–€1,000 for having no accessibility statement ([Level Access](https://www.levelaccess.com/blog/eaa-compliance-in-2026-how-enforcement-has-evolved-and-what-to-expect-next/), [Taylor Wessing](https://www.taylorwessing.com/en/insights-and-events/insights/2026/03/the-eaa-takes-shape)). **Micro-enterprises (fewer than 10 staff and €2M or less turnover) are exempt.**
- The standard is EN 301 549: WCAG 2.1 AA, moving to 2.2.
- None of the WordPress tools above are built around that: per-country accessibility statements, EN 301 549 mapping, and a client-ready compliance report for agencies with many client sites.

**Possible product:** "EAA compliance for WordPress agencies"
- Scan with axe-core, run locally, no SaaS, GDPR-safe
- Report on WCAG 2.1 and 2.2 mapped to EN 301 549
- Per-country accessibility statement (e.g. NL/DE/FR) with a feedback mechanism
- A multi-site report for agencies
- No overlay, no account, translations free

### Risks
- Equalize Digital can add EAA features quickly; it is the natural owner of this space.
- The buyers are EU businesses above the micro threshold, which is a narrower group than "every website".
- Low fines so far reduce urgency; awareness of the EAA is the selling point.
- The legal claims in a sales page must be precise. Never promise "compliance".

**Before building:** test demand with 10 Dutch/EU web agencies. Would they pay
€X/year for an EAA report and statement for all their client sites? As a web
agency yourself, you are in that target group, which helps.

---

## 2. Forum

### The pain exists, but on a small, ageing base
bbPress (100k installs, 3.9★): "abandoned", "blank page on Twenty Twenty-Three",
"please support block themes", "development stalled a decade ago", poor on mobile.
**But:** most "abandoned" reviews date from 2023–2024. bbPress is **maintained
again** (2.6.23, December 2026, tested with WordPress 7.1). And bbp-style-pack
(6k installs, 4.9★) already fixes styling for free.

### Modern options already exist, and "community" has gone elsewhere
| Plugin | Installs | Rating | Main complaints |
|---|---|---|---|
| wpForo | 20k | 4.7★ | Spam-bot magnet, expensive yearly add-ons, adds about 1.5 seconds of load time |
| Asgaros Forum | 10k | 4.7★ | Dated UI, absent support, known vulnerability (October 2026) |
| Fluent Community | 8k | 4.8★ | New; early bugs, but backed by the Fluent ecosystem |
| SureDash | 1k | 4.2★ | Over-promised, slow development, but backed by the Sure/Brainstorm Force ecosystem |

- Forum demand on wordpress.org is small: the leading modern plugin has 20k installs.
- The growth market ("Circle/Skool inside WordPress") is now contested by **well-funded ecosystems** (Fluent, SureDash, BuddyBoss) and by SaaS (Circle, Skool, Discord, Discourse).
- The remaining pain points (spam, the price of add-ons, a dated look) are features, not a business.

**Verdict: drop it.** At most it's a small add-on (for example an anti-spam
and registration-moderation layer for wpForo and bbPress), which is not worth a
standalone product.

---

## Scoreboard after four validations

| Idea | Verdict |
|---|---|
| Accessibility (EAA for agencies) | Conditional: **strongest so far** because it fits your agency position |
| Shipping labels (bulk in wp-admin) | Conditional: SaaS competition, money flows through the plugin |
| Wishlist | Drop |
| Forum | Drop |

## Scanner lesson
Ally (500k installs, 2.9★) was dropped by the topic filter (the run log shows
`dropped off-topic/generic: elementor, pojo-accessibility`). The filter is too
strict: also keep plugins whose **tags** include the keyword, and log what was
dropped in the report so outliers like this get a second look.
