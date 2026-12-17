// Sign in: validate and simulate a sign-in. There is no app behind this prototype, so it ends with a confirmation.
(() => {
  const { $, toast } = window.RL;
  const F = window.RLForms;
  const form = $('#signinForm');
  F.liveClear(form);

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    $('#signinOk').hidden = true;
    const ok = F.validate(form, {
      email: F.email,
      password: (v) => (v ? '' : 'Please enter your password.'),
    });
    if (!ok) return;
    const btn = $('button[type=submit]', form);
    btn.disabled = true;
    btn.firstChild.textContent = 'Signing in… ';
    setTimeout(() => {
      btn.disabled = false;
      btn.firstChild.textContent = 'Sign in ';
      $('#signinOkText').textContent = `Signed in as ${form.elements.email.value.trim()}. The app isn't part of this prototype.`;
      $('#signinOk').hidden = false;
      toast('Signed in (prototype)');
    }, 700);
  });
})();
