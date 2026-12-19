// Pricing page interactions (prototype only, no backend).
(() => {
  const { $, $$, slider } = window.RL;

  // Mobile (<1024px): the plan cards, included items and payment steps become swipe rows.
  slider($('#tiers'));
  slider($('.pr-included'));
  slider($('.pr-prepaid'));

  // FAQ: app.js runs the accordion; this page uses its own plus/minus icons from the Figma frame,
  // so swap them back after app.js has toggled (this listener is registered after app.js's).
  $$('.pr-accordion .acc-q').forEach((q) => q.addEventListener('click', () => {
    $$('.pr-accordion .acc-item').forEach((item) => {
      $('img', item).src = item.classList.contains('is-open') ? window.RL_ASSETS+'pricing-faq-minus.svg' : window.RL_ASSETS+'pricing-faq-plus.svg';
    });
  }));
})();
