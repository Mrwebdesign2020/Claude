// Start a free scan: step 1 Account → step 2 Connect → step 3 Scan. Everything is simulated in the browser.
(() => {
  const { $, $$, toast } = window.RL;
  const F = window.RLForms;
  const KEY = 'rl_live_7Hq2xN4cTp9WmA2kV8sLqE6yRb3JdZ0u';
  let step = 1;
  // Titles' <br> is hidden on mobile (scan.css); a space before it keeps the words apart
  $$('.auth__panel h1 br').forEach((br) => br.before(' '));

  const go = (n) => {
    step = n;
    $$('.chip').forEach((c) => {
      const s = +c.dataset.step;
      c.classList.toggle('is-active', s === n);
      c.classList.toggle('is-done', s < n);
    });
    $$('[data-panel]').forEach((p) => {
      const on = +p.dataset.panel === n;
      p.hidden = !on;
      p.classList.toggle('is-entering', on);
    });
    $$('[data-scene]').forEach((s) => {
      const on = +s.dataset.scene === n;
      s.hidden = !on;
      s.classList.toggle('is-entering', on);
    });
    document.title = ['Start a free scan', 'Connect the old store', 'Scanning'][n - 1] + ' · Relaunch';
    if (n === 3) runScan();
    // Mobile: the form side is stacked above the visual, so bring the new step's heading into view
    if (window.RL.mobile.matches) window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  // Step 1 · Account
  const form = $('#accountForm');
  F.liveClear(form);
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const ok = F.validate(form, {
      name: F.required('your name'),
      agency: F.required('your agency'),
      email: F.email,
      password: (v) => (!v ? 'Please choose a password.' : v.length < 12 ? `At least 12 characters (${v.length} so far).` : ''),
    });
    if (!ok) return;
    const btn = $('button[type=submit]', form);
    btn.disabled = true;
    btn.firstChild.textContent = 'Creating account… ';
    setTimeout(() => {
      btn.disabled = false;
      btn.firstChild.textContent = 'Create account ';
      toast(`Account created for ${form.elements.email.value.trim()}`);
      go(2);
    }, 600);
  });

  // Step 2 · Connect
  let waiting = null;
  const status = $('#connectStatus');
  const startWaiting = () => {
    if (waiting) return;
    waiting = setTimeout(() => {
      status.classList.add('is-connected');
      $('img', status).src = window.RL_ASSETS+'scan-check.svg';
      $('img', status).classList.remove('spin-slow');
      $('span', status).textContent = 'Connected · demolen.nl, read-only';
      $$('.connect-row').forEach((r) => r.classList.add('is-done'));
      $('#startScan').hidden = false;
      toast('The old store is connected');
    }, 3500);
  };

  $('#downloadBtn').addEventListener('click', () => {
    toast('Downloading relaunch.zip (prototype: no file)');
    startWaiting();
  });

  $('#copyKey').addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(KEY); } catch (_) { /* file:// or no permission: still confirm */ }
    $('#keyText').textContent = KEY;
    toast('Connection key copied');
    setTimeout(() => { $('#keyText').textContent = 'rl_live_7Hq2·····························'; }, 2000);
    startWaiting();
  });

  $('#startScan').addEventListener('click', () => go(3));

  // Step 3 · Scan: counts tick up, then the tier and price appear
  let scanned = false;
  const fmt = (n) => n.toLocaleString('en-US');
  function runScan() {
    if (scanned) return;
    scanned = true;
    const cells = $$('[data-count]');
    const labels = ['reading products…', 'reading variations…', 'reading customers…', 'reading orders…', 'checking scope…'];
    const dur = 3200;
    const t0 = performance.now();
    const tick = (t) => {
      const p = Math.min(1, (t - t0) / dur);
      cells.forEach((c, i) => {
        // each row fills in its own slice of the run, the total follows along
        const local = i < 4 ? Math.min(1, Math.max(0, p * 4 - i)) : p;
        c.textContent = fmt(Math.round(+c.dataset.count * local));
      });
      $('#scanBar').style.width = `${p * 100}%`;
      $('#scanStep').textContent = labels[Math.min(4, Math.floor(p * 5))];
      if (p < 1) return requestAnimationFrame(tick);
      done();
    };
    requestAnimationFrame(tick);
  }
  function done() {
    $('#tierText').textContent = 'Medium · up to 50,000';
    $('#priceText').textContent = '€349';
    $('.wprice', $('[data-scene="3"]')).classList.add('is-ready');
    $('#scopeText').textContent = 'out-of-scope data: none';
    $('#scopeStatus').hidden = false;
    $('#scanStep').textContent = 'scan complete · 21,370 records';
    $('#scanTitle').textContent = 'Your scan is ready';
    $('#scanLead').textContent = 'demolen.nl has 21,370 records. The relaunch costs one fixed price of €349, and the mapping and a full trial run are free.';
    $('#scanActions').hidden = false;
  }
})();
