// Pricing page interactions (prototype only, no backend).
(() => {
  const { $, $$, slider, mobile } = window.RL;

  // Mobile (<1024px): the tier cards, included items and prepaid packs become swipe rows.
  slider($('#tiers'));
  slider($('.pr-included'));
  slider($('.pr-prepaid'));

  // Record estimator: highlights the tier a store of that size falls into (not in the Figma frame).
  const range = $('#records'), out = $('#recordsOut');
  const tiers = $$('#tiers .pr-tier');
  const updateTier = () => {
    const n = +range.value;
    const hit = tiers.find((t) => n <= Number(t.dataset.max));
    tiers.forEach((t) => t.classList.toggle('is-recommended', t === hit && n > 100));
    const name = $('.t-label', hit).textContent;
    const price = $('.pr-tier__head p:nth-child(2)', hit).textContent;
    out.textContent = n <= 100
      ? `${n.toLocaleString('en')} records → free`
      : `${n.toLocaleString('en')} records → ${name} · ${price}`;
  };
  range.addEventListener('input', updateTier);
  // On mobile the tiers are a slider: bring the highlighted tier into view when the thumb is released.
  range.addEventListener('change', () => {
    const hit = $('#tiers .pr-tier.is-recommended');
    if (!mobile.matches || !hit) return;
    const row = $('#tiers');
    row.scrollTo({ left: hit.offsetLeft - row.firstElementChild.offsetLeft, behavior: 'smooth' });
  });
  updateTier();

  // FAQ: app.js runs the accordion; this page uses its own plus/minus icons from the Figma frame,
  // so swap them back after app.js has toggled (this listener is registered after app.js's).
  $$('.pr-accordion .acc-q').forEach((q) => q.addEventListener('click', () => {
    $$('.pr-accordion .acc-item').forEach((item) => {
      $('img', item).src = item.classList.contains('is-open') ? window.RL_ASSETS+'pricing-faq-minus.svg' : window.RL_ASSETS+'pricing-faq-plus.svg';
    });
  }));
})();
