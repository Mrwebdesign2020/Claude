// Relaunch prototype: tiny form validation helper shared by contact, scan and signin. Nothing is sent anywhere.
(() => {
  const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const URL_RE = /^(https?:\/\/)?[\w-]+(\.[\w-]+)+(\/\S*)?$/i;

  // rules: { fieldName: (value) => errorMessage | '' }
  const validate = (form, rules) => {
    let first = null;
    Object.entries(rules).forEach(([name, rule]) => {
      const input = form.elements[name];
      const field = input.closest('.field');
      const msg = rule(input.value.trim());
      field.classList.toggle('is-invalid', !!msg);
      const err = field.querySelector('.field__error');
      if (err) err.textContent = msg;
      if (msg && !first) first = input;
    });
    if (first) first.focus();
    return !first;
  };

  // Clear a field's error as soon as the visitor edits it
  const liveClear = (form) => form.addEventListener('input', (e) => {
    const field = e.target.closest('.field');
    if (field) field.classList.remove('is-invalid');
  });

  const required = (label) => (v) => (v ? '' : `Please enter ${label}.`);
  const email = (v) => (!v ? 'Please enter your email address.' : EMAIL.test(v) ? '' : 'That email address doesn’t look right.');
  const url = (v) => (!v || v === 'https://' || URL_RE.test(v) ? '' : 'That doesn’t look like a store URL.');

  window.RLForms = { validate, liveClear, required, email, url };
})();
