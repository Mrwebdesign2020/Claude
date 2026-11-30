// Turns one script into a finished video.
//
//   npm run make -- content/roast-demo.json            full run
//   npm run make -- content/roast-demo.json --stills   stop after the still frames (check these first!)
//   npm run make -- content/roast-demo.json --estimate no voice-over, estimated timings (fast layout check)
//   npm run make -- content/roast-demo.json --skip-capture  reuse the last screenshot
//
// Steps: check script -> copy brand files -> screenshot site -> voice-over + word timings
//        -> props.json -> still frames -> full render -> caption.txt
// Output: out/<id>/<id>.mp4, out/<id>/stills/*.png, out/<id>/caption.txt

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { capture } from './capture.mjs';
import { validate } from './validate.mjs';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const BRAND = path.resolve(ROOT, '..', 'brand');
const FPS = 30;

const args = process.argv.slice(2);
const scriptPath = args.find((a) => !a.startsWith('--'));
const flag = (f) => args.includes(f);
if (!scriptPath) {
  console.error('Usage: npm run make -- content/<script>.json [--stills] [--estimate] [--skip-capture]');
  process.exit(1);
}

const script = JSON.parse(fs.readFileSync(scriptPath, 'utf8'));
const problems = validate(script);
if (problems.length) {
  console.error('Script has problems:\n- ' + problems.join('\n- '));
  process.exit(1);
}

const id = script.id;
const pubDir = path.join(ROOT, 'public', id);
const outDir = path.join(ROOT, 'out', id);
fs.mkdirSync(pubDir, { recursive: true });
fs.mkdirSync(path.join(outDir, 'stills'), { recursive: true });

const step = (s) => console.log(`\n▸ ${s}`);

// 1. brand files -> public/brand (Remotion can only load files from public/)
step('Copying brand files');
fs.cpSync(path.join(BRAND, 'fonts'), path.join(ROOT, 'public/brand/fonts'), { recursive: true });
fs.cpSync(path.join(BRAND, 'assets'), path.join(ROOT, 'public/brand/assets'), { recursive: true });
if (!fs.existsSync(path.join(BRAND, 'fonts/neuemontreal-regular-webfont.woff2'))) {
  console.log('  Neue Montreal not found in brand/fonts: headlines fall back to Manrope.');
}

// 2. screenshot
if (flag('--skip-capture') && fs.existsSync(path.join(pubDir, 'capture.json'))) {
  step('Reusing existing screenshot');
} else {
  step(`Capturing ${script.site.url}`);
  await capture(script, pubDir, ROOT);
}

// 3. voice-over + timings
step(flag('--estimate') ? 'Estimating timings (no voice-over)' : 'Making voice-over + word timings');
const py = fs.existsSync(path.join(ROOT, '.venv/bin/python')) ? path.join(ROOT, '.venv/bin/python') : 'python3';
execFileSync(py, ['-I', path.join(ROOT, 'pipeline/voice.py'), scriptPath, pubDir, ...(flag('--estimate') ? ['--estimate'] : [])], {
  stdio: 'inherit',
});
if (flag('--estimate')) fs.rmSync(path.join(pubDir, 'voice.wav'), { force: true });

// 4. props for the template
const captureData = JSON.parse(fs.readFileSync(path.join(pubDir, 'capture.json'), 'utf8'));
const timeline = JSON.parse(fs.readFileSync(path.join(pubDir, 'timeline.json'), 'utf8'));
fs.writeFileSync(path.join(pubDir, 'props.json'), JSON.stringify({ script, capture: captureData, timeline }, null, 1));
const inputProps = JSON.stringify({ propsFile: `${id}/props.json` });

// Use the pre-installed browser when there is one (cloud sessions); otherwise Remotion downloads its own.
const browser = ['/opt/pw-browsers/chromium_headless_shell', process.env.REMOTION_BROWSER].find((p) => p && fs.existsSync(p));
const remotion = (cmd, ...rest) =>
  execFileSync('npx', ['remotion', cmd, 'src/index.ts', ...rest, `--props=${inputProps}`, ...(browser ? [`--browser-executable=${browser}`] : [])], {
    cwd: ROOT,
    stdio: 'inherit',
  });

// 5. stills: one frame per scene, 1.6 s after it starts (once the animations have settled)
step('Rendering still frames');
const stills = timeline.segments.map((s) => ({ name: s.id, frame: Math.round((s.start + 1.6) * FPS) }));
for (const s of stills) {
  remotion('still', 'WebsiteRoast', path.join(outDir, 'stills', `${s.name}.png`), `--frame=${s.frame}`, '--log=error');
}
console.log(`  Stills in ${path.relative(process.cwd(), path.join(outDir, 'stills'))}/`);

// 6. caption
fs.writeFileSync(path.join(outDir, 'caption.txt'), script.caption + '\n');

if (flag('--stills')) {
  console.log('\nStopped after stills. Check them, then run again without --stills (add --skip-capture to save time).');
  process.exit(0);
}

// 7. full render
step('Rendering video');
const mp4 = path.join(outDir, `${id}.mp4`);
remotion('render', 'WebsiteRoast', mp4, '--codec=h264', '--crf=18', '--log=error');
console.log(`\n✔ Done: ${path.relative(process.cwd(), mp4)}\n  Caption: ${path.relative(process.cwd(), path.join(outDir, 'caption.txt'))}`);
