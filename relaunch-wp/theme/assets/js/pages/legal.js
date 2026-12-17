// Legal page: one template for Terms, Privacy and the DPA. The URL hash (#terms, #privacy, #dpa) picks the document.
(() => {
  const { $, $$ } = window.RL;
  const DOCS = ['terms', 'privacy', 'dpa'];
  const title = $('#legalTitle');

  const show = (doc, animate) => {
    if (!DOCS.includes(doc)) doc = 'privacy'; // default, as designed
    $$('.l-doc').forEach((a) => {
      const on = a.id === doc;
      a.hidden = !on;
      a.classList.toggle('is-entering', on && animate);
    });
    $$('.l-tab').forEach((t) => {
      const on = t.dataset.doc === doc;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on);
    });
    const name = $('#' + doc).dataset.title;
    title.textContent = name;
    document.title = `${name} · Relaunch`;
  };

  // Tabs switch in place (no jump), and keep the hash so the URL can be shared
  $$('.l-tab').forEach((t) => t.addEventListener('click', (e) => {
    e.preventDefault();
    history.replaceState(null, '', '#' + t.dataset.doc);
    show(t.dataset.doc, true);
  }));

  // Footer links (legal.html#terms etc.) on this page, and back/forward
  window.addEventListener('hashchange', () => {
    show(location.hash.slice(1), true);
    window.scrollTo({ top: 0, behavior: 'instant' });
  });

  // Mobile (49:613): the DPA tab is labelled "DPA" to fit the row; the full name stays as its accessible name
  const dpaTab = $('.l-tab[data-doc="dpa"]');
  const dpaFull = dpaTab.textContent;
  dpaTab.setAttribute('aria-label', dpaFull);
  const label = () => { dpaTab.textContent = window.RL.mobile.matches ? 'DPA' : dpaFull; };
  window.RL.mobile.addEventListener('change', label);
  label();

  show(location.hash.slice(1), false);
  // Arriving with a hash: show the title and tabs, not the middle of the page
  if (DOCS.includes(location.hash.slice(1))) {
    window.addEventListener('load', () => window.scrollTo({ top: 0, behavior: 'instant' }));
  }
})();
