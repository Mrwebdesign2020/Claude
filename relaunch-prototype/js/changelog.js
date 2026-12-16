// Changelog interactions (prototype additions, not in Figma):
// - clicking a NEW / IMPROVED / FIXED tag highlights that type across all versions (click again to clear)
// - clicking a version pill copies a link to that version
(() => {
  const { $, $$, toast } = window.RL;
  const list = $('#changelog');
  let active = null;

  const apply = () => {
    list.classList.toggle('is-filtered', !!active);
    $$('.cl-row', list).forEach((r) => r.classList.toggle('is-match', r.dataset.type === active));
    $$('.cl-entry', list).forEach((e) => e.classList.toggle('has-match', !!$(`.cl-row[data-type="${active}"]`, e)));
  };

  $$('.cl-tag', list).forEach((tag) => {
    tag.title = 'Show only this type of change';
    tag.addEventListener('click', () => {
      const type = tag.closest('.cl-row').dataset.type;
      active = active === type ? null : type;
      apply();
      const n = active ? $$(`.cl-row[data-type="${active}"]`, list).length : 0;
      toast(active ? `Showing ${n} ${tag.textContent.trim().toLowerCase()} change${n === 1 ? '' : 's'}` : 'Showing all changes');
    });
  });

  $$('.cl-version', list).forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    const hash = a.getAttribute('href');
    history.replaceState(null, '', hash);
    const done = () => toast(`Link to ${a.textContent.trim()} copied`);
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(location.href).then(done, done);
    else done();
  }));
})();
