// Relaunch prototype: micro animations for every page. Loads after app.js.
// Scroll reveals, hero word rise, counters, nav lift, page fades, form shake, live dots, reading progress.
(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const html = document.documentElement;

  // Nav lifts once the page scrolls
  const onScroll = () => html.classList.toggle('is-scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Page fade between prototype pages
  addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || reduce || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || url.pathname === location.pathname || /^\/wp-(admin|login)/.test(url.pathname) || /\.[a-z0-9]{2,4}$/i.test(url.pathname)) return;
    e.preventDefault();
    html.classList.add('is-leaving');
    setTimeout(() => { location.href = url.href; }, 170);
  });
  addEventListener('pageshow', () => html.classList.remove('is-leaving'));

  // Live indicators breathe
  $$('img[src$="dot-green-8.svg"], img[src$="dot-bright-8.svg"]').forEach((i) => i.classList.add('rl-live'));

  // Reading progress on long article pages
  const page = document.body.dataset.slug || '';
  if (['mapping-fields', 'guarantee', 'terms', 'privacy', 'dpa', 'security', 'runbook', 'changelog'].includes(page)) {
    const bar = document.createElement('div');
    bar.className = 'rl-progress';
    document.body.append(bar);
    const upd = () => bar.style.setProperty('--p', (scrollY / Math.max(1, html.scrollHeight - innerHeight)).toFixed(4));
    addEventListener('scroll', upd, { passive: true });
    upd();
  }

  // Shake a field when it turns invalid
  new MutationObserver((muts) => {
    muts.forEach((m) => {
      const el = m.target;
      const was = m.oldValue || '';
      const isBad = (c) => /(^|\s)(is-)?(invalid|error|has-error)(\s|$)/.test(c);
      const turnedBad = m.attributeName === 'class' ? isBad(el.className) && !isBad(was) : el.getAttribute('aria-invalid') === 'true' && was !== 'true';
      if (!turnedBad || reduce) return;
      const target = el.matches('input, select, textarea') ? el : el.querySelector('input, select, textarea, .input') || el;
      target.classList.remove('rl-shake');
      void target.offsetWidth;
      target.classList.add('rl-shake');
      target.addEventListener('animationend', () => target.classList.remove('rl-shake'), { once: true });
    });
  }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class', 'aria-invalid'], attributeOldValue: true });

  if (reduce) return;

  // Hero headline: words rise in on load
  const main = document.querySelector('main') || document.querySelector('.page') || document.body;
  const hero = [...main.querySelectorAll('h1, .t-display, .t-h1')].find((h) => {
    const r = h.getBoundingClientRect();
    return r.width && r.top < innerHeight && !h.closest('.nav, .announcement');
  });
  if (hero) {
    let w = 0;
    const walk = (node) => {
      [...node.childNodes].forEach((n) => {
        if (n.nodeType === 1) return walk(n);
        if (n.nodeType !== 3 || !n.textContent.trim()) return;
        const frag = document.createDocumentFragment();
        n.textContent.split(/(\s+)/).forEach((part) => {
          if (!part) return;
          if (/^\s+$/.test(part)) return frag.append(part);
          const s = document.createElement('span');
          s.className = 'w-rise';
          s.style.setProperty('--w', w++);
          s.textContent = part;
          frag.append(s);
        });
        n.replaceWith(frag);
      });
    };
    walk(hero);
  }

  // Scroll reveal: pick the outermost "blocks" (headings, copy, buttons, cards, repeated items)
  const skip = '.nav, .announcement, .seq, .toast, [aria-hidden="true"], [data-no-motion], script, style';
  const base = '.eyebrow, h1, h2, h3, .t-display, .t-h1, .t-h2, p.t-body, .btn, .card, .panel, .status, figure, form, table, .footer__brand, .footer__col, .footer__bottom, .cta__card';
  const set = new Set($$(base, main.parentElement || main));
  // Repeated siblings (grids, lists of cards, rows) become blocks too
  $$('*', main.parentElement || main).forEach((p) => {
    const groups = {};
    [...p.children].forEach((c) => { const k = c.tagName + '.' + c.className; (groups[k] ||= []).push(c); });
    Object.values(groups).forEach((g) => { if (g.length >= 3) g.forEach((c) => set.add(c)); });
  });
  const posCache = new Map();
  const pinned = (el) => {
    for (let a = el; a && a !== document.body; a = a.parentElement) {
      if (!posCache.has(a)) posCache.set(a, getComputedStyle(a).position);
      if (/fixed|sticky/.test(posCache.get(a))) return true;
      if (a !== el && a.scrollWidth > a.clientWidth + 1 && /auto|scroll/.test(getComputedStyle(a).overflowX)) return true; // horizontal carousels
    }
    return false;
  };
  const blocks = [...set].filter((el) => {
    if (el === hero || el.closest(skip) || el.contains(hero)) return false;
    for (let a = el.parentElement; a; a = a.parentElement) if (set.has(a)) return false; // keep outermost
    const cs = getComputedStyle(el);
    if (cs.display === 'none' || cs.display === 'inline' || cs.visibility === 'hidden') return false;
    const r = el.getBoundingClientRect();
    if (!r.width || !r.height) return false;
    return !pinned(el);
  });

  const finish = (el) => setTimeout(() => { el.classList.remove('rv', 'rv-in'); el.style.removeProperty('--rv-i'); }, 1400);
  const io = new IntersectionObserver((entries) => {
    const ins = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top || a.boundingClientRect.left - b.boundingClientRect.left);
    ins.forEach((e, i) => {
      const el = e.target;
      io.unobserve(el);
      el.style.setProperty('--rv-i', Math.min(i, 8));
      requestAnimationFrame(() => { el.classList.add('rv-in'); countIn(el); popIn(el, i); finish(el); });
    });
  }, { rootMargin: '0px 0px -16px 0px', threshold: 0 });
  blocks.forEach((el) => { el.classList.add('rv'); io.observe(el); });

  // Status pills pop when their block comes in
  function popIn(el, i) {
    $$('.status', el).concat(el.matches('.status') ? [el] : []).forEach((s) => {
      s.style.animationDelay = `${Math.min(i, 8) * 70 + 250}ms`;
      s.classList.add('rv-pop');
      s.addEventListener('animationend', () => { s.classList.remove('rv-pop'); s.style.animationDelay = ''; }, { once: true });
    });
  }

  // Numbers count up when their block comes in
  const numRe = /^([€$]?)(\d{1,3}(?:,\d{3})+|\d{2,})(%?)$/;
  function countIn(el) {
    [el, ...el.querySelectorAll('*')].forEach((n) => {
      if (n.children.length || n.dataset.counted) return;
      const txt = n.textContent.trim();
      const m = txt.match(numRe);
      if (!m) return;
      const to = Number(m[2].replace(/,/g, ''));
      if (to < 10 || (to >= 1900 && to <= 2100 && !m[2].includes(','))) return; // skip years
      n.dataset.counted = '1';
      const comma = m[2].includes(',') || to >= 10000;
      const fmt = (v) => m[1] + (comma ? v.toLocaleString('en') : String(v)) + m[3];
      const t0 = performance.now() + Number(getComputedStyle(el).getPropertyValue('--rv-i') || 0) * 70;
      const dur = 900;
      let last = fmt(0);
      n.classList.add('is-counting');
      n.textContent = last;
      const tick = (t) => {
        if (n.textContent !== last) return n.classList.remove('is-counting'); // something else took over
        const k = Math.min(1, Math.max(0, (t - t0) / dur));
        last = fmt(Math.round(to * (1 - Math.pow(1 - k, 3))));
        n.textContent = last;
        if (k < 1) requestAnimationFrame(tick);
        else { n.textContent = txt; n.classList.remove('is-counting'); }
      };
      requestAnimationFrame(tick);
    });
  }
})();
