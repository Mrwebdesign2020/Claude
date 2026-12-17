// Runbook page: tickable checklist (saved in localStorage), simulated PDF download,
// and the hero widget finishing its last step once it scrolls into view.
(() => {
  const { $, $$, toast } = window.RL;
  const KEY = 'rl-runbook-checks';

  // Checklist
  const boxes = $$('.rb-item input');
  let saved = [];
  try { saved = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { saved = []; }
  boxes.forEach((b, i) => { b.checked = !!saved[i]; });

  const update = () => {
    $$('.rb-group').forEach((g) => {
      const items = $$('.rb-item input', g);
      const done = items.filter((i) => i.checked).length;
      const c = $('.rb-count', g);
      c.textContent = `${done} / ${items.length}`;
      c.classList.toggle('is-shown', done > 0);
    });
    try { localStorage.setItem(KEY, JSON.stringify(boxes.map((b) => b.checked))); } catch (e) { /* ignore */ }
  };
  boxes.forEach((b) => b.addEventListener('change', () => {
    update();
    if (boxes.every((x) => x.checked)) toast('Every step ticked. Enjoy the go-live.');
  }));
  update();

  // PDF download (simulated)
  const form = $('#pdfForm');
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const email = form.elements.email;
    const v = email.value.trim();
    if (v && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) {
      email.classList.add('is-invalid');
      email.focus();
      toast('That email does not look right. Leave it empty to skip updates.');
      return;
    }
    email.classList.remove('is-invalid');
    const btn = $('.rb-download__btn', form);
    const label = $('span', btn);
    btn.classList.add('is-busy');
    label.textContent = 'Preparing the PDF…';
    setTimeout(() => {
      btn.classList.remove('is-busy');
      label.textContent = 'Download again';
      toast(v ? `Runbook PDF downloaded. Updates go to ${v}.` : 'Runbook PDF downloaded (simulated).');
    }, 900);
  });
  form.elements.email.addEventListener('input', (e) => e.target.classList.remove('is-invalid'));

  // Hero widget: the running final check completes once seen
  const widget = $('#goliveWidget');
  const last = $('#goliveLast');
  const io = new IntersectionObserver((entries) => {
    if (!entries[0].isIntersecting) return;
    io.disconnect();
    setTimeout(() => {
      $('img', last).src = window.RL_ASSETS+'agencies-check.svg';
      const [name, state] = $$('p', last);
      name.classList.remove('slate');
      state.textContent = '23:26';
      state.classList.replace('green', 'slate');
      last.classList.remove('is-running');
      last.classList.add('is-done');
      $('#goliveCount').textContent = '5 of 5';
    }, 2600);
  }, { threshold: 0.6 });
  io.observe(widget);
})();
