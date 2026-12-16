// Prio tasks: the open tickets and projects of portaal.mrwebdesign.nl, highest priority first.
// A scheduled task reads the portal and publishes data.json; the widget reads that feed.
const FULL = { maxWidth: "infinity", maxHeight: "infinity" };
const system = ({ ground = { light: "#FFFFFF", dark: "#1F1F1F" }, well = { light: "#F4F4F4", dark: "#2C2C2C" }, ink = { light: "#1A1A1A", dark: "#EFEFEF" }, gray = { light: "#1A1A1AB3", dark: "#EFEFEFB3" }, accent = ink, muted = { light: "#1A1A1A9E", dark: "#EFEFEF8C" } } = {}) => {
  const t = (s, font, weight, o = {}) => Text(String(s), { font, weight, color: ink, lineLimit: 1, ...o });
  return { ground, well, ink, gray, accent, muted, t, second: (s, font = 15, o = {}) => t(s, font, "regular", { color: gray, ...o }),
    tile: (name, o = {}) => Icon(name, { font: 20, color: accent, width: 36, height: 36, background: well, cornerRadius: 12, ...o }),
    hero: (label, value, font = 34, o = {}) => VStack({ align: "leading", spacing: 2 }, t(label, 15, "regular", { color: gray }), t(value, font, "bold", { contentTransition: "numericText", accentable: true, ...o })),
    box: (o, ...kids) => VStack({ align: "leading", spacing: 6, padding: 12, background: well, cornerRadius: 16, ...o }, kids),
    root: { containerBackground: { linear: [ground, ground] }, tint: accent, color: ink, lineGap: 3, padding: 4, ...FULL } }; };
const DAY = 86400000;
const dayAt = (year, month, day) => Date.UTC(year, month - 1, day) / DAY;
const FORMATS = new Map(), formatOf = (locale, options) => { const key = locale + JSON.stringify(options); if (!FORMATS.has(key)) FORMATS.set(key, new Intl.DateTimeFormat(locale, options)); return FORMATS.get(key); };
const dayOf = (when, zone) => {
  if (typeof when === "string" && /^\d{4}-\d{2}-\d{2}([T ][\d:.]+)?$/.test(when)) return dayAt(+when.slice(0, 4), +when.slice(5, 7), +when.slice(8, 10));
  if (typeof when === "number" && Math.abs(when) < 1e7) return when;
  const date = new Date(typeof when === "number" && when >= 1e9 && when < 4e9 ? when * 1000 : when ?? NaN), p = {};
  if (isNaN(date)) return NaN;
  for (const { type, value } of formatOf("en-US", { timeZone: zone, year: "numeric", month: "numeric", day: "numeric" }).formatToParts(date)) p[type] = +value;
  return dayAt(p.year, p.month, p.day);
};
const sayDay = (day, locale, options = { weekday: "short", month: "short", day: "numeric" }) => formatOf(locale, { ...options, timeZone: "UTC" }).format(new Date(day * DAY));
const count = (n, one, many = one + "s") => n + " " + (+n === 1 ? one : many);
const midnights = (now, n = 3) => Array.from({ length: n }, (_, i) => { const d = new Date(now); return { at: new Date(d.getFullYear(), d.getMonth(), d.getDate() + i + 1).getTime() + 1000, state: {} }; });

const S = system({ ground: { light: "#FFFFFF", dark: "#15171C" }, well: { light: "#F2F4F7", dark: "#23262E" }, ink: { light: "#1A1C22", dark: "#EEF0F4" }, gray: { light: "#1A1C22B3", dark: "#EEF0F4B3" }, accent: { light: "#C4281C", dark: "#FF8A7A" } });
const { t, second, hero, tile, box, root } = S;
const RED = { light: "#C4281C", dark: "#FF8A7A" };
// The tag colors hold white letters in both modes.
const TAGS = { P1: "#C4281C", P2: "#B4500A", P3: "#1F5FC8", P4: "#5F6673" }, NONE = { light: "#8A909C", dark: "#4A505C" };
const LEFT = { maxWidth: "infinity", frameAlign: "leading" }, KEEP = 20, STALE = 2 * DAY;
const str = (v, n = 80) => (typeof v === "string" ? v.trim().slice(0, n) : "");
const safe = u => (/^https:\/\/portaal\.mrwebdesign\.nl\/team\/[a-z]+\/[A-Z]-\d{4,}$/.test(u) ? u : "");
const prioOf = v => (/^P[1-4]$/.test(v) ? v : "");

