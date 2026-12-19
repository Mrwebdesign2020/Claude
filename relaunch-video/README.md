# Relaunch explainer video (60 s, 1920×1080, 30 fps, no voice)

Coded motion graphics in the site's own brand (Inter, JetBrains Mono, Relaunch colours and logo).

- `index.html`, `video.css`, `video.js`: the animation, one paused GSAP timeline. Open `index.html#play` in a browser to preview it in real time.
- `npm install`, then `node render.js` renders every frame in headless Chromium and encodes `out/relaunch-explainer.mp4` with ffmpeg (about 2 minutes).
- `node sheet.js 4 15 30` saves single frames (seconds) to `out/` for checking.

Scenes: hook 0–7 s · problem 7–13 · logo 13–18 · one plugin, both stores 18–24 · Scan/Map/Rehearse/Sync/Verify 24–44 · signed report 44–51 · pricing 51–56 · CTA 56–60.

## Homepage loop (20 s, seamless)

`loop.js` is a second timeline on the same scenes: Scan → Map → Rehearse → Sync → Verify (2.8 s each), then the signed report, then back to the empty step rail, so frame 20 s equals frame 0. Preview: `index.html?cut=loop#play`. Render: `CUT=loop node render.js out/relaunch-loop-1080p.mp4`.

Web files in `out/`: `relaunch-loop-720p.mp4` (722 KB), `relaunch-loop-720p.webm` (585 KB), `relaunch-loop-poster.jpg`. Embed:

```html
<video autoplay muted loop playsinline preload="metadata" poster="relaunch-loop-poster.jpg" aria-label="Relaunch: scan, map, rehearse, sync, verify, signed report">
  <source src="relaunch-loop-720p.webm" type="video/webm">
  <source src="relaunch-loop-720p.mp4" type="video/mp4">
</video>
```
