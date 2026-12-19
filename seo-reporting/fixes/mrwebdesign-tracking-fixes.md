# mrwebdesign.nl: tracking and SEO fixes

Based on GA4 data (property 357445923, last 90 days) and a check of the live homepage on 2026-12-19.

| # | Problem | Fix | Where | Priority |
|---|---|---|---|---|
| 1 | `form_submit` fires (2×) but isn't a key event, so 0 conversions show | Mark `form_submit` as a key event | GA4 Admin | High, 1 min |
| 2 | Clicks on phone and e-mail aren't measured | Add the click-tracking snippet below + mark `contact_click` as a key event | WordPress + GA4 | High |
| 3 | No consent banner or consent mode found in the page source; GA4 loads immediately | Add a consent tool with Google Consent Mode v2 | WordPress | High (privacy/AVG) |
| 4 | Previews and your own visits pollute the data (`wpvibe_preview`, `elementor-preview`, `preview=true`, `nowprocket`) | Don't load GA4 for logged-in users and previews (snippet) + internal traffic filter | WordPress + GA4 | Medium |
| 5 | Old URLs `/?p=1777&lang=en`, `p=1763`, `p=2574` return 404 (posts no longer exist) | 301 redirect `?lang=en` URLs to `/` | WordPress (Redirection) | Low (5 sessions/90 days) |
| 6 | 25 sessions with landing page "(not set)", mostly Google organic on desktop | Usually caused by #3/#4 (sessions without page_view); re-check after the fixes | - | Monitor |

---

## 1. Mark form_submit as a key event (GA4)
GA4 → **Admin → Data display → Events** → find `form_submit` → click the **star** ("Mark as key event").
> This needs Editor rights in GA4. The service account only has Viewer and can't do this.

Note: `form_submit` comes from Enhanced Measurement and fires on *every* form, including a search form. If there's a search form on the site, it's better to fire a dedicated `generate_lead` event on the contact form's thank-you message later.

## 2 + 4. Snippet: contact clicks + no tracking for logged-in users and previews

Add this with the **Code Snippets** plugin (type: PHP, "Run everywhere") or in the child theme's `functions.php`.

```php
<?php
/**
 * Mr. Webdesign: GA4 contact click tracking.
 * Sends `contact_click` with method=phone|email when a tel: or mailto: link is clicked.
 */
add_action( 'wp_footer', function () {
	if ( is_user_logged_in() || is_preview() || isset( $_GET['elementor-preview'] ) || isset( $_GET['wpvibe_preview'] ) ) {
		return;
	}
	?>
	<script>
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[href^="tel:"], a[href^="mailto:"]');
		if (!a || typeof gtag !== 'function') return;
		var isPhone = a.getAttribute('href').indexOf('tel:') === 0;
		gtag('event', 'contact_click', {
			method: isPhone ? 'phone' : 'email',
			link_url: a.getAttribute('href'),
			page_location: window.location.href
		});
	});
	</script>
	<?php
}, 99 );
```

Then, in GA4 → Admin → Events, mark `contact_click` as a key event. It appears in the list after the first click, which can take up to 24 hours.

**Stop loading GA4 for logged-in users and previews (#4):** wherever the `gtag.js` tag (`G-7KGDB39344`) is placed now (theme header, a header/footer plugin or Site Kit), wrap it in the same condition:
`if ( ! is_user_logged_in() && ! is_preview() && ! isset( $_GET['elementor-preview'] ) && ! isset( $_GET['wpvibe_preview'] ) ) { ... }`.
Also in GA4: **Admin → Data streams → web → Configure tag settings → Define internal traffic** (office IP), then **Admin → Data filters** → set "Internal traffic" to *Active*.

## 3. Consent banner + Consent Mode v2
The homepage source has no consent tool and no `gtag('consent', 'default', …)`. Under Dutch rules (Autoriteit Persoonsgegevens), GA4 generally needs prior consent.
Recommendation: **Complianz** or **CookieYes** (both support Google Consent Mode v2), configured so that:
- `analytics_storage` and `ad_storage` default to `denied`, and
- they switch to `granted` after consent.

With Consent Mode, GA4 still sends cookieless pings, so you keep modelled data.

> Check first: if a banner is loaded through a script after the page loads, it may not show in the page source. Look at the site in an incognito window.

## 5. Redirect old `?lang=en` URLs
Redirection plugin → new redirect:
- Source URL: `^/\?(.*&)?lang=en.*$` with **Regex** on and query parameter matching set to *Exact match / Ignore and pass* (depending on the plugin version)
- Target: `/`
- Type: 301

Or just set up the 3 specific URLs one by one: `/?p=1777&lang=en`, `/?p=1763&lang=en`, `/?p=2574&lang=en` → `/`.
