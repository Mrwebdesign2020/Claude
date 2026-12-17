// How it works page: interactions for this page only. Loads after app.js.
(() => {
  const { $, $$, toast } = window.RL;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Current step: highlights the stage card and the sticky step bar while the step sections scroll by
  const sections = $$('.hiw-step-section');
  const stageCards = $$('#stepStage .hiw-step');
  const bar = $('#stepbar');
  const barItems = $$('.hiw-stepbar__item', bar);
  let ticking = false;
  const update = () => {
    ticking = false;
    const line = innerHeight * 0.45;
    const first = sections[0].getBoundingClientRect();
    const last = sections[sections.length - 1].getBoundingClientRect();
    const inSteps = first.top < line && last.bottom > line * 0.6;
    bar.classList.toggle('is-shown', inSteps);
    let current = 'verify'; // the design shows Verify as the highlighted card
    if (inSteps) sections.forEach((s) => { if (s.getBoundingClientRect().top < line) current = s.dataset.step; });
    stageCards.forEach((c) => c.classList.toggle('is-current', c.dataset.step === current));
    barItems.forEach((a) => a.classList.toggle('is-active', inSteps && a.dataset.step === current));
  };
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  addEventListener('resize', update);
  update();

  // Rehearse: undo / redo a trial run
  $$('#trialRuns .hiw-run').forEach((run) => {
    const btn = $('.hiw-undo', run);
    const id = $('.hiw-run__text span', run).textContent;
    btn.addEventListener('click', () => {
      const undone = run.classList.toggle('is-undone');
      btn.textContent = undone ? 'Redo' : 'Undo';
      toast(undone ? `Trial run ${id} undone. Staging is back to how it was.` : `Trial run ${id} restored.`);
    });
  });

  // Sync: a new entry arrives every few seconds while the section is on screen
  const feed = ['+ 6 orders · + 2 customers', '+ 1 order · stock 18 SKUs', '+ 3 orders · 1 refund', '+ 9 orders · + 4 customers'];
  const log = $('#hiwSyncLog');
  let clock = 6 * 60 + 4, fi = 0, syncVisible = false;
  const fmt = (m) => `${String(Math.floor(m / 60) % 24).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
  new IntersectionObserver((en) => { syncVisible = en[0].isIntersecting; }).observe(log);
  setInterval(() => {
    if (!syncVisible) return;
    clock += 15;
    const row = document.createElement('div');
    row.className = 'sync-row t-data is-new';
    row.innerHTML = `<span class="slate">${fmt(clock)}</span><span>${feed[fi++ % feed.length]}</span>`;
    log.prepend(row);
    log.lastElementChild.remove();
    $('#hiwSyncStatus').textContent = `Last synced ${fmt(clock)} · old store never changed`;
  }, 4000);

  // Go-live: one step open at a time, its row lights up in the checklist
  const items = $$('#goliveList .hiw-gl-item');
  const rows = $$('#goliveWidget .hiw-gl-row');
  const open = (item) => {
    items.forEach((i) => {
      const on = i === item;
      i.classList.toggle('is-open', on);
      $('.hiw-gl-item__q', i).setAttribute('aria-expanded', String(on));
    });
    rows.forEach((r) => r.classList.toggle('is-highlight', r.dataset.row === item.dataset.row));
  };
  items.forEach((i) => $('.hiw-gl-item__q', i).addEventListener('click', () => open(i)));

  // Go-live: the final check finishes a few seconds after the card comes into view
  const finalRow = $('#finalCheck');
  new IntersectionObserver((en, obs) => {
    if (!en[0].isIntersecting) return;
    obs.disconnect();
    setTimeout(() => {
      finalRow.classList.remove('is-running');
      $('img', finalRow).src = window.RL_ASSETS+'how-it-works-check.svg';
      const [label, time] = $$('span', finalRow);
      label.classList.remove('slate');
      label.textContent = 'Final check, everything matches';
      time.className = 't-data slate';
      time.textContent = '23:26';
      $('#goliveCount').textContent = '5 of 5';
    }, 3500);
  }, { threshold: 0.6 }).observe(finalRow);

  // Scan flags: carousel arrows
  const track = $('#flagsTrack');
  const prev = $('#flagsPrev'), next = $('#flagsNext');
  // Assets: chev-left is white (for the off state), chev-right is ink (for the on state).
  const setBtn = (btn, on, dir) => {
    btn.disabled = !on;
    btn.classList.toggle('is-on', on);
    const img = $('img', btn);
    img.src = on ? window.RL_ASSETS+'how-it-works-chev-right.svg' : window.RL_ASSETS+'how-it-works-chev-left.svg';
    btn.classList.toggle('is-flip', on ? dir === 'left' : dir === 'right');
  };
  const syncArrows = () => {
    const max = track.scrollWidth - track.clientWidth;
    setBtn(prev, track.scrollLeft > 2, 'left');
    setBtn(next, track.scrollLeft < max - 2, 'right');
  };
  const step = () => $('.hiw-flag', track).offsetWidth + (parseFloat(getComputedStyle(track).columnGap) || 20);
  prev.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: reduce ? 'auto' : 'smooth' }));
  next.addEventListener('click', () => track.scrollBy({ left: step(), behavior: reduce ? 'auto' : 'smooth' }));
  track.addEventListener('scroll', syncArrows, { passive: true });
  addEventListener('resize', syncArrows);
  syncArrows();

  // Mobile: the step stage, the principles and the scan flags become swipe rows with dots
  RL.slider($('#stepStage'));
  RL.slider($('.hiw-principles'));
  RL.slider(track, { light: true });
})();
