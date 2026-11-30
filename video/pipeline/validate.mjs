// Mechanical checks on a script before anything is rendered.
// (Content checks — tone, facts, brand rules — are done by the script-reviewer agent.)

const FORBIDDEN = ['unieke uitstraling', 'state-of-the-art', 'ontzorgen', 'full-service', 'synergie', 'baanbrekend', 'game changer', 'leads'];
const MAX_TITLE = 36;

const emphasisCount = (h) => (h.match(/\*[^*]+\*/g) || []).length;

export function validate(s) {
  const p = [];
  const need = (cond, msg) => cond || p.push(msg);

  need(/^[a-z0-9-]+$/.test(s.id || ''), 'id must be lowercase letters, digits and dashes');
  need(s.template === 'website-roast', 'template must be "website-roast"');
  need(s.site?.url, 'site.url is required');
  need(s.site?.label, 'site.label is required');
  need(Array.isArray(s.mistakes) && s.mistakes.length >= 1 && s.mistakes.length <= 4, 'mistakes: 1 to 4 items');

  for (const [name, h] of [['hook', s.hook?.headline], ['verdict', s.verdict?.headline], ['cta', s.cta?.headline]]) {
    need(h, `${name}.headline is required`);
    if (h) need(emphasisCount(h) === 1, `${name}.headline needs exactly one *emphasis* word (has ${emphasisCount(h)})`);
  }
  for (const [i, m] of (s.mistakes || []).entries()) {
    need(m.title && m.title.length <= MAX_TITLE, `mistake ${i + 1}: title required, max ${MAX_TITLE} chars`);
    need(m.voice, `mistake ${i + 1}: voice is required`);
    need(m.selector || m.box, `mistake ${i + 1}: needs a selector or a box`);
  }
  for (const k of ['hook', 'verdict', 'cta']) need(s[k]?.voice, `${k}.voice is required`);
  need(s.caption, 'caption is required');

  const all = JSON.stringify(s).toLowerCase();
  for (const w of FORBIDDEN) if (all.includes(w)) p.push(`forbidden word: "${w}" (see CLAUDE.md)`);
  if (/\bu\b|\buw\b/.test([s.hook?.voice, s.verdict?.voice, s.cta?.voice, s.caption].join(' ').toLowerCase())) {
    p.push('use je/jij, not u/uw (in hook, verdict, cta or caption)');
  }
  const words = [s.hook, ...(s.mistakes || []), s.verdict, s.cta].map((x) => x?.voice || '').join(' ').split(/\s+/).length;
  if (words > 160) p.push(`voice-over is ${words} words (~${Math.round(words / 2.6)}s); keep it under 160 words (~60s)`);
  return p;
}
