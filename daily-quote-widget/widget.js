const M = Modifier, P = ColorProvider, { Normal, SemiBold, Bold } = FontWeight;
const K = { ground: P("#99EBAA", "#042F12"), ink: P("#04270F", "#E7F7E9"), soft: P("#225530", "#AAC4B0"), accent: P("#005725", "#86DF9A"), track: P("#7AC289", "#3D6148") };
const edge = ctx => (ctx.width < 150 || ctx.height < 130 ? 16 : 20);
const say = (text, size, weight, color, m = M, more) => Text(String(text), m, { fontSize: size, fontWeight: weight, color, letterSpacing: 0, maxLines: 1, overflow: TextOverflow.Ellipsis, ...(more?.maxLines > 1 && size < 20 ? { lineHeight: size * 1.3 } : {}), ...more });
// Dates, as they come with the guide.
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
const midnights = (now, n = 3) => Array.from({ length: n }, (_, i) => { const d = new Date(now); return { at: new Date(d.getFullYear(), d.getMonth(), d.getDate() + i + 1).getTime() + 1000, state: {} }; });

// One for each day, then they come round again.
const QUOTES = [
  ["Fortune favors the bold.", "Virgil"],
  ["The best way out is always through.", "Robert Frost"],
  ["Hope is the thing with feathers.", "Emily Dickinson"],
  ["Well done is better than well said.", "Benjamin Franklin"],
  ["Our life is what our thoughts make it.", "Marcus Aurelius"],
  ["No great thing is created suddenly.", "Epictetus"],
  ["What is done in love is done well.", "Vincent van Gogh"],
  ["To thine own self be true.", "William Shakespeare"],
  ["Forever is composed of nows.", "Emily Dickinson"],
  ["They can because they think they can.", "Virgil"],
  ["Character is destiny.", "Heraclitus"],
  ["Begin at once to live.", "Seneca"],
  ["To strive, to seek, to find, and not to yield.", "Alfred Tennyson"],
  ["Nothing will come of nothing.", "William Shakespeare"],
  ["There is no wealth but life.", "John Ruskin"],
  ["Lost time is never found again.", "Benjamin Franklin"],
  ["A thing of beauty is a joy for ever.", "John Keats"],
  ["The only way to have a friend is to be one.", "Ralph Waldo Emerson"],
  ["Well begun is half done.", "Aristotle"],
  ["Be not afraid of greatness.", "William Shakespeare"],
  ["To err is human; to forgive, divine.", "Alexander Pope"],
  ["While we wait for life, life passes.", "Seneca"],
  ["Dare to be wise.", "Horace"],
  ["Little strokes fell great oaks.", "Benjamin Franklin"],
  ["The unexamined life is not worth living.", "Socrates"],
  ["Knowledge is power.", "Francis Bacon"],
  ["Self-trust is the first secret of success.", "Ralph Waldo Emerson"],
  ["Hope springs eternal in the human breast.", "Alexander Pope"],
  ["Seize the day.", "Horace"],
  ["No man is an island.", "John Donne"],
  ["Art is long, life is short.", "Hippocrates"],
];
const quoteOf = day => QUOTES[((day % QUOTES.length) + QUOTES.length) % QUOTES.length];

// The opening quotation mark: 2 flat forms, h high.
const MARK = "M0 20C0 10 6 3 16 0L18 5C13 7 10.5 8.5 10 10A10 10 0 1 1 0 20Z";
const markW = h => h * 46 / 30;
const mark = h => Canvas(M.size(markW(h), h).semantics({ contentDescription: "Quote" }), { viewport: [46, 30] }, d => { d.drawPath({ path: Path(MARK), color: K.accent }); d.translate(26, 0, () => d.drawPath({ path: Path(MARK), color: K.accent })); });

