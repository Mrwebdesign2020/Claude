// Pilot page: validate the application form, send it (Fluent Forms on WordPress
// through RL.submit, simulated in the prototype) and show the confirmation.
(() => {
  const { $, $$, toast } = window.RL;
  const form = $('#pilotForm');
  const success = $('#pilotSuccess');
  if (!form) return;

  const emailOk = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
  const siteOk = (v) => /^(https?:\/\/)?[a-z0-9-]+(\.[a-z0-9-]+)+(\/.*)?$/i.test(v);
  const rules = {
    name: (v) => (v ? '' : 'Tell us your name.'),
    agency: (v) => (v ? '' : 'Which agency are you with?'),
    email: (v) => (!v ? 'We need an email to reply.' : emailOk(v) ? '' : 'That email does not look right.'),
    website: (v) => (!v ? 'Add your agency website.' : siteOk(v) ? '' : 'Use a domain like studio.nl.'),
  };

  const check = (input) => {
    const rule = rules[input.name];
    if (!rule) return true;
    const msg = rule(input.value.trim());
    const field = input.closest('.pl-field');
    field.classList.toggle('is-invalid', !!msg);
    $('.pl-err', field).textContent = msg;
    return !msg;
  };

  $$('input[name]', form).forEach((input) => {
    if (!rules[input.name]) return;
    input.addEventListener('blur', () => { if (input.value) check(input); });
    input.addEventListener('input', () => { if (input.closest('.pl-field').classList.contains('is-invalid')) check(input); });
  });
  $$('select', form).forEach((s) => s.addEventListener('change', () => s.classList.remove('is-default')));
  const agree = form.elements.agree;
  agree.addEventListener('change', () => agree.closest('.pl-check').classList.toggle('is-invalid', false));

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const inputs = Object.keys(rules).map((n) => form.elements[n]);
    const results = inputs.map(check);
    const agreed = agree.checked;
    agree.closest('.pl-check').classList.toggle('is-invalid', !agreed);
    const firstBad = inputs[results.indexOf(false)];
    if (firstBad) { firstBad.focus(); return; }
    if (!agreed) { toast('Please agree to the terms and the privacy policy.'); return; }

    const btn = $('.pl-submit', form);
    btn.classList.add('is-busy');
    btn.firstChild.textContent = 'Sending… ';
    const done = () => {
      btn.classList.remove('is-busy');
      btn.firstChild.textContent = 'Apply for the pilot ';
    };
    const send = window.RL.submit ? window.RL.submit(form) : new Promise((r) => setTimeout(() => r({ ok: true }), 900));
    send.then((res) => {
      done();
      if (!res.ok) {
        let first = null;
        Object.entries(res.errors || {}).forEach(([name, msg]) => {
          const el = form.elements[name];
          const field = el && el.closest('.pl-field');
          if (!field) return;
          field.classList.add('is-invalid');
          $('.pl-err', field).textContent = msg;
          first = first || el;
        });
        if (first) first.focus();
        else toast(res.message || (res.errors && res.errors.agree) || 'Something went wrong. Please try again.');
        return;
      }
      const f = form.elements;
      const rows = [
        ['Agency', f.agency.value.trim()],
        ['Email', f.email.value.trim()],
        ['Next relaunch', f.when.value],
        ['Store size', f.size.value],
      ];
      $('#pilotSummary').innerHTML = '';
      rows.forEach(([k, v]) => {
        const row = document.createElement('div');
        const a = document.createElement('span'); a.textContent = k;
        const b = document.createElement('span'); b.textContent = v;
        row.append(a, b);
        $('#pilotSummary').append(row);
      });
      $('#pilotSuccessText').textContent = `Thanks, ${f.name.value.trim().split(' ')[0]}. We reply to ${f.email.value.trim()} within a few working days to plan a short call.`;
      form.hidden = true;
      success.hidden = false;
      // Mobile: the confirmation is shorter than the form, so bring it into view
      if (window.RL.mobile.matches) $('#apply').scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    });
  });

  $('#pilotReset').addEventListener('click', () => {
    form.reset();
    $$('select', form).forEach((s) => s.classList.add('is-default'));
    success.hidden = true;
    form.hidden = false;
    form.elements.name.focus();
  });
})();

// Mobile: the "What happens next" cards become a swipe row
window.RL.slider(document.querySelector('.pl-next__cards'));
