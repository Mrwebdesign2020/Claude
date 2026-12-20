// Today's to-dos from the 13-week reset plan (21 Dec 2026 - 21 Mar 2027), Ramadan about 8 Feb - 9 Mar 2027.
const FULL = { maxWidth: "infinity", maxHeight: "infinity" };
const system = ({ ground = { light: "#FFFFFF", dark: "#1F1F1F" }, well = { light: "#F4F4F4", dark: "#2C2C2C" }, ink = { light: "#1A1A1A", dark: "#EFEFEF" }, gray = { light: "#1A1A1AB3", dark: "#EFEFEFB3" }, accent = ink, muted = { light: "#1A1A1A9E", dark: "#EFEFEF8C" } } = {}) => {
  const t = (s, font, weight, o = {}) => Text(String(s), { font, weight, color: ink, lineLimit: 1, ...o }), pill = (label, color, { icon, font = 15, ...o }) => HStack({ spacing: 6, clip: "capsule", ...o }, icon ? Icon(icon, { font: 17, weight: "semibold", color }) : null, t(label, font, "semibold", { color, padding: { trailing: icon ? 4 : 0 } }));
  return { ground, well, ink, gray, accent, muted, t, second: (s, font = 15, o = {}) => t(s, font, "regular", { color: gray, ...o }),
    main: (label, action, args, o) => Button({ action, args, hidden: o?.hidden }, pill(label, ground, { height: 40, padding: { horizontal: 16 }, background: ink, ...o, hidden: undefined })),
    quiet: (label, action, args, o) => Button({ action, args, hidden: o?.hidden }, pill(label, ink, { height: 32, padding: { horizontal: 12 }, border: { color: { color: ink, opacity: 0.2 }, width: 1 }, ...o, hidden: undefined })),
    round: (icon, label, action, args, o) => Button({ action, args, hidden: o?.hidden }, Icon(icon, { label, font: 17, color: gray, width: 32, height: 32, ...o, hidden: undefined })),
    tile: (name, o = {}) => Icon(name, { font: 20, color: accent, width: 36, height: 36, background: well, cornerRadius: 12, ...o }),
    hero: (label, value, font = 34, o = {}) => VStack({ align: "leading", spacing: 2 }, t(label, 15, "regular", { color: gray }), t(value, font, "bold", { contentTransition: "numericText", accentable: true, ...o })),
    pair: (title, line, font = 15, o = {}) => VStack({ align: "leading", spacing: font > 13 ? 6 : 4, maxWidth: "infinity", frameAlign: "leading" }, t(title, font, "semibold", o), line ? t(line, font, "regular", { color: gray, ...o }) : null),
    chip: (value, font = 15, o = {}) => t(value, font, "bold", { color: ground, background: accent, cornerRadius: 10, height: 36, padding: { horizontal: 8 }, ...o }),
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
const partsOf = day => { const d = new Date(day * DAY); return { year: d.getUTCFullYear(), month: d.getUTCMonth() + 1, n: d.getUTCDate(), weekday: d.getUTCDay() }; };
const sayDay = (day, locale, options = { weekday: "short", month: "short", day: "numeric" }) => formatOf(locale, { ...options, timeZone: "UTC" }).format(new Date(day * DAY));
const daysFrom = (first, n) => Array.from({ length: n }, (_, i) => first + i);
const midnights = (now, n = 3) => Array.from({ length: n }, (_, i) => { const d = new Date(now); return { at: new Date(d.getFullYear(), d.getMonth(), d.getDate() + i + 1).getTime() + 1000, state: {} }; });
const weekOf = (day, firstWeekday = 0) => daysFrom(day - (partsOf(day).weekday - firstWeekday + 7) % 7, 7);

const START = dayAt(2026, 12, 21), END = dayAt(2027, 3, 21), R0 = dayAt(2027, 2, 8), R1 = dayAt(2027, 3, 9);
const DINNER = ["Dinner from the plan", "Chicken wrap", "Gnocchi with turkey", "Hot honey beef bowl", "Salmon traybake", "Plaatpizza, ½ sheet", "Dinner from the plan"];
const GYM = { 1: ["Workout A", "After office, 45 min"], 3: ["Workout B", "Home day, 60 min"], 5: ["Workout C", "Home day, 60 min"] };

// The goal weight of a day: a straight line from 96.9 kg on 21 Dec to 85 kg on 21 Mar.
const W0 = 96.9, W1 = 85;
const goal = day => (W0 - (W0 - W1) * Math.min(Math.max(day - START, 0), END - START) / (END - START)).toFixed(1);

// The to-dos of 1 day, worked out from the weekday and the phase of the plan.
const plan = day => {
  const wd = partsOf(day).weekday, ram = day >= R0 && day <= R1, work = wd >= 1 && wd <= 5, out = [];
  const add = (id, title, meta, short) => out.push({ id, title, meta, short });
  if (ram) add("suhoor", "Suhoor", "Oats, 2 eggs, water");
  add("weigh", "Weigh in", ram ? "Goal " + goal(day) + " kg · suhoor" : "Goal today: " + goal(day) + " kg");
  if (work) add("deep", "Deep work, 60 min", ram ? "After suhoor" : "Before work", "Deep work");
  if (wd === 6) add("deep", "Deep work, 3 hours", "Saturday morning", "Deep work");
  if (GYM[wd]) add("gym", GYM[wd][0], ram ? "After iftar, lighter" : GYM[wd][1]);
  if (work) add("walk", "Lunch walk, 30 min", ram ? "Easy pace" : "About 3,000 steps", "Lunch walk");
  if (wd === 6) add("walk", "Long walk or bike", "45 to 60 min", "Long walk");
  if (wd !== 0) add("out", "5 outreach messages", "Toward €10k MRR", "Outreach");
  if (wd === 0) { add("prep", "Meal prep", "Oats and lunch boxes"); add("review", "Sunday review", "Weight, MRR, top 3", "Review"); }
  add("dinner", ram ? "Iftar and dinner" : DINNER[wd], ram ? DINNER[wd] : "About 600 kcal", ram ? "Iftar" : "Dinner");
  return out;
};
const kindOf = day => { const wd = partsOf(day).weekday; return GYM[wd] ? ["barbell", "Gym"] : wd === 0 ? ["bed", "Rest"] : ["person-simple-walk", "Walk"]; };

const C = { ground: { light: "#F3D350", dark: "#2F2601" }, well: { light: "#E6C103", dark: "#403400" }, ink: { light: "#261F01", dark: "#F7F2DF" }, gray: { light: "#261F01BF", dark: "#F7F2DFB8" }, accent: { light: "#564700", dark: "#E2C65B" }, muted: { light: "#261F01B8", dark: "#F7F2DF9E" } };
const { t, second, main, round, root: sys } = system(C);
const base = { ...sys, design: "rounded" };
const LEFT = { maxWidth: "infinity", frameAlign: "leading" }, WIDE = { maxWidth: "infinity", margin: { horizontal: -4, bottom: -4 } };

const view = ctx => {
  const day = dayOf(ctx.now, ctx.timeZone), items = plan(day), got = ctx.state.log?.[day] ?? [];
  const done = items.filter(i => got.includes(i.id)).length, left = items.length - done, week = Math.floor((day - START) / 7) + 1, ram = day >= R0 && day <= R1;
  const when = day < START ? "Starts 21 Dec" : day > END ? "Plan complete" : (ram ? "Ramadan · " : "") + "Week " + week + " of 13";
  const short = day < START ? "Starts 21 Dec" : day > END ? "Plan complete" : ram ? "Ramadan, week " + week : "Week " + week + " of 13";
  return { day, items, got, done, left, when, short, label: sayDay(day, "en-GB", { weekday: "short", day: "numeric", month: "short" }) };
};

widget = {
  layout: 2,
  initialState: { log: {} },
  refreshMinutes: 720,
  timeline(ctx) { return midnights(ctx.now); },
  actions: {
    toggle(ctx, a) {
      const day = dayOf(ctx.now, ctx.timeZone), log = { ...(ctx.state.log ?? {}) }, g = log[day] ?? [];
      log[day] = g.includes(a.id) ? g.filter(i => i !== a.id) : [...g, a.id];
      for (const k of Object.keys(log)) if (+k < day - 14) delete log[k];
      ctx.state.log = log;
    },
    reset(ctx) { const day = dayOf(ctx.now, ctx.timeZone); ctx.state.log = { ...(ctx.state.log ?? {}), [day]: [] }; },
  },
  render(ctx) {
    const v = view(ctx), f = ctx.family, H = ctx.height, n = v.items.length;
    const root = { ...base, align: "leading", spacing: 0 };
    const tick = (on, title) => Icon(on ? "check-circle" : "circle", { style: on ? "fill" : "regular", label: (on ? "Done, " : "Not done, ") + title, font: 20, color: on ? C.accent : { color: C.ink, opacity: 0.6 } });
    const row = h => it => { const on = v.got.includes(it.id);
      return Button({ action: "toggle", args: { id: it.id } }, HStack({ spacing: 12, height: h, maxWidth: "infinity" },
        VStack({ align: "leading", spacing: 4, ...LEFT }, t(it.title, 13, "semibold", { color: on ? C.muted : C.ink, ...LEFT }), second(it.meta, 13, { color: on ? C.muted : C.gray, ...LEFT })),
        tick(on, it.title))); };
    // The rows fill the room: up to `fit` a page, at most 56 tall.
    const list = room => { const all = n * 36 <= room, k = all ? n : Math.floor((room - 24) / 40); return List({ id: "todo", spacing: 0 }, v.items.map(row(Math.floor(all ? Math.min(56, room / n) : (room - 24) / k)))); };
    const clear = round("arrow-counter-clockwise", "Clear today's ticks", "reset", undefined, { hidden: !v.done, frameAlign: "topTrailing" });
    // The ticket's tear line: the perforation between the order head and its lines.
    const tear = VStack({ padding: { vertical: 8 }, maxWidth: "infinity" }, Path({ d: [["M", 0, 0.5], ["L", 1, 0.5]], stroke: { color: C.ink, opacity: 0.35 }, lineWidth: 2, dash: [2, 5], lineCap: "round", height: 4, maxWidth: "infinity" }));
    const head = font => HStack({ align: "top", spacing: 8, maxWidth: "infinity" },
      VStack({ align: "leading", spacing: 2, ...LEFT }, second(v.label, 15), t(v.left ? v.left + " to do" : "All done", font, "bold", { contentTransition: "numericText", accentable: true }), second(v.when, 15)),
      VStack({ margin: { top: -4, trailing: -4 } }, clear));
    const strip = h => HStack({ spacing: 6, height: h, maxWidth: "infinity" }, daysFrom(weekOf(v.day, 1)[0], 7).map(d => { const [icon, word] = kindOf(d), now = d === v.day;
      return VStack({ spacing: 4, maxWidth: "infinity", height: h, background: now ? C.well : undefined, cornerRadius: 12 },
        t(sayDay(d, "en-GB", { weekday: "short" }), 13, now ? "bold" : "regular", { color: now ? C.ink : C.gray }),
        Icon(icon, { font: 17, color: now ? C.accent : C.gray, style: now ? "fill" : "regular", label: word }),
        t(word, 13, "regular", { color: now ? C.ink : C.gray })); }));
    const week = VStack({ align: "leading", spacing: 8 }, t("This week", 15, "semibold"), strip(76));
    if (f === "small") { const next = v.items.find(i => !v.got.includes(i.id));
      return VStack(root, second(v.label, 15), t(v.left ? v.left + " to do" : "Done", 28, "bold", { contentTransition: "numericText", accentable: true, minScale: 0.8 }), second(v.short, 13, { minScale: 0.9 }), Spacer({ minLength: 0 }),
        next ? Button({ action: "toggle", args: { id: next.id } }, HStack({ spacing: 8, height: 40, maxWidth: "infinity" }, tick(false, next.title), VStack({ align: "leading", spacing: 0, ...LEFT }, second("Next", 13), t(next.short ?? next.title, 13, "semibold", LEFT))))
          : main("Clear ticks", "reset", undefined, { font: 13, ...WIDE })); }
    if (f === "medium") return HStack({ ...root, align: "top", spacing: 16 },
      VStack({ align: "leading", spacing: 2, width: 100, maxHeight: "infinity" }, second(v.label, 15), t(v.left ? String(v.left) : "Done", 34, "bold", { contentTransition: "numericText", accentable: true, minScale: 0.8 }), second(v.left ? "to do today" : "all ticked", 15), Spacer({ minLength: 0 }), VStack({ margin: { leading: -4, bottom: -4 } }, round("arrow-counter-clockwise", "Clear today's ticks", "reset", undefined, { hidden: !v.done }))),
      VStack({ ...FULL, margin: { vertical: -4 } }, List({ id: "todo", spacing: 0 }, Header({ height: 32 }, t("Today", 15, "semibold", LEFT)), v.items.map(row((H - 68) / 2)))));
    if (f === "large") return VStack(root, head(34), tear, list(H - 40 - 80 - 20));
    if (f === "extraWide") return HStack({ ...root, align: "top", spacing: 32 },
      VStack({ align: "leading", spacing: 0, ...FULL }, head(34), tear, Spacer({ minLength: 0 }), week),
      VStack({ ...FULL }, list(H - 40)));
    return VStack(root, head(48), tear, list(H - 40 - 98 - 20 - 120), VStack({ padding: { top: 16 } }, week));
  },
  extraWide: ctx => widget.render(ctx),
  lockScreen: {
    circular: ctx => { const v = view(ctx); return Gauge({ value: v.done, min: 0, max: Math.max(v.items.length, 1), valueLabel: String(v.left), label: "To do", style: "circularCapacity" }); },
    rectangular: ctx => { const v = view(ctx), next = v.items.find(i => !v.got.includes(i.id));
      return VStack({ align: "leading", spacing: 0, maxWidth: "infinity", frameAlign: "leading" },
        Text(v.left ? "Today · " + v.left + " to do" : "Today · all done", { font: 15, weight: "semibold", lineLimit: 1, minScale: 0.6 }),
        Text(next ? next.title : "Enjoy your evening", { font: 15, lineLimit: 1, minScale: 0.6 }),
        Progress({ value: v.done, total: Math.max(v.items.length, 1) })); },
    inline: ctx => { const v = view(ctx); return Text(v.left ? v.left + " to-dos left today" : "All to-dos done"); },
  },
};
