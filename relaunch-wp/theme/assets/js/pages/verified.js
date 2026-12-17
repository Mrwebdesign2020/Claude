// Verified report page: sample report reader, report check widget, simulated downloads.
(() => {
  const { $, $$, toast } = window.RL;

  // Simulated PDF download (no file in the prototype)
  $$('[data-download]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    toast('Downloading RLV-2026-0417-sample.pdf (simulated)');
  }));

  // ---- Report reader: click a page to open it large, then flip through its group ----
  const reader = $('#reader'), stage = $('#readerStage');
  const title = $('#readerTitle'), count = $('#readerCount'), note = $('#readerNote'), dots = $('#readerDots');
  const prev = $('#readerPrev'), next = $('#readerNext');
  const NOTES = {
    sample: 'Pages 4–6 (links, redirects and the field-level check) are in the full PDF.',
    versions: 'Same report ID, two outcomes: the mismatch version is never signed.',
  };
  let group = [], index = 0, groupName = '', lastFocus = null;

  const fit = () => {
    const page = $('.vr-page', stage);
    if (!page) return;
    const box = stage.getBoundingClientRect();
    const z = Math.min(box.height / 440, box.width / 310.926, 2.4);
    page.style.setProperty('--z', z.toFixed(4));
    page.style.zoom = z.toFixed(4);
  };

  const show = (i, dir = 1) => {
    index = Math.max(0, Math.min(group.length - 1, i));
    const src = group[index];
    stage.classList.toggle('is-back', dir < 0);
    stage.replaceChildren($('.vr-page', src).cloneNode(true));
    fit();
    title.textContent = src.dataset.title;
    count.textContent = `${index + 1} / ${group.length}`;
    prev.disabled = index === 0;
    next.disabled = index === group.length - 1;
    $$('button', dots).forEach((d, n) => d.classList.toggle('is-active', n === index));
  };

  const open = (el) => {
    groupName = el.dataset.group;
    group = $$(`.vr-pagebtn[data-group="${groupName}"]`);
    dots.replaceChildren(...group.map((g, n) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', g.dataset.title);
      b.addEventListener('click', () => show(n, n >= index ? 1 : -1));
      return b;
    }));
    note.textContent = NOTES[groupName] || '';
    lastFocus = el;
    reader.hidden = false;
    document.body.classList.add('has-reader');
    requestAnimationFrame(() => reader.classList.add('is-open'));
    show(Number(el.dataset.index));
    $('#readerClose').focus();
  };

  const close = () => {
    reader.classList.remove('is-open');
    document.body.classList.remove('has-reader');
    setTimeout(() => { reader.hidden = true; stage.replaceChildren(); }, 200);
    if (lastFocus) lastFocus.focus({ preventScroll: true });
  };

  $$('.vr-pagebtn').forEach((el) => {
    el.addEventListener('click', () => open(el));
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(el); }
    });
  });
  prev.addEventListener('click', () => show(index - 1, -1));
  next.addEventListener('click', () => show(index + 1, 1));
  $('#readerClose').addEventListener('click', close);
  reader.addEventListener('click', (e) => { if (e.target === reader || e.target === stage) close(); });
  stage.addEventListener('click', (e) => {
    // Click the right or left half of the page to flip
    const page = e.target.closest('.vr-page');
    if (!page) return;
    const r = page.getBoundingClientRect();
    if (e.clientX > r.left + r.width / 2) show(index + 1, 1); else show(index - 1, -1);
  });
  document.addEventListener('keydown', (e) => {
    if (reader.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowRight') show(index + 1, 1);
    if (e.key === 'ArrowLeft') show(index - 1, -1);
  });
  window.addEventListener('resize', fit);

  // ---- Report check widget (simulated lookup) ----
  const form = $('#checkForm'), input = $('#checkId'), result = $('#checkResult');
  const original = result.innerHTML;
  const notFound = (id) => `
    <div class="vr-result__row"><span class="t-data vr-result__name">${id || 'No ID entered'}</span><span class="status status--mismatch"><img src="${window.RL_ASSETS}dot-white-5.svg" width="5" height="5" alt="">Not found</span></div>
    <div class="vr-result__row t-data"><span class="slate">report</span><span>no signed report with this ID</span></div>
    <div class="vr-result__row t-data"><span class="slate">format</span><span>RLV-YYYY-NNNN</span></div>
    <div class="vr-result__row t-data"><span class="slate">try</span><span>RLV-2026-0417</span></div>`;
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const id = input.value.trim().toUpperCase();
    input.value = id;
    result.classList.add('is-loading');
    setTimeout(() => {
      result.innerHTML = id === 'RLV-2026-0417' ? original : notFound(id.replace(/[<>&"]/g, ''));
      result.classList.remove('is-loading');
    }, 450);
  });

  // ---- Mobile layout (below 1024px) ----
  // Sample pages and the features become sliders. The hint is not a slide: take it out while the
  // slider counts its items, then put it back (it is hidden on mobile, positioned on desktop).
  const sampleStage = $('.vr-stage'), hint = $('.vr-stage__hint', sampleStage);
  if (hint) hint.remove();
  window.RL.slider(sampleStage);
  if (hint) sampleStage.appendChild(hint);
  // The pages are zoomed, which skews offsetLeft; set the active dot from their on-screen position
  // (this handler runs after RL.slider's own, so it has the last word).
  const stageDots = sampleStage.nextElementSibling ? [...sampleStage.nextElementSibling.children] : [];
  const stagePages = $$('.vr-pagebtn', sampleStage);
  sampleStage.addEventListener('scroll', () => {
    if (!stageDots.length) return;
    const x0 = stagePages[0].getBoundingClientRect().left;
    const max = sampleStage.scrollWidth - sampleStage.clientWidth;
    let idx = 0;
    if (max > 0 && sampleStage.scrollLeft >= max - 2) idx = stagePages.length - 1;
    else stagePages.forEach((p, i) => { if (p.getBoundingClientRect().left - x0 <= sampleStage.scrollLeft + 8) idx = i; });
    stageDots.forEach((d, i) => d.classList.toggle('is-active', i === idx));
  }, { passive: true });
  window.RL.slider($('.vr-features'));

  // Match and mismatch pages are zoomed to the column width on mobile (--zm, only read by mobile CSS)
  const versionPages = $$('.vr-versions .vr-pagebtn');
  const fitVersions = () => {
    if (!window.RL.mobile.matches) return;
    const w = $('.vr-versions__pages').clientWidth;
    const z = Math.min(w / 310.926, 1.3).toFixed(4);
    versionPages.forEach((el) => el.style.setProperty('--zm', z));
  };
  fitVersions();
  window.addEventListener('resize', fitVersions);
  window.RL.mobile.addEventListener('change', fitVersions);
})();
