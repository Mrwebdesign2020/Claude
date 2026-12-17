// Relaunch prototype: shared behaviour for every page. No backend; everything is simulated.
(() => {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  const toast = (msg) => {
    const t = $('#toast');
    t.textContent = msg;
    t.classList.add('is-shown');
    clearTimeout(t._h);
    t._h = setTimeout(() => t.classList.remove('is-shown'), 2400);
  };

  // Placeholder links: same-page anchors that don't exist, and anything marked data-todo
  // (pages the design doesn't have yet), show a toast instead of navigating.
  $$('a[href^="#"], a[data-todo]').forEach((a) => {
    const h = a.getAttribute('href') || '';
    const missing = a.hasAttribute('data-todo') || (h.length > 1 && h.startsWith('#') && !document.getElementById(h.slice(1)));
    if (missing) a.addEventListener('click', (e) => { e.preventDefault(); toast(`“${a.textContent.trim()}” isn't part of this prototype yet`); });
  });

  // Current page in the nav (set with <body data-nav="pricing">)
  const navKey = document.body.dataset.nav;
  if (navKey) $$('.nav__links a').forEach((a) => a.classList.toggle('is-active', a.dataset.nav === navKey));

  // FAQ accordion
  $$('.acc-item').forEach((item) => {
    $('.acc-q', item).addEventListener('click', () => {
      const open = !item.classList.contains('is-open');
      $$('.acc-item', item.parentElement).forEach((i) => {
        i.classList.remove('is-open');
        $('.acc-q', i).setAttribute('aria-expanded', 'false');
        $('img', i).src = window.RL_ASSETS+'faq-plus.svg';
      });
      if (open) {
        item.classList.add('is-open');
        $('.acc-q', item).setAttribute('aria-expanded', 'true');
        $('img', item).src = window.RL_ASSETS+'faq-minus.svg';
      }
    });
  });

  window.RL = { $, $$, toast };
})();
