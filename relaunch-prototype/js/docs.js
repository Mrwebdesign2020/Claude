// Docs index: live search over the doc list, ⌘K to focus, section nav that follows the scroll.
(() => {
  const { $, $$ } = window.RL;
  const input = $('#docsSearch');
  const groups = $$('.docs-group');
  const links = $$('.docs-sections__link');
  const empty = $('#docsEmpty');

  // Keep the original text so highlights can be reset
  $$('.doc-row').forEach((row) => {
    $$('h3, p', row).forEach((el) => { el.dataset.text = el.textContent; });
  });

  const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const mark = (text, q) => {
    if (!q) return esc(text);
    const i = text.toLowerCase().indexOf(q);
    if (i < 0) return esc(text);
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  };

  const filter = () => {
    const q = input.value.trim().toLowerCase();
    let total = 0;
    groups.forEach((g) => {
      let n = 0;
      $$('.doc-row', g).forEach((row) => {
        const fields = $$('h3, p', row);
        const hit = !q || fields.some((el) => el.dataset.text.toLowerCase().includes(q));
        row.hidden = !hit;
        fields.forEach((el) => { el.innerHTML = mark(el.dataset.text, hit ? q : ''); });
        if (hit) n++;
      });
      g.hidden = n === 0;
      const link = links.find((a) => a.getAttribute('href') === '#' + g.id);
      if (link) link.classList.toggle('is-empty', n === 0);
      total += n;
    });
    empty.hidden = total > 0;
    $('#docsQuery').textContent = input.value.trim();
    updateActive();
  };

  input.addEventListener('input', filter);
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { input.value = ''; filter(); input.blur(); }
    if (e.key === 'Enter') {
      const first = $$('.doc-row').find((r) => !r.hidden);
      if (first) first.click();
    }
  });
  $('#docsClear').addEventListener('click', () => { input.value = ''; filter(); input.focus(); });

  // ⌘K / Ctrl+K / "/" focus the search
  document.addEventListener('keydown', (e) => {
    const typing = /INPUT|TEXTAREA/.test(document.activeElement.tagName);
    if (((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') || (e.key === '/' && !typing)) {
      e.preventDefault();
      input.focus();
      input.select();
    }
  });

  // Section nav: highlight the group in view
  function updateActive() {
    const visible = groups.filter((g) => !g.hidden);
    let current = visible[0];
    visible.forEach((g) => { if (g.getBoundingClientRect().top < 220) current = g; });
    links.forEach((a) => a.classList.toggle('is-active', !!current && a.getAttribute('href') === '#' + current.id));
  }
  window.addEventListener('scroll', updateActive, { passive: true });
  updateActive();
})();
