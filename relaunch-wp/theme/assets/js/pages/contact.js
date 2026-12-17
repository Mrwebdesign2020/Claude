// Contact page: validate the form, send it (Fluent Forms on WordPress through
// RL.submit; simulated in the prototype) and show the "message sent" state.
(() => {
  const { $, toast } = window.RL;
  const F = window.RLForms;
  const form = $('#contactForm');
  const sent = $('#contactSent');
  const topic = form.elements.topic;

  window.RL.slider($('.c-channels__grid'));
  F.liveClear(form);
  topic.addEventListener('change', () => topic.classList.remove('is-placeholder'));

  const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const ok = F.validate(form, {
      name: F.required('your name'),
      agency: F.required('your agency'),
      email: F.email,
      store: F.url,
      message: (v) => (!v ? 'Please tell us a little about the store.' : v.length < 10 ? 'A few more words, please.' : ''),
    });
    if (!ok) return;

    const btn = $('button[type=submit]', form);
    btn.disabled = true;
    btn.firstChild.textContent = 'Sending… ';
    // The URL field accepts "studio.nl"; send it as a full URL
    const storeEl = form.elements.store;
    const sv = storeEl.value.trim();
    storeEl.value = !sv || sv === 'https://' ? '' : /^https?:\/\//i.test(sv) ? sv : `https://${sv}`;
    const send = window.RL.submit ? window.RL.submit(form) : new Promise((r) => setTimeout(() => r({ ok: true, demo: true }), 700));
    send.then((res) => {
      btn.disabled = false;
      btn.firstChild.textContent = 'Send message ';
      if (!res.ok) {
        let first = null;
        Object.entries(res.errors || {}).forEach(([name, msg]) => {
          const input = form.elements[name];
          const field = input && input.closest('.field');
          if (!field) return;
          field.classList.add('is-invalid');
          const err = field.querySelector('.field__error');
          if (err) err.textContent = msg;
          first = first || input;
        });
        if (first) first.focus();
        else toast(res.message || 'Something went wrong. Please try again.');
        return;
      }
      const v = (n) => form.elements[n].value.trim();
      $('#contactSentText').textContent = `Thanks, ${v('name').split(' ')[0]}. We reply to ${v('email')} within a few working days.`;
      const store = v('store') && v('store') !== 'https://' ? v('store') : '—';
      $('#contactSummary').innerHTML =
        `<span>topic  <b>${esc(topic.options[topic.selectedIndex].text)}</b></span>` +
        `<span>agency <b>${esc(v('agency'))}</b></span>` +
        `<span>store  <b>${esc(store)}</b></span>`;
      form.hidden = true;
      sent.hidden = false;
      // Mobile: the long form collapses into the short confirmation, keep it in view
      if (window.RL.mobile.matches) $('#message').scrollIntoView({ block: 'start' });
      toast(res.demo ? 'Message sent (prototype: nothing was sent)' : 'Message sent');
    });
  });

  $('#contactAgain').addEventListener('click', () => {
    form.reset();
    topic.classList.add('is-placeholder');
    sent.hidden = true;
    form.hidden = false;
    form.elements.name.focus();
  });
})();