widget = {
  layout: 2,
  initialState: { items: [], waiting: 0, at: 0 },
  refreshMinutes: 720,
  async load(ctx) {
    const d = storage.get("data", null);
    if (!d || typeof d !== "object") return;
    const list = Array.isArray(d.items) ? d.items : [];
    ctx.state.items = list.filter(x => x && typeof x === "object" && str(x.title)).slice(0, KEEP)
      .map(x => ({ id: str(x.id, 12), title: str(x.title), client: str(x.client, 40), prio: prioOf(x.prio), due: str(x.due, 10), column: str(x.column, 24), url: safe(x.url) }));
    ctx.state.waiting = Number.isFinite(d.waiting) ? d.waiting : 0;
    ctx.state.at = Date.parse(d.at) || ctx.now;
  },
  timeline(ctx) { return midnights(ctx.now); },
  render(ctx) {
    const f = ctx.family, s = ctx.state, list = s.items, small = f === "small", medium = f === "medium", xl = f === "extraLarge", wide = f === "extraWide";
    const today = dayOf(ctx.now, ctx.timeZone), old = s.at && ctx.now - s.at > STALE;
    const urgent = list.filter(x => x.prio === "P1" || x.prio === "P2").length;
    if (!list.length) {
      const [big, note, icon] = !s.at ? ["Prio tasks", "Not synced", "flag"] : ["All clear", "No open tasks", "check-circle"];
      return VStack({ ...root, align: "leading", spacing: 2 }, tile(icon), Spacer(), hero(note, big, small ? 17 : 28));
    }
    const left = x => dayOf(x.due, ctx.timeZone) - today;
    const when = x => { const n = left(x); return isNaN(n) ? x.column || "No date" : n < 0 ? count(-n, "day") + " late" : !n ? "Today" : n === 1 ? "Tomorrow" : sayDay(today + n, ctx.locale, { month: "short", day: "numeric" }); };
    const size = 13;
    const tag = x => Text(x.prio || "–", { font: 13, weight: "bold", color: "#FFFFFF", width: 30, height: 22, background: TAGS[x.prio] || NONE, cornerRadius: 6, textAlign: "center", label: x.prio === "P1" ? "Priority 1" : x.prio === "P2" ? "Priority 2" : x.prio === "P3" ? "Priority 3" : x.prio === "P4" ? "Priority 4" : "No priority" });
    const due = x => second(when(x), size, { fixedSize: true, color: left(x) <= 0 ? RED : S.gray });
    const open = (x, kid) => (x.url && !small ? Link(x.url, { ...LEFT }, kid) : kid);
    const room = ctx.height - (wide ? 72 : small ? 68 : 64) - (xl ? 108 : 0), k = small ? 1 : medium ? 2 : xl ? 6 : 5;
    const h = Math.floor(room / k);
    const row = x => small
      ? VStack({ align: "leading", spacing: 2, height: h, ...LEFT }, HStack({ spacing: 8, ...LEFT }, tag(x), Spacer(), due(x)), t(x.title, 13, "semibold", { lineLimit: 3, ...LEFT }), Spacer({ minLength: 0 }), second(x.column || "Open", size, LEFT))
      : open(x, HStack({ spacing: 12, height: h, ...LEFT }, tag(x),
        VStack({ align: "leading", spacing: 4, ...LEFT }, t(x.title, size, "semibold", { lineLimit: 2, ...LEFT }), medium ? null : second(x.client || x.column, size, LEFT)), due(x)));
    const ago = count(Math.floor((ctx.now - s.at) / DAY), "day") + " old";
    const head = small ? (old ? ago : count(list.length, "task")) : old && medium ? count(list.length, "task") + " · " + ago : urgent ? count(urgent, "urgent task") + " · " + list.length + " open" : count(list.length, "open task");
    const ageLine = old && !small && !medium ?HStack({ spacing: 4 }, second("Updated", 13, { fixedSize: true }), Text({ date: s.at, style: "relative", font: 13, color: S.gray, lineLimit: 1 })) : null;
    const pages = List({ id: "tasks", spacing: 0, padding: { horizontal: 4 } }, Header({ height: 32 }, t(head, small || medium ? 15 : 17, "semibold", { minScale: 0.8, contentTransition: "numericText", accentable: true, ...LEFT })), list.map(row));
    const split = ["P1", "P2", "P3", "P4"].map(p => { const n = list.filter(x => x.prio === p).length;
      return box({ height: 88, cornerRadius: 10, ...LEFT }, t(p, 15, "regular", { color: S.gray }), t(String(n), 28, "bold", { color: n && p === "P1" ? RED : S.ink, contentTransition: "numericText" })); });
    if (wide) return HStack({ ...root, spacing: 32, align: "top" },
      VStack({ align: "leading", spacing: 16, ...FULL, frameAlign: "topLeading" }, hero("Urgent today", count(urgent, "task")), Grid({ spacing: 8 }, GridRow(split.slice(0, 2)), GridRow(split.slice(2))), ageLine, Spacer({ minLength: 0 })),
      VStack({ spacing: 0, ...FULL }, pages));
    return VStack({ ...root, padding: 0, spacing: 12 }, xl ? HStack({ spacing: 8, padding: { horizontal: 4, top: 4 } }, split) : null, ageLine ? VStack({ padding: { leading: 4 }, ...LEFT }, ageLine) : null, pages);
  },
  extraWide: ctx => widget.render(ctx),
  lockScreen: {
    circular: ctx => { const n = ctx.state.items.filter(x => x.prio === "P1" || x.prio === "P2").length;
      return VStack({ spacing: 0 }, Icon("flag", { font: 15, style: "fill", label: "Urgent tasks" }), Text(String(n), { font: 20, weight: "bold", lineLimit: 1, minScale: 0.6 })); },
    rectangular: ctx => { const x = ctx.state.items[0];
      return VStack({ align: "leading", spacing: 0, maxWidth: "infinity", frameAlign: "leading" },
        Text(x ? (x.prio || "Next") + " task" : "Prio tasks", { font: 15, weight: "semibold", lineLimit: 1 }),
        Text(x ? x.title : "No open tasks", { font: 15, lineLimit: 2 })); },
    inline: ctx => { const x = ctx.state.items[0]; return Text(x ? (x.prio ? x.prio + " " : "") + x.title : "No open tasks", { lineLimit: 1 }); },
  },
};
