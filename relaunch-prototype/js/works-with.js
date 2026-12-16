// Works with page: category filter for the integration directory.
(() => {
  const { $$ } = window.RL;
  const filters = $$('.ww-filter');
  const cards = $$('#wwGrid .ww-card');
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
  };
  filters.forEach((f) => f.addEventListener('click', () => apply(f.dataset.filter)));
})();
