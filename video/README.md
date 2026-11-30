# Mr. Webdesign video templates

Code-generated social videos (1080×1920) in the Mr. Webdesign brand style.
A new video is just a script file; everything else is automatic.

**Template so far:** `website-roast` shows a website on a phone, scrolls to 1–4 mistakes, spotlights each one, then gives a verdict and the gratis-scan CTA.

Example script: [`content/roast-demo.json`](content/roast-demo.json) (a fictional kozijn company, [`demo-site/index.html`](demo-site/index.html)).

## How it works

```
script.json ──► check (validate.mjs)
            ──► screenshot of the site on a phone (Playwright)
            ──► voice-over (Piper, Dutch, runs locally) + word timings (faster-whisper)
            ──► still frames per scene  ◄── check these first
            ──► full render (Remotion)  ──► out/<id>/<id>.mp4 + caption.txt
```

Brand colours, fonts and logo come from [`../brand/`](../brand) and the rules from [`../CLAUDE.md`](../CLAUDE.md).

## Setup (once)

Needs Node 20+, Python 3.10+ and ffmpeg.

```bash
cd video
bash pipeline/setup.sh
```

Playwright needs a Chromium: run `npx playwright install chromium` if you don't have one.
Neue Montreal (the headline font) is not in git because of its licence; put `neuemontreal-regular-webfont.woff2` (ideally a Bold too) in `brand/fonts/`. Without it, headlines fall back to Manrope.

## Making a video

1. **Write the script.** Copy `content/roast-demo.json` to `content/<new-id>.json` and change it. In Claude Code you can say:
   *"Write a website roast script for <url> following CLAUDE.md"*.
2. **Review it.** Ask Claude: *"Let the script-reviewer agent check content/<new-id>.json"*. Fix what it finds.
3. **Check the stills:** `npm run make -- content/<new-id>.json --stills` and look at `out/<new-id>/stills/`.
4. **Render:** `npm run make -- content/<new-id>.json --skip-capture` makes `out/<new-id>/<new-id>.mp4` and `caption.txt`.

Rendering takes about 3 minutes per minute of video (on 4 cores). `--estimate` skips the voice-over for a fast layout check.
`npm run studio` opens the Remotion Studio to scrub through the last-built video.

## Script fields

| Field | What it does |
|---|---|
| `id` | File/folder name, lowercase-with-dashes |
| `voice` | Piper voice: `nl_NL-ronnie-medium` (default), `nl_NL-mls-medium`, `nl_BE-nathalie-medium` |
| `voiceLengthScale` | Speech speed: lower is faster (0.88 ≈ 12% faster) |
| `site.url` | `https://…` or a local file such as `demo-site/index.html` |
| `site.label` | Small pill top-right, e.g. "Kozijnbedrijf · regio Utrecht" |
| `site.blur` | Boxes `{x,y,w,h}` (page CSS px at 390 wide) to blur, e.g. a name or logo |
| `hook` / `verdict` / `cta` `.headline` | Exactly one `*emphasis*` word, shown in lime italic with the squiggle |
| `mistakes[]` | 1–4 items: `title` (≤36 chars), `detail`, `voice`, and either `selector` (CSS selector on the page) or `box` |
| `*.voice` | What the voice-over says in that scene; it also sets the scene length |
| `caption` | The ready-to-post caption, written to `out/<id>/caption.txt` |

To find a `selector`: open the site in Chrome, right-click the problem area, choose Inspect, and use its id or class (e.g. `#header`, `.hero`, `footer`).

**Real businesses:** roast them only with permission, or blur their name and logo and say "anoniem" in the label.
