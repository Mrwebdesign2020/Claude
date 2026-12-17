// Relaunch homepage: interactions for the homepage only. Loads after app.js.
(() => {
  const { $, $$, toast, slider, mobile } = window.RL;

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
    // Below 1024px the steps are stacked sections (css/home.css): no pinning or scrubbing. Each step
    // plays its entrance once when it scrolls into view.
    const stepEls = [...copies, ...visuals];
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
      if (!e.isIntersecting) return;
      e.target.classList.add('is-active');
      e.target.classList.remove('is-past');
      io.unobserve(e.target);
    }), { rootMargin: '0px 0px -10% 0px' });
    const setMode = () => {
      if (mobile.matches) {
        stepEls.forEach((el) => {
          el.classList.remove('is-past');
          if (!el.classList.contains('is-active') || el.getBoundingClientRect().top > innerHeight) { el.classList.remove('is-active'); io.observe(el); }
        });
        visuals.forEach((v) => v.style.removeProperty('--drift'));
        tabs.forEach((t) => t.style.removeProperty('--fill'));
      } else {
        io.disconnect();
        current = -1;
        render();
      }
    };
    const onScroll = () => { if (!ticking && !mobile.matches) { ticking = true; requestAnimationFrame(render); } };
    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', () => { if (!mobile.matches) render(); });
    mobile.addEventListener('change', setMode);
    tabs.forEach((t, i) => t.addEventListener('click', () => {
      const { top, total } = range();
      scrollTo({ top: top + ((i + 0.15) / steps) * total, behavior: reduce ? 'auto' : 'smooth' });
    }));
    if (mobile.matches) setMode(); else render();
  }

  // Report pages: click to bring the summary to the front
  $('#reportPages').addEventListener('click', (e) => e.currentTarget.classList.toggle('is-swapped'));

  // Go-live: DNS step ticks itself
  $('#dnsStep').addEventListener('click', (e) => {
    const el = e.currentTarget;
    if (!el.classList.contains('is-pending')) return;
    el.classList.remove('is-pending');
    $('img', el).src = window.RL_ASSETS+'check-done.svg';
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

  // Mobile: card rows become swipe sliders with dots (RL.slider, styled in mobile.css / css/home.css)
  slider($('.proof .cards3'));
  slider($('.promise .cards4'));
  slider($('.golive .dark-cards'), { light: true });
  slider($('#tiers'));
  // On mobile, bring the tier the estimator recommends into view in the slider
  const tiersRow = $('#tiers');
  range.addEventListener('change', () => {
    if (!mobile.matches) return;
    const hit = $('.tier.is-recommended', tiersRow);
    if (hit) tiersRow.scrollTo({ left: hit.offsetLeft - tiersRow.firstElementChild.offsetLeft, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });

})();
