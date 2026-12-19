// Relaunch homepage loop: 20 s, seamless (frame at 20 s == frame at 0 s).
// Five steps (2.8 s each) then the signed report, then back to the empty step rail.
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const fmt = (n) => Math.round(n).toLocaleString('en-US');
const tl = gsap.timeline({ paused: true, defaults: { ease: 'power3.out' } });
const P = {};
const num = (key, from, to, at, d, ease = 'power2.out') => { P[key] = from; tl.to(P, { [key]: to, duration: d, ease }, at); };
const rise = (sel, at, d = 0.7, y = 40) => tl.fromTo(sel, { y, opacity: 0 }, { y: 0, opacity: 1, duration: d }, at);

const DUR = 20, L = 2.8, S = 0.2;
const railItems = $$('.rail__item');

// Start state: step rail visible and empty, glow on.
tl.set('#s5', { opacity: 1 }, 0);
tl.set('#s5rail', { opacity: 1, y: 0 }, 0);
tl.set('#s5fill', { width: '0%' }, 0);
railItems.forEach((r) => tl.set(r, { className: 'rail__item' }, 0));

for (let i = 0; i < 5; i++) {
  const at = S + i * L, el = `#st${i}`;
  tl.set(el, { opacity: 1 }, at);
  tl.to('#s5fill', { width: `${(i + 1) * 20}%`, duration: 0.7, ease: 'power2.inOut' }, at);
  tl.set(railItems[i], { className: 'rail__item on' }, at);
  tl.fromTo(`${el} .step__copy`, { x: -50, opacity: 0 }, { x: 0, opacity: 1, duration: 0.6 }, at + 0.05);
  tl.fromTo(`${el} .panel`, { x: 70, opacity: 0 }, { x: 0, opacity: 1, duration: 0.7 }, at + 0.12);
  tl.to(`${el} .step__copy, ${el} .panel`, { opacity: 0, x: -36, duration: 0.35, ease: 'power2.in' }, at + L - 0.38);
  tl.set(el, { opacity: 0 }, at + L);
}
// Scan
$$('#st0 .row b').forEach((b, k) => {
  num('scan' + k, 0, +b.dataset.n, S + 0.4 + k * 0.15, 1.2);
  tl.fromTo($$('#st0 .tag')[k], { opacity: 0, x: 10 }, { opacity: 1, x: 0, duration: 0.25 }, S + 1.5 + k * 0.1);
});
tl.set('#scanStatus', { textContent: 'scanning…' }, 0);
tl.set('#scanStatus', { textContent: 'done · 19,074 records' }, S + 1.8);
// Map
$$('#st1 .maplines path').forEach((p, k) => {
  tl.fromTo(p, { strokeDasharray: 340, strokeDashoffset: 340 }, { strokeDashoffset: 0, duration: 0.45, ease: 'power2.inOut' }, S + L + 0.6 + k * 0.25);
});
tl.fromTo('#st1 .field--new', { opacity: 0.25 }, { opacity: 1, duration: 0.25, stagger: 0.25 }, S + L + 0.9);
// Rehearse
const R = S + 2 * L;
num('trial', 0, 100, R + 0.35, 1.3, 'power1.inOut');
num('trialRec', 0, 21370, R + 0.35, 1.3, 'power1.inOut');
num('trialProb', 0, 1, R + 1.1, 0.01, 'none');
tl.fromTo('#trialProblem', { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.3 }, R + 1.15);
tl.to('#trialUndo', { scale: 0.92, duration: 0.1, yoyo: true, repeat: 1, ease: 'power1.inOut' }, R + 1.8);
tl.to('#trialProblem', { opacity: 0.35, duration: 0.25 }, R + 2.0);
tl.fromTo('#trialUndone', { opacity: 0 }, { opacity: 1, duration: 0.25 }, R + 2.0);
// Sync
const SY = S + 3 * L, H = [40, 64, 52, 90, 70, 110, 84, 126, 98, 140, 118, 150];
const bars = $('#syncBars');
H.forEach((h, k) => {
  const s = document.createElement('span'); bars.appendChild(s);
  tl.fromTo(s, { height: 8 }, { height: h, duration: 0.4, ease: 'back.out(1.5)' }, SY + 0.4 + k * 0.15);
});
num('syncN', 0, 148, SY + 0.4, 2.0, 'none');
num('syncClock', 0, 12, SY + 0.4, 2.0, 'none');
// Verify
const V = S + 4 * L;
$$('#st4 .check').forEach((c, k) => { tl.set(c, { className: 'check' }, 0); tl.set(c, { className: 'check on' }, V + 0.5 + k * 0.3); });
num('checks', 0, 5, V + 0.5, 1.21, 'none');

// Report 14.2–19.4
const RP = S + 5 * L; // 14.2
tl.to('#s5rail', { opacity: 0, y: -20, duration: 0.35, ease: 'power2.in' }, RP - 0.38);
tl.set('#s5', { opacity: 0 }, RP);
tl.set('#s6', { opacity: 1 }, RP);
tl.fromTo('#s6rep', { y: 100, rotation: -4, opacity: 0 }, { y: 0, rotation: -2, opacity: 1, duration: 0.8 }, RP);
tl.fromTo('#s6seal', { scale: 2.2, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.4, ease: 'back.out(1.4)' }, RP + 0.9);
rise('#s6copy', RP + 0.6, 0.7);
tl.fromTo('#s6url', { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.4 }, RP + 1.8);
tl.fromTo('#s6ok', { opacity: 0, x: -10 }, { opacity: 1, x: 0, duration: 0.35 }, RP + 2.5);
tl.to('#s6', { opacity: 0, duration: 0.45, ease: 'power1.in' }, 18.95);

// Back to the start state by 20 s
tl.set('#s5', { opacity: 1 }, 19.4);
tl.set('#s5fill', { width: '0%' }, 19.4);
railItems.forEach((r) => tl.set(r, { className: 'rail__item' }, 19.4));
tl.fromTo('#s5rail', { opacity: 0, y: -20 }, { opacity: 1, y: 0, duration: 0.55, ease: 'power2.out', immediateRender: false }, 19.45);
tl.to({}, { duration: 0.001 }, DUR - 0.001);

function render() {
  $$('#st0 .row b').forEach((b, k) => (b.textContent = fmt(P['scan' + k])));
  $('#trialPct').textContent = Math.round(P.trial) + '%';
  $('#trialFill').style.width = P.trial + '%';
  $('#trialRec').textContent = fmt(P.trialRec);
  $('#trialProb').textContent = Math.round(P.trialProb);
  $('#syncN').textContent = fmt(P.syncN);
  const m = Math.floor(P.syncClock) * 15;
  $('#syncLast').textContent = `${14 + Math.floor(m / 60)}:${String(m % 60).padStart(2, '0')}`;
  $('#checkCount').textContent = `${Math.min(5, Math.floor(P.checks))} of 5`;
}
window.DURATION = DUR;
window.seek = (t) => { tl.seek(Math.max(t, 0.0005), false); render(); };
window.ready = document.fonts.ready.then(() => { window.seek(0); return true; });
if (location.hash === '#play') document.fonts.ready.then(() => { tl.eventCallback('onUpdate', render); tl.repeat(-1).play(0); });
