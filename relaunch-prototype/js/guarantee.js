// Guarantee terms: section headings copy a link to that section (prototype addition).
(() => {
  const { $$, toast } = window.RL;
  $$('.gt-anchor').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    const hash = a.getAttribute('href');
    history.replaceState(null, '', hash);
    document.querySelector(hash).scrollIntoView({ behavior: 'smooth' });
    const url = location.href;
    const done = () => toast('Link to this section copied');
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(done, done);
    else done();
  }));
})();
