// Contact page: validate the form and show a simulated "message sent" state. Nothing is sent.
(() => {
  const { $, toast } = window.RL;
  const F = window.RLForms;
  const form = $('#contactForm');
  const sent = $('#contactSent');
  const topic = form.elements.topic;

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
    setTimeout(() => {
      const v = (n) => form.elements[n].value.trim();
      $('#contactSentText').textContent = `Thanks, ${v('name').split(' ')[0]}. We reply to ${v('email')} within a few working days.`;
      const store = v('store') && v('store') !== 'https://' ? v('store') : '—';
      $('#contactSummary').innerHTML =
        `<span>topic  <b>${esc(topic.options[topic.selectedIndex].text)}</b></span>` +
        `<span>agency <b>${esc(v('agency'))}</b></span>` +
        `<span>store  <b>${esc(store)}</b></span>`;
      form.hidden = true;
      sent.hidden = false;
      btn.disabled = false;
      btn.firstChild.textContent = 'Send message ';
      toast('Message sent (prototype: nothing was sent)');
    }, 700);
  });

  $('#contactAgain').addEventListener('click', () => {
    form.reset();
    topic.classList.add('is-placeholder');
    sent.hidden = true;
    form.hidden = false;
    form.elements.name.focus();
  });
})();
