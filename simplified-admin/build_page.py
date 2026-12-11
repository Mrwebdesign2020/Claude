"""Build brand-positioning-pricing.html from the Markdown source (needs pandoc)."""
import re, subprocess, pathlib
here = pathlib.Path(__file__).parent
md = (here / 'brand-positioning-pricing.md').read_text()
body_md = md[md.index('## Brand story'):]
b = subprocess.run(['pandoc', '-f', 'gfm', '-t', 'html', '--wrap=none'], input=body_md, capture_output=True, text=True, check=True).stdout
b = re.sub(r'<colgroup>.*?</colgroup>', '', b, flags=re.S)
b = b.replace('<table>', '<div class="tw"><table class="stack">').replace('</table>', '</table></div>')
heads = re.findall(r'<h2 id="([^"]+)">', b)
short = ['Brand story', 'Positioning', 'Core values', 'Value selling', 'Pricing', 'Next steps']
nav = ''.join(f'<a href="#{i}">{s}</a>' for i, s in zip(heads, short))
tiers = [('Free', 'any sites', '€0'), ('Store', '1 site', '€59'), ('Studio', '10 sites', '€129'), ('Agency', '40 sites', '€249'), ('Unlimited', 'all sites', '€499')]
tiers_html = ''.join(f'<div{" class=hi" if n == "Agency" else ""}><span>{n} · {s}</span><strong>{p}</strong></div>' for n, s, p in tiers)
CSS = (here / 'page.css').read_text()
html = f'''<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Simplified Admin brand and pricing</title>
<meta name="claude:search" content="A strategy document for a WooCommerce admin plugin: brand story, positioning, core values, value-based selling with ROI examples, and pricing from a free plugin through Store, Studio, Agency and Unlimited plans. Newspaper-style layout on a pale pink ground with teal and claret accents and a bar chart comparing yearly value with plan price. Also called a go-to-market brief or positioning and pricing memo.">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Libre+Franklin:wght@400;600;800&display=swap" rel="stylesheet">
<style>{CSS}</style><script>new MutationObserver(()=>{{for(const c of document.querySelectorAll('.stack td:not([data-l])')){{let i=0,p=c;while(p=p.previousElementSibling)i+=p.colSpan;c.dataset.l=c.closest('table').rows[0].cells[i]?.textContent||''}}}}).observe(document,{{childList:true,subtree:true}})</script></head><body>
<header class="band"><div class="in hero"><div>
<p class="meta">Simplified Admin for WooCommerce · 11 Dec 2026 · draft for discussion, companion to the v1 build plan</p>
<h1>Sell the hours and clients it saves, not the screens</h1>
<p class="lede">WooCommerce is powerful enough; it just doesn't feel that way. We give store owners an admin as calm as Shopify's, on a store they still fully own — and we sell it first to the agencies who answer their support calls.</p>
<p><strong>Decisions:</strong></p>
<ol class="dec">
<li>✓ Agreed 11 Dec: the positioning statement and the five core values.</li>
<li>✓ Agreed 11 Dec: offer and pricing v2 — free plugin, a €59 Store step, and paid plans built around the agency layer.</li>
<li>Pick the sales platform: Freemius for launch is the recommendation.</li>
<li>Agree what we measure in the beta, so the value story rests on our own data.</li>
</ol></div>
<div class="fig"><h4>Yearly value vs. plan price, agency with 30 stores</h4><small>Illustrative assumptions from the value model below, to be replaced with beta data</small>
<div class="row"><b>Support hours saved · €8,100</b><div class="bar" style="width:69%">€8,100</div></div>
<div class="row"><b>Client kept from migrating · €2,400</b><div class="bar" style="width:21%"></div></div>
<div class="row"><b>Faster handovers · €1,200</b><div class="bar" style="width:10%"></div></div>
<div class="row"><b>Agency plan, 40 sites · €249</b><div class="bar p" style="width:2.1%"></div></div>
<p style="margin:14px 0 0;font-size:15px">Total ≈ <strong>€11,700</strong> a year: about <strong style="color:var(--cla)">47×</strong> the price.</p>
<div class="tiers">{tiers_html}</div>
<small>Per year, excl. VAT. Every paid plan also as a lifetime licence.</small>
</div></div></header>
<nav class="scroll" aria-label="Sections">{nav}</nav>
<main class="band"><div class="in">{b}</div></main>
<footer class="band"><div class="in">Source: brand-positioning-pricing.md and founder/offer-and-pricing-v2.md in the project repository. All value figures are assumptions until the beta measures them; no customer results are claimed.</div></footer>
</body></html>'''
(here / 'brand-positioning-pricing.html').write_text(html)
print('built', len(html))
