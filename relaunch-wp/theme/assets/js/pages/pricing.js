// Pricing page interactions (prototype only, no backend).
(() => {
  const { $, $$ } = window.RL;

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
  updateTier();

  // FAQ: app.js runs the accordion; this page uses its own plus/minus icons from the Figma frame,
  // so swap them back after app.js has toggled (this listener is registered after app.js's).
  $$('.pr-accordion .acc-q').forEach((q) => q.addEventListener('click', () => {
    $$('.pr-accordion .acc-item').forEach((item) => {
      $('img', item).src = item.classList.contains('is-open') ? window.RL_ASSETS+'pricing-faq-minus.svg' : window.RL_ASSETS+'pricing-faq-plus.svg';
    });
  }));
})();
