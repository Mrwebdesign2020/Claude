// Relaunch homepage prototype: interactions only. No backend; everything is simulated.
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

  // Placeholder links (pages that don't exist yet)
  const live = new Set(['#top', '#how', '#report', '#pricing', '#faq', '#golive', '#scan']);
  $$('a[href^="#"]').forEach((a) => {
    const h = a.getAttribute('href');
    if (!live.has(h)) a.addEventListener('click', (e) => { e.preventDefault(); toast(`“${a.textContent.trim()}” isn't part of this prototype yet`); });
  });

  // Nav: active link follows scroll
  const navLinks = $$('.nav__links a');
  const targets = navLinks.map((a) => $(a.getAttribute('href'))).filter(Boolean);
  const spy = new IntersectionObserver((entries) => {
    entries.forEach((en) => {
      if (!en.isIntersecting) return;
      navLinks.forEach((a) => a.classList.toggle('is-active', a.getAttribute('href') === '#' + en.target.id));
    });
  }, { rootMargin: '-40% 0px -55% 0px' });
  targets.forEach((t) => spy.observe(t));
  addEventListener('scroll', () => { if (scrollY < 500) navLinks.forEach((a) => a.classList.remove('is-active')); }, { passive: true });

  // Product stage tabs
  const tabs = $$('.stage__tab');
  tabs.forEach((tab) => tab.addEventListener('click', () => {
    tabs.forEach((t) => t.classList.toggle('is-active', t === tab));
    $$('.stage__panel').forEach((p) => p.classList.toggle('is-active', p.dataset.panel === tab.dataset.tab));
    if (tab.dataset.tab === 'verify') typeLog();
  }));

  // Check log types itself out when visible
  const lines = $$('#checkLog .line');
  let typing;
  function typeLog() {
    clearInterval(typing);
    lines.forEach((l) => l.classList.remove('is-shown'));
    let i = 0;
    typing = setInterval(() => { lines[i++]?.classList.add('is-shown'); if (i >= lines.length) clearInterval(typing); }, 140);
  }
  new IntersectionObserver((en, obs) => { if (en[0].isIntersecting) { typeLog(); obs.disconnect(); } }, { threshold: 0.4 }).observe($('#checkLog'));

  // Sync feed: a new entry arrives every few seconds
  const feed = [
    '+ 6 orders · + 2 customers', '+ 1 order · stock 18 SKUs', '+ 3 orders · 1 refund', '+ 9 orders · + 4 customers',
  ];
  let clock = 6 * 60 + 4, fi = 0;
  const fmt = (m) => `${String(Math.floor(m / 60) % 24).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
  setInterval(() => {
    clock += 15;
    const log = $('#syncLog');
    const row = document.createElement('div');
    row.className = 'sync-row t-data is-new';
    row.innerHTML = `<span class="slate">${fmt(clock)}</span><span>${feed[fi++ % feed.length]}</span>`;
    log.prepend(row);
    log.lastElementChild.remove();
    $('#syncStatus').textContent = `Last synced ${fmt(clock)} · old store never changed`;
    $('#syncClock').textContent = fmt(clock);
    const bars = $$('#syncBars span');
    bars.forEach((b, i) => { b.style.height = (i < bars.length - 1 ? bars[i + 1].style.height : `${8 + Math.round(Math.random() * 26)}px`); });
  }, 5000);
  let next = 11;
  setInterval(() => { next = next <= 1 ? 15 : next - 1; $('#syncNext').textContent = `last sync · next in ${next} min`; }, 2000);

  // Feature scroll sequence (Map → Rehearse & sync → Verify)
  const seq = $('#features');
  if (seq) {
    const steps = +getComputedStyle(seq).getPropertyValue('--steps') || 3;
    const copies = $$('.seq__copy', seq), visuals = $$('.seq__visual', seq), tabs = $$('.seq__tab', seq);
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Give every row inside a card an index so they stagger in order
    visuals.forEach((v) => {
      $$('.panel > *, #syncLog > *', v).filter((el) => el.id !== 'syncLog').forEach((el, i) => { el.dataset.stagger = ''; el.style.setProperty('--i', i); });
    });
    let current = -1, ticking = false;
    const range = () => { const top = seq.getBoundingClientRect().top + scrollY; return { top, total: seq.offsetHeight - innerHeight }; };
    const render = () => {
      ticking = false;
      const { top, total } = range();
      const prog = Math.min(1, Math.max(0, (scrollY - top) / total));
      const pos = prog * steps;
      const step = Math.min(steps - 1, Math.floor(pos));
      const local = pos - step;
      tabs.forEach((t, i) => t.style.setProperty('--fill', Math.min(1, Math.max(0, pos - i)).toFixed(3)));
      if (!reduce) visuals[step].style.setProperty('--drift', `${((0.5 - local) * 28).toFixed(1)}px`);
      if (step !== current) {
        current = step;
        [copies, visuals].forEach((list) => list.forEach((el, i) => {
          el.classList.toggle('is-active', i === step);
          el.classList.toggle('is-past', i < step);
        }));
        tabs.forEach((t, i) => t.setAttribute('aria-selected', String(i === step)));
      }
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(render); } }, { passive: true });
    addEventListener('resize', render);
    tabs.forEach((t, i) => t.addEventListener('click', () => {
      const { top, total } = range();
      scrollTo({ top: top + ((i + 0.15) / steps) * total, behavior: reduce ? 'auto' : 'smooth' });
    }));
    render();
  }

  // Report pages: click to bring the summary to the front
  $('#reportPages').addEventListener('click', (e) => e.currentTarget.classList.toggle('is-swapped'));

  // Go-live: DNS step ticks itself
  $('#dnsStep').addEventListener('click', (e) => {
    const el = e.currentTarget;
    if (!el.classList.contains('is-pending')) return;
    el.classList.remove('is-pending');
    $('img', el).src = 'assets/check-done.svg';
    $('span', el).textContent = 'DNS points to new store';
    toast('DNS switch seen. Runbook complete.');
  });

  // Pricing estimator
  const range = $('#records'), out = $('#recordsOut');
  const tiers = $$('#tiers .tier');
  const updateTier = () => {
    const n = +range.value;
    let hit = tiers.find((t) => n <= Number(t.dataset.max));
    tiers.forEach((t) => t.classList.toggle('is-recommended', t === hit));
    const name = $('.t-label', hit).textContent;
    const price = $('.tier__price p', hit).textContent;
    out.textContent = n <= 100 ? `${n.toLocaleString('en')} records → free` : `${n.toLocaleString('en')} records → ${name} · ${price}`;
  };
  range.addEventListener('input', updateTier);
  updateTier();

  // FAQ accordion
  $$('.acc-item').forEach((item) => {
    $('.acc-q', item).addEventListener('click', () => {
      const open = !item.classList.contains('is-open');
      $$('.acc-item').forEach((i) => {
        i.classList.remove('is-open');
        $('.acc-q', i).setAttribute('aria-expanded', 'false');
        $('img', i).src = 'assets/faq-plus.svg';
      });
      if (open) {
        item.classList.add('is-open');
        $('.acc-q', item).setAttribute('aria-expanded', 'true');
        $('img', item).src = 'assets/faq-minus.svg';
      }
    });
  });

  // Free scan modal (every "Start a free scan" opens it)
  const modal = $('#scanModal');
  const openScan = (e) => { e.preventDefault(); modal.classList.add('is-open'); $('#scanResult').classList.remove('is-shown'); $('#scanForm').style.display = 'flex'; setTimeout(() => $('#storeUrl').focus(), 50); };
  $$('[data-open-scan], a[href="#scan"]').forEach((b) => b.addEventListener('click', openScan));
  $$('[data-close]', modal).forEach((b) => b.addEventListener('click', () => modal.classList.remove('is-open')));
  modal.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('is-open'); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') modal.classList.remove('is-open'); });
  $('#scanForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const url = $('#storeUrl').value.trim().replace(/^https?:\/\//, '');
    const res = $('#scanResult');
    res.innerHTML = `<p class="slate">Scanning ${url}…</p>`;
    res.classList.add('is-shown');
    e.currentTarget.style.display = 'none';
    setTimeout(() => {
      res.innerHTML = `<p class="slate">Scan of ${url} (sample data)</p>
        <div class="widget__row"><span class="slate">products</span><span>1,248</span></div>
        <div class="widget__row"><span class="slate">customers</span><span>4,902</span></div>
        <div class="widget__row"><span class="slate">orders</span><span>8,912</span></div>
        <div class="widget__row"><span class="slate">price</span><span class="green">Medium · €349</span></div>`;
    }, 1200);
  });

  // "See a sample report" in the dark card
  $$('[data-open-report]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); $('#reportPages').classList.toggle('is-swapped'); }));
})();
