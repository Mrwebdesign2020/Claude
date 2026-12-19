// Relaunch explainer: one paused GSAP timeline (60 s). window.seek(t) renders the frame at t seconds.
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const fmt = (n) => Math.round(n).toLocaleString('en-US');
const tl = gsap.timeline({ paused: true, defaults: { ease: 'power3.out' } });
const P = {}; // proxies for numbers, read in render()

function sceneIn(sel, at, d = 0.6) { tl.fromTo(sel, { opacity: 0 }, { opacity: 1, duration: d, ease: 'power1.out' }, at); }
function sceneOut(sel, at, d = 0.5) { tl.to(sel, { opacity: 0, duration: d, ease: 'power1.in' }, at); }
function words(sel, at, stagger = 0.07) {
  tl.fromTo(`${sel} .w`, { y: 60, opacity: 0 }, { y: 0, opacity: 1, duration: 0.7, stagger }, at);
}
function rise(sel, at, d = 0.8, y = 50) { tl.fromTo(sel, { y, opacity: 0 }, { y: 0, opacity: 1, duration: d }, at); }
function num(key, from, to, at, d, ease = 'power2.out') { P[key] = from; tl.to(P, { [key]: to, duration: d, ease }, at); }

/* ---------- S1 Hook 0–7 ---------- */
sceneIn('#s1', 0, 0.01);
words('#s1a', 0.3);
tl.to('#s1a .w', { y: -50, opacity: 0, duration: 0.45, stagger: 0.03, ease: 'power2.in' }, 2.4);
tl.set('#s1b', { opacity: 1 }, 2.85);
words('#s1b', 2.9, 0.06);
tl.to(['#s1b'], { y: -150, duration: 0.8, ease: 'power3.inOut' }, 4.3);
rise('#s1t', 4.6, 0.7);
num('newOrders', 0, 8907, 4.7, 1.4, 'power2.out');
tl.fromTo('#s1diff', { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5 }, 5.9);
sceneOut('#s1', 6.6, 0.4);

/* ---------- S2 Problem 7–13 ---------- */
sceneIn('#s2', 7.0, 0.5);
rise('#s2old', 7.0, 0.7, 40);
rise('#s2new', 7.15, 0.7, 40);
const flow = $('#s2flow');
const LOST = new Set([5, 11, 17]);
for (let i = 0; i < 22; i++) {
  const d = document.createElement('div');
  d.className = 'dot' + (LOST.has(i) ? ' lost' : '');
  d.style.top = (40 + (i * 53) % 220) + 'px';
  flow.appendChild(d);
  const start = 7.8 + i * 0.17;
  tl.fromTo(d, { x: -30, opacity: 0 }, { opacity: 1, duration: 0.15, ease: 'none' }, start);
  if (LOST.has(i)) {
    tl.to(d, { x: 230, duration: 0.6, ease: 'none' }, start);
    tl.to(d, { y: '+=220', rotation: 70, opacity: 0, duration: 0.7, ease: 'power2.in' }, start + 0.6);
  } else {
    tl.to(d, { x: 520, duration: 1.2, ease: 'none' }, start);
    tl.to(d, { opacity: 0, duration: 0.15, ease: 'none' }, start + 1.05);
  }
}
rise('#s2cap', 9.0, 0.8, 30);
sceneOut('#s2', 12.4, 0.5);

/* ---------- S3 Reveal 13–18 ---------- */
sceneIn('#s3', 12.9, 0.01);
tl.fromTo('#symTop', { x: 14, y: -10, opacity: 0 }, { x: 0, y: 0, opacity: 1, duration: 0.9, ease: 'back.out(1.6)' }, 13.0);
tl.fromTo('#symBot', { x: -14, y: 10, opacity: 0 }, { x: 0, y: 0, opacity: 1, duration: 0.9, ease: 'back.out(1.6)' }, 13.15);
tl.fromTo('#s3wm', { width: 0 }, { width: 408, duration: 0.9, ease: 'power3.inOut' }, 13.9);
tl.fromTo('#s3logo', { xPercent: -50, x: 220 }, { x: 0, duration: 0.9, ease: 'power3.inOut' }, 13.9);
rise('#s3tag', 14.8, 0.8, 30);
tl.to('#glow', { scale: 1.15, opacity: 0.9, duration: 2 }, 13);
sceneOut('#s3', 17.4, 0.5);

