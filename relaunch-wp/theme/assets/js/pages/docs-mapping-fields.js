// Docs article: TOC follows the scroll, code block copies, sidebar search filters the page list.
(() => {
  const { $, $$, toast } = window.RL;

  // On-page TOC highlight
  const tocLinks = $$('.toc__link');
  const heads = tocLinks.map((a) => $(a.getAttribute('href')));
  const update = () => {
    let current = heads[0];
    heads.forEach((h) => { if (h.getBoundingClientRect().top < window.innerHeight * 0.35) current = h; });
    // At the bottom of the page the last heading wins
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) current = heads[heads.length - 1];
    tocLinks.forEach((a, i) => a.classList.toggle('is-active', heads[i] === current));
  };
  window.addEventListener('scroll', update, { passive: true });
  update();

  // Copy buttons on code blocks
  $$('.code-block__copy').forEach((btn) => {
    btn.addEventListener('click', () => {
      const text = btn.dataset.copy;
      const fallback = () => {
        const ta = document.createElement('textarea');
        ta.value = text; document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); } catch (e) { /* ignore */ }
        ta.remove();
      };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).catch(fallback);
      else fallback();
      btn.textContent = 'Copied';
      btn.classList.add('is-done');
      toast('Command copied to the clipboard');
      clearTimeout(btn._t);
      btn._t = setTimeout(() => { btn.textContent = 'Copy'; btn.classList.remove('is-done'); }, 1800);
    });
  });

  // Sidebar search filters the page list
  const input = $('#navSearch');
  const groups = $$('.docs-nav__group');
  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    let total = 0;
    groups.forEach((g) => {
      let n = 0;
      $$('.docs-nav__link', g).forEach((a) => {
        const hit = !q || a.textContent.toLowerCase().includes(q);
        a.hidden = !hit;
        if (hit) n++;
      });
      g.hidden = n === 0;
      total += n;
    });
    $('#navNone').hidden = total > 0;
  });
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { input.value = ''; input.dispatchEvent(new Event('input')); input.blur(); }
  });
  document.addEventListener('keydown', (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); input.focus(); }
  });
})();

// Mobile: previous / next become a swipe row
window.RL.slider(document.querySelector('.pager'));
