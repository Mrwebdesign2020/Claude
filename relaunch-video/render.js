// Renders index.html frame by frame (30 fps) and pipes PNGs into ffmpeg -> out/relaunch-explainer.mp4
const { chromium } = require('playwright'); const { spawn } = require('child_process');
const FPS = 30, OUT = process.argv[2] || 'out/relaunch-explainer.mp4';
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({ viewport: process.env.SQ ? { width: 1080, height: 1080 } : { width: 1920, height: 1080 } });
  await p.goto('file://' + __dirname + '/index.html' + (process.env.CUT ? '?cut=' + process.env.CUT : '') + (process.env.SQ ? '&format=square' : '')); await p.evaluate(() => window.ready);
  const dur = await p.evaluate(() => window.DURATION); const N = Math.round(dur * FPS);
  const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(FPS), '-i', '-',
    '-c:v', 'libx264', '-preset', 'slow', '-crf', '16', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', OUT], { stdio: ['pipe', 'inherit', 'inherit'] });
  for (let i = 0; i < N; i++) {
    await p.evaluate((t) => window.seek(t), i / FPS);
    const buf = await p.screenshot({ type: 'png' });
    if (!ff.stdin.write(buf)) await new Promise((r) => ff.stdin.once('drain', r));
    if (i % 300 === 0) console.log('frame', i, '/', N);
  }
  ff.stdin.end(); await new Promise((r) => ff.on('close', r)); await b.close(); console.log('done', OUT);
})();