/* ---------- S4 Plugin 18–24 ---------- */
sceneIn('#s4', 17.9, 0.01);
rise('#s4h', 18.0, 0.8);
rise('#s4old', 18.4, 0.8, 60);
rise('#s4new', 18.55, 0.8, 60);
tl.fromTo('#s4p1', { scale: 0.85, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.5, ease: 'back.out(2)' }, 19.4);
tl.fromTo('#s4p2', { scale: 0.85, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.5, ease: 'back.out(2)' }, 19.7);
tl.fromTo('#s4link', { opacity: 0 }, { opacity: 1, duration: 0.3 }, 20.4);
tl.fromTo('#s4path', { strokeDashoffset: 400 }, { strokeDashoffset: 0, duration: 1.2, ease: 'power2.inOut' }, 20.4);
tl.fromTo('#s4key', { scale: 0.6, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.5, ease: 'back.out(2)' }, 20.9);
rise('#s4cap', 21.3, 0.7, 30);
sceneOut('#s4', 23.5, 0.5);

/* ---------- S5 Steps 24–44 ---------- */
sceneIn('#s5', 23.9, 0.4);
rise('#s5rail', 23.9, 0.6, -30);
const STEP = 4, S5 = 24;
const railItems = $$('.rail__item');
for (let i = 0; i < 5; i++) {
  const at = S5 + i * STEP, el = `#st${i}`;
  tl.call(() => {}, [], at); // marker
  tl.to('#s5fill', { width: `${(i + 1) * 20}%`, duration: 0.8, ease: 'power2.inOut' }, at);
  tl.set(railItems[i], { className: 'rail__item on' }, at);
  tl.fromTo(`${el} .step__copy`, { x: -60, opacity: 0 }, { x: 0, opacity: 1, duration: 0.7 }, at + 0.1);
  tl.fromTo(`${el} .panel`, { x: 80, opacity: 0 }, { x: 0, opacity: 1, duration: 0.8 }, at + 0.2);
  tl.set(el, { opacity: 1 }, at);
  if (i < 4) {
    tl.to(`${el} .step__copy, ${el} .panel`, { opacity: 0, x: -40, duration: 0.4, ease: 'power2.in' }, at + STEP - 0.45);
    tl.set(el, { opacity: 0 }, at + STEP);
  }
}
// Scan counters
$$('#st0 .row b').forEach((b, k) => {
  num('scan' + k, 0, +b.dataset.n, S5 + 0.6 + k * 0.25, 1.6);
  tl.fromTo($$('#st0 .tag')[k], { opacity: 0, x: 10 }, { opacity: 1, x: 0, duration: 0.3 }, S5 + 2.2 + k * 0.15);
});
tl.set('#scanStatus', { textContent: 'done · 19,074 records' }, S5 + 2.6);
// Map lines draw
$$('#st1 .maplines path').forEach((p, k) => {
  const L = 340;
  tl.fromTo(p, { strokeDasharray: L, strokeDashoffset: L }, { strokeDashoffset: 0, duration: 0.6, ease: 'power2.inOut' }, S5 + STEP + 0.9 + k * 0.35);
});
tl.fromTo('#st1 .field--new', { opacity: 0.25 }, { opacity: 1, duration: 0.3, stagger: 0.35 }, S5 + STEP + 1.3);
// Rehearse
const R = S5 + 2 * STEP;
num('trial', 0, 100, R + 0.5, 1.8, 'power1.inOut');
num('trialRec', 0, 21370, R + 0.5, 1.8, 'power1.inOut');
num('trialProb', 0, 1, R + 1.6, 0.01, 'none');
tl.fromTo('#trialProblem', { opacity: 0, y: 14 }, { opacity: 1, y: 0, duration: 0.4 }, R + 1.7);
tl.to('#trialUndo', { scale: 0.92, duration: 0.12, yoyo: true, repeat: 1, ease: 'power1.inOut' }, R + 2.7);
tl.to('#trialProblem', { opacity: 0.35, duration: 0.3 }, R + 3.0);
tl.fromTo('#trialUndone', { opacity: 0 }, { opacity: 1, duration: 0.3 }, R + 3.0);
// Sync
const SY = S5 + 3 * STEP;
const bars = $('#syncBars');
const H = [40, 64, 52, 90, 70, 110, 84, 126, 98, 140, 118, 150];
H.forEach((h, k) => {
  const s = document.createElement('span'); bars.appendChild(s);
  tl.fromTo(s, { height: 8 }, { height: h, duration: 0.5, ease: 'back.out(1.5)' }, SY + 0.6 + k * 0.22);
});
num('syncN', 0, 148, SY + 0.6, 3.0, 'none');
num('syncClock', 0, 12, SY + 0.6, 3.0, 'none');
// Verify
const V = S5 + 4 * STEP;
$$('#st4 .check').forEach((c, k) => tl.set(c, { className: 'check on' }, V + 0.8 + k * 0.45));
num('checks', 0, 5, V + 0.8, 1.8 + 0.01, 'none');
sceneOut('#s5', 43.5, 0.5);

