// Works with page: category filter for the integration directory.
(() => {
  const { $, $$ } = window.RL;
  const grid = $('#wwGrid');
  const filters = $$('.ww-filter');
  const cards = $$('#wwGrid .ww-card');

  // Mobile (below 1024px): the directory cards and the out-of-scope cards become sliders
  window.RL.slider(grid);
  window.RL.slider($('.ww-scope__cards'), { light: true });

  // Keep the card slider's dots in step with the filter: one dot per visible card.
  // Runs after RL.slider's own scroll handler, so it has the last word on the active dot.
  const dotsEl = grid.nextElementSibling;
  const dots = dotsEl && dotsEl.classList.contains('m-dots') ? [...dotsEl.children] : [];
  const syncDots = () => {
    if (!dots.length) return;
    const shown = cards.filter((c) => !c.classList.contains('is-hidden'));
    cards.forEach((c, i) => { dots[i].hidden = c.classList.contains('is-hidden'); });
    if (!shown.length) return;
    const x = grid.scrollLeft, max = grid.scrollWidth - grid.clientWidth;
    let idx = 0;
    if (max > 0 && x >= max - 2) idx = shown.length - 1;
    else shown.forEach((c, i) => { if (c.offsetLeft - shown[0].offsetLeft <= x + 8) idx = i; });
    cards.forEach((c, i) => dots[i].classList.toggle('is-active', c === shown[idx]));
  };
  grid.addEventListener('scroll', syncDots, { passive: true });

  const apply = (key) => {
    filters.forEach((f) => {
      const on = f.dataset.filter === key;
      f.classList.toggle('is-active', on);
      f.setAttribute('aria-selected', String(on));
    });
    let n = 0;
    cards.forEach((c) => {
      const show = key === 'all' || c.dataset.cat === key;
      c.classList.toggle('is-hidden', !show);
      c.classList.remove('is-in');
      if (show) { void c.offsetWidth; c.style.animationDelay = `${n++ * 40}ms`; c.classList.add('is-in'); }
    });
    grid.scrollLeft = 0;
    syncDots();
  };
  filters.forEach((f) => f.addEventListener('click', () => apply(f.dataset.filter)));
})();
