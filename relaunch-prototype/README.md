# Relaunch homepage prototype

A clickable HTML/CSS/JS prototype of the Figma frame **"Relaunch — Homepage (desktop)"** (file *Relaunch – Logo concepts*, node 17:37), built at 1440 px.

Open `index.html` in a browser. There is no build step. Fonts load from Google Fonts (Inter, JetBrains Mono).

## What's interactive

- Sticky nav whose active link follows the scroll; links to pages that don't exist yet show a toast
- Map → Rehearse & sync → Verify play as one pinned scroll sequence: copy hands over with a staggered rise, visuals cross-fade, rows stagger in, a progress rail in the left gutter jumps between steps
- Product stage tabs (Scan / Map / Rehearse / Sync / Verify) and a check log that types itself out
- Live sync feed: a new entry every 5 s, with matching clock and bars in the Go-live card
- Report pages: hover fans them out, click brings the summary page to the front
- Go-live checklist: click the pending DNS step to tick it
- Pricing: record-count slider that highlights the matching tier
- FAQ accordion
- Every "Start a free scan" opens a scan modal with a simulated result

## Not in the Figma design (prototype additions)

- Content for the Scan, Map, Rehearse and Sync stage tabs (only Verify is designed)
- FAQ answers 2–6 (only the first answer is designed)
- The pricing slider and highlighted tier, the scan modal and the toasts

Assets in `assets/` are exported from the Figma file.
