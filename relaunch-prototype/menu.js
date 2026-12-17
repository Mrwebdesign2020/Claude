/* Mobile pop-up menu (house standard): a native <dialog> opened with showModal(),
   revealed with a circular clip-path from the menu button. */
(function () {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const DURATION = 520;
  function init(root) {
    const btn = root.querySelector('.rl-menu-btn');
    const dialog = root.querySelector('dialog.rl-menu');
    if (!btn || !dialog || typeof dialog.showModal !== 'function') return;
    let timer = null;
    const here = location.pathname.replace(/index\.html$/, '').replace(/\/$/, '');
    dialog.querySelectorAll('.rl-menu__item a').forEach(a => {
      const p = new URL(a.href, location.href).pathname.replace(/index\.html$/, '').replace(/\/$/, '');
      if (p && (here === p || here.startsWith(p + '/'))) { a.classList.add('is-active'); a.setAttribute('aria-current', 'page'); }
    });
    const open = () => {
      const r = btn.getBoundingClientRect();
      dialog.style.setProperty('--rl-x', r.left + r.width / 2 + 'px');
      dialog.style.setProperty('--rl-y', r.top + r.height / 2 + 'px');
      clearTimeout(timer);
      dialog.classList.remove('is-closing');
      dialog.showModal();
      document.documentElement.classList.add('rl-menu-open');
      btn.setAttribute('aria-expanded', 'true');
      requestAnimationFrame(() => requestAnimationFrame(() => dialog.classList.add('is-open')));
    };
    const close = (after) => {
      if (!dialog.open) return;
      dialog.classList.remove('is-open');
      dialog.classList.add('is-closing');
      btn.setAttribute('aria-expanded', 'false');
      clearTimeout(timer);
      timer = setTimeout(() => {
        dialog.close();
        dialog.classList.remove('is-closing');
        document.documentElement.classList.remove('rl-menu-open');
        btn.focus({ preventScroll: true });
        if (typeof after === 'function') after();
      }, reduce.matches ? 200 : DURATION);
    };
    btn.addEventListener('click', open);
    dialog.addEventListener('cancel', e => { e.preventDefault(); close(); });
    dialog.querySelectorAll('[data-rl-menu-close]').forEach(b => b.addEventListener('click', () => close()));
    dialog.addEventListener('click', e => {
      const a = e.target.closest('a[href]');
      if (!a) return;
      const url = new URL(a.href, location.href);
      const same = url.origin === location.origin && url.pathname === location.pathname;
      if (same && url.hash) {
        e.preventDefault();
        close(() => {
          const t = document.getElementById(decodeURIComponent(url.hash.slice(1)));
          if (t) { t.scrollIntoView({ behavior: reduce.matches ? 'auto' : 'smooth' }); history.pushState(null, '', url.hash); }
        });
      } else if (same) { e.preventDefault(); close(); }
    });
    matchMedia('(min-width: 1024px)').addEventListener('change', mq => mq.matches && close());
    addEventListener('pageshow', () => {
      if (dialog.open) dialog.close();
      dialog.classList.remove('is-open', 'is-closing');
      document.documentElement.classList.remove('rl-menu-open');
      btn.setAttribute('aria-expanded', 'false');
    });
  }
  const start = () => document.querySelectorAll('.rl-menu-popup').forEach(init);
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
})();