/* ---------- S6 Report 44–51 ---------- */
sceneIn('#s6', 43.9, 0.01);
tl.fromTo('#s6rep', { y: 120, rotation: -4, opacity: 0 }, { y: 0, rotation: -2, opacity: 1, duration: 1.0 }, 44.0);
tl.fromTo('#s6seal', { scale: 2.2, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.45, ease: 'back.out(1.4)' }, 45.3);
rise('#s6copy', 45.0, 0.8);
tl.fromTo('#s6url', { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5 }, 47.0);
tl.fromTo('#s6ok', { opacity: 0, x: -10 }, { opacity: 1, x: 0, duration: 0.4 }, 48.0);
sceneOut('#s6', 50.5, 0.5);

/* ---------- S7 Pricing 51–56 ---------- */
sceneIn('#s7', 50.9, 0.01);
rise('#s7h', 51.0, 0.7);
rise('#s7a', 51.4, 0.7, 60);
rise('#s7b', 51.6, 0.7, 60);
rise('#s7c', 51.8, 0.7, 60);
rise('#s7g', 53.0, 0.7, 30);
sceneOut('#s7', 55.5, 0.5);

/* ---------- S8 CTA 56–60 ---------- */
tl.to('#glow', { opacity: 0, duration: 0.5 }, 55.5);
sceneIn('#s8', 55.9, 0.4);
rise('#s8logo', 56.1, 0.8, 30);
tl.fromTo('#s8cta', { scale: 0.9, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.6, ease: 'back.out(1.8)' }, 56.8);
tl.fromTo('.cta__arrow', { x: 0 }, { x: 10, duration: 0.4, yoyo: true, repeat: 3, ease: 'sine.inOut' }, 57.6);
rise('#s8url', 57.3, 0.6, 20);
tl.to({}, { duration: 0.01 }, 60); // pad to 60 s

/* ---------- number rendering ---------- */
function render() {
  $('#s1new').textContent = fmt(P.newOrders);
  $$('#st0 .row b').forEach((b, k) => (b.textContent = fmt(P['scan' + k])));
  $('#trialPct').textContent = Math.round(P.trial) + '%';
  $('#trialFill').style.width = P.trial + '%';
  $('#trialRec').textContent = fmt(P.trialRec);
  $('#trialProb').textContent = Math.round(P.trialProb);
  $('#syncN').textContent = fmt(P.syncN);
  const m = Math.floor(P.syncClock) * 15, hh = 14 + Math.floor(m / 60), mm = m % 60;
  $('#syncLast').textContent = `${hh}:${String(mm).padStart(2, '0')}`;
  $('#checkCount').textContent = `${Math.min(5, Math.floor(P.checks))} of 5`;
}

window.DURATION = 60;
window.seek = (t) => { tl.seek(t, false); render(); };
window.ready = document.fonts.ready.then(() => { window.seek(0); return true; });
// Preview in a browser: open index.html#play
if (location.hash === '#play') document.fonts.ready.then(() => { tl.eventCallback('onUpdate', render); tl.play(0); });
