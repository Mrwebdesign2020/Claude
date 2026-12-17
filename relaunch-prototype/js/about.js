// About: mobile sliders (commitments, who it is for, team).
(() => {
  const { $, slider } = window.RL;
  slider($('.commit-list'));
  slider($('.who-cards'), { light: true });
  slider($('.team-cards'));
})();

// About: the green glow on the brand stage follows the pointer, then eases back to the centre.
(() => {
  const stage = window.RL.$('#brandStage');
  if (!stage || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let x = 50, y = 50, tx = 50, ty = 50, raf = 0;
  const tick = () => {
    x += (tx - x) * 0.12;
    y += (ty - y) * 0.12;
    stage.style.setProperty('--mx', x.toFixed(2) + '%');
    stage.style.setProperty('--my', y.toFixed(2) + '%');
    raf = Math.abs(tx - x) + Math.abs(ty - y) > 0.05 ? requestAnimationFrame(tick) : 0;
  };
  const go = () => { if (!raf) raf = requestAnimationFrame(tick); };
  stage.addEventListener('pointermove', (e) => {
    const r = stage.getBoundingClientRect();
    tx = ((e.clientX - r.left) / r.width) * 100;
    ty = ((e.clientY - r.top) / r.height) * 100;
    go();
  });
  stage.addEventListener('pointerleave', () => { tx = 50; ty = 50; go(); });
})();
