# Relaunch explainer video (60 s, 1920×1080, 30 fps, no voice)

Coded motion graphics in the site's own brand (Inter, JetBrains Mono, Relaunch colours and logo).

- `index.html`, `video.css`, `video.js`: the animation, one paused GSAP timeline. Open `index.html#play` in a browser to preview it in real time.
- `npm install`, then `node render.js` renders every frame in headless Chromium and encodes `out/relaunch-explainer.mp4` with ffmpeg (about 2 minutes).
- `node sheet.js 4 15 30` saves single frames (seconds) to `out/` for checking.

Scenes: hook 0–7 s · problem 7–13 · logo 13–18 · one plugin, both stores 18–24 · Scan/Map/Rehearse/Sync/Verify 24–44 · signed report 44–51 · pricing 51–56 · CTA 56–60.
