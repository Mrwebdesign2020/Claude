// Report check: RLV-2026-0417 is the genuine sample; any other well-formed ID is "not found". Simulated, no lookup.
(() => {
  const { $ } = window.RL;
  window.RL.slider($('.k-states'));
  const form = $('#checkForm');
  const input = form.elements.id;
  const field = input.closest('.field');
  const genuine = $('#resultGenuine');
  const missing = $('#resultMissing');
  const SAMPLE = 'RLV-2026-0417';
  const WELL_FORMED = /^RLV-\d{4}-\d{4}$/;

  const show = (el) => {
    [genuine, missing].forEach((c) => { c.hidden = c !== el; c.classList.remove('is-entering'); });
    void el.offsetWidth; // restart the entry animation on repeat checks
    el.classList.add('is-entering');
  };

  input.addEventListener('input', () => field.classList.remove('is-invalid'));

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const id = input.value.trim().toUpperCase().replace(/\s+/g, '');
    if (!WELL_FORMED.test(id)) {
      field.classList.add('is-invalid');
      $('.field__error', field).textContent = id ? 'IDs look like RLV-2026-0417.' : 'Enter the report ID from the PDF.';
      input.focus();
      return;
    }
    input.value = id;
    const btn = $('button[type=submit]', form);
    btn.disabled = true;
    btn.textContent = 'Checking…';
    setTimeout(() => {
      btn.disabled = false;
      btn.textContent = 'Check';
      if (id === SAMPLE) show(genuine);
      else { $('#missingId').textContent = id; show(missing); }
    }, 500);
  });

  $('#trySample').addEventListener('click', () => { input.value = SAMPLE; form.requestSubmit(); });
})();