// How many lines a text takes at a size, in a room, and the largest size at which it fits.
const wrap = (text, size, room) => { let n = 1, x = 0; for (const word of text.split(" ")) { const w = word.length * size * 0.58; if (x && x + size * 0.3 + w > room) { n++; x = w; } else x += (x ? size * 0.3 : 0) + w; } return n; };
const lineOf = size => size * (size < 20 ? 1.3 : 1.2);
const pick = (text, room, high, most, lines, fs) => {
  const long = Math.max(...text.split(" ").map(w => w.length));
  for (const s of [34, 28, 20, 17, 15, 13]) { const n = wrap(text, s * fs, room); if (s <= most && long * s * fs * 0.62 <= room && n <= lines && n * lineOf(s) * fs <= high) return [s, n]; }
  return [13, Math.max(1, Math.min(lines, Math.floor(high / (lineOf(13) * fs))))];
};

widget = {
  initialState: {}, refreshMinutes: 720,
  timeline(ctx) { return midnights(ctx.now); },   // the new quote at midnight
  render(ctx) {
    const W = ctx.width, H = ctx.height, f = ctx.size, E = edge(ctx), fs = ctx.fontScale, inner = W - 2 * E;
    const today = dayOf(ctx.now, ctx.timeZone), [q, who] = quoteOf(today);
    const root = (...parts) => Surface({ color: K.ground, contentColor: K.ink }, Column(M.fillMaxSize().padding(E), parts));
    const quote = (s, n, m = M) => say(q, s, Bold, K.ink, m, { maxLines: n });
    const author = (size, m = M) => say(who, size, SemiBold, K.accent, m, { maxLines: 2 });

    // wide, under 160 high: 1 row, the mark, then the quote over its author.
    if (f === "wide" && H < 160) {
      const mh = 28, room = inner - markW(mh) - 12, [s, n] = pick(q, room, H - 32 - 2 - 17 * fs, 20, 3, fs);
      return Surface({ color: K.ground, contentColor: K.ink }, Row(M.fillMaxSize().padding({ horizontal: E }), { verticalAlignment: Alignment.CenterVertically, horizontalArrangement: Arrangement.spacedBy(12) },
        mark(mh), Column(M.weight(1), { verticalArrangement: Arrangement.spacedBy(2) }, quote(s, n), say(who, 13, SemiBold, K.accent))));
    }
    // wide: the mark large at the start with the date under it, the quote beside it, the author at the foot.
    if (f === "wide") {
      const mh = Math.max(40, Math.min(72, Math.round(H * 0.3))), side = Math.max(markW(mh), 52 * fs), room = inner - side - 16, sec = room >= 200 ? 15 : 13;
      const [s, n] = pick(q, room, H - 2 * E - 8 - lineOf(sec) * fs * wrap(who, sec * fs, room), 34, 5, fs);
      return root(Row(M.fillMaxSize(), { horizontalArrangement: Arrangement.spacedBy(16) },
        Column(M.width(side).fillMaxHeight(), mark(mh), Spacer(M.weight(1)), say(sayDay(today, ctx.locale, { month: "short", day: "numeric" }), 13, Normal, K.soft)),
        Column(M.weight(1).fillMaxHeight(), quote(s, n), Spacer(M.weight(1)), author(sec))));
    }
    const SHORT = { "Emily Dickinson": "Dickinson", "Benjamin Franklin": "Franklin", "Marcus Aurelius": "Aurelius", "Vincent van Gogh": "Van Gogh", "William Shakespeare": "Shakespeare", "Alfred Tennyson": "Tennyson", "Ralph Waldo Emerson": "Emerson", "Alexander Pope": "Pope", "Francis Bacon": "Bacon" };
    const narrow = inner < 150, name = n => (narrow ? SHORT[n] ?? n : n), when = sayDay(today, ctx.locale, inner < 130 ? { month: "short", day: "numeric" } : undefined);
    const head = (mh, size) => Row(M.fillMaxWidth(), { verticalAlignment: Alignment.CenterVertically }, mark(mh), Spacer(M.width(8)), say(when, size, Normal, K.soft));
    // small: the mark and the date, the quote, the author at the foot.
    if (f === "small") {
      const stack = inner < 120 && H >= 200, mh = H >= 180 ? 36 : 29, top = stack ? lineOf(13) * fs + 6 + mh : Math.max(mh, 17 * fs);
      const [s, n] = pick(q, inner, H - 2 * E - top - 8 - 4 - lineOf(13) * fs, 28, 5, fs);
      return root(stack ? [say(when, 13, Normal, K.soft), Spacer(M.height(6)), mark(mh)] : head(inner < 120 ? 29 : mh, 13), Spacer(M.height(8)), quote(s, n), Spacer(M.weight(1)), say(name(who), 13, SemiBold, K.accent));
    }
    // tall and large: the mark and the date, the quote, its author, then the quotes of the days before as rows.
    const roomy = inner >= 200, sec = roomy ? 15 : 13, big = f === "large", mh = big ? (H >= 480 ? Math.round(Math.min(84, (inner - 110 * fs) / 1.6)) : 40) : 24, cols = inner >= 280, least = big ? 4 : 3;
    const lines = narrow ? 3 : 2, pitch = (cols ? 34 + 10 : lines * 17 + 4 + 17 + 8) * fs, whoH = lineOf(sec) * fs, top = Math.max(mh, lineOf(sec) * fs);
    const [s, n] = pick(q, inner, Math.min(H * 0.3, H - 2 * E - least * pitch - top - 12 - 6 - whoH - 12), big ? 34 : 28, 4, fs);
    const k = Math.floor((H - 2 * E - top - 12 - n * lineOf(s) * fs - 6 - whoH - 12) / pitch);
    if (k >= least && wrap(q, s * fs, inner) <= n) {
      const days = Array.from({ length: 30 }, (_, j) => today - 1 - j);
      const row = day => { const [text, by] = quoteOf(day); return Column(M.fillMaxWidth().fillParentMaxHeight(1 / k), HorizontalDivider({ thickness: 1, color: K.track }),
        cols ? Row(M.weight(1).fillMaxWidth(), { verticalAlignment: Alignment.CenterVertically, horizontalArrangement: Arrangement.spacedBy(12) }, say(text, 13, SemiBold, K.ink, M.weight(1), { maxLines: 2 }), say(by, 13, Normal, K.soft, M.width(120), { maxLines: 2, textAlign: TextAlign.End }))
          : Column(M.weight(1).fillMaxWidth(), { verticalArrangement: Arrangement.spacedBy(4, Alignment.CenterVertically) }, say(text, 13, SemiBold, K.ink, M, { maxLines: lines }), say(name(by), 13, Normal, K.soft))); };
      return root(
        big ? Row(M.fillMaxWidth(), mark(mh), Spacer(M.weight(1)), say(when, 15, Normal, K.soft)) : head(mh, sec),
        Spacer(M.height(12)), quote(s, n), Spacer(M.height(6)), say(name(who), sec, SemiBold, K.accent), Spacer(M.height(12)),
        LazyColumn(M.weight(1), items(days, { key: day => day }, row)));
    }
    // No room for 3 rows: the date, the mark large, the quote as large as it fits, the author at the foot.
    const mhB = Math.round(Math.max(24, Math.min(84, inner / 1.6, H * 0.22))), whoB = lineOf(sec) * fs * wrap(who, sec * fs, inner);
    const [sB, nB] = pick(q, inner, H - 2 * E - lineOf(sec) * fs - 8 - mhB - 12 - 8 - whoB, big ? 34 : 28, 7, fs);
    return root(say(when, sec, Normal, K.soft), Spacer(M.height(8)), mark(mhB), Spacer(M.height(12)), quote(sB, nB), Spacer(M.weight(1)), author(sec));
  },
};
