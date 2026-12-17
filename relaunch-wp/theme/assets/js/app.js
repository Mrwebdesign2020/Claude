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

  // Between 1024px and 1439px the fixed 1440px desktop layout is scaled down to fit (CSS zoom).
  // Below 1024px the mobile layout (mobile.css) takes over.
  const fit = () => {
    const w = document.documentElement.clientWidth;
    document.documentElement.style.setProperty('--rl-zoom', w >= 1024 && w < 1440 ? (w / 1440).toFixed(4) : '1');
  };
  fit();
  addEventListener('resize', fit);

  // Mobile slider: RL.slider(el) turns el's children into a horizontal scroll-snap row below 1024px
  // and adds the dots from the design after it (pass {light: true} on dark backgrounds).
  const mobile = matchMedia('(max-width: 1023px)');
  const slider = (el, opts = {}) => {
    if (!el || el.dataset.slider) return;
    el.dataset.slider = '1';
    el.classList.add('m-slider');
    const dots = document.createElement('div');
    dots.className = 'm-dots' + (opts.light ? ' m-dots--light' : '');
    dots.setAttribute('aria-hidden', 'true');
    const items = [...el.children];
    items.forEach(() => dots.appendChild(document.createElement('i')));
    el.after(dots);
    const update = () => {
      const x = el.scrollLeft, max = el.scrollWidth - el.clientWidth;
      let idx = 0;
      if (max > 0 && x >= max - 2) idx = items.length - 1;
      else items.forEach((it, i) => { if (it.offsetLeft - items[0].offsetLeft <= x + 8) idx = i; });
      [...dots.children].forEach((d, i) => d.classList.toggle('is-active', i === idx));
    };
    el.addEventListener('scroll', update, { passive: true });
    mobile.addEventListener('change', update);
    update();
  };

  window.RL = { $, $$, toast, slider, mobile };
})();
