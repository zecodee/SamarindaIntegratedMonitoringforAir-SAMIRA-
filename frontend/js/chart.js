import { svgEl, witaKey, parseTs, fmtShortDate, fmtLongDate, fmtMonthYear, fmtMonthShort, todayWITA, nf, easeOut, REDUCED } from './util.js';
import { aqi, TH } from './aq.js';

const pad = (n) => String(n).padStart(2, '0');
const HOUR = 3600e3, DAY = 86400e3;

/* ---------- Rentang kalender saat ini (WITA) ----------
   harian  = hari ini, 24 jam (rentang per jam)
   bulanan = bulan ini, tanggal 1 s.d. akhir bulan (rentang per hari)
   tahunan = tahun ini, Jan–Des (rentang per bulan) */
const nextMonth = (y, m) => parseTs(new Date(Date.UTC(y, m, 1)).toISOString().slice(0, 10));
export function view(period) {
  const today = todayWITA(), y = +today.slice(0, 4), mo = +today.slice(5, 7), ticks = [], td = parseTs(today);
  let t0, t1, title, badge;
  if (period === 'harian') {
    t0 = +td; t1 = t0 + DAY;
    for (let h = 0; h < 24; h++) ticks.push({ t: t0 + (h + 0.5) * HOUR, label: pad(h) });
    title = 'Hari ini, ' + fmtLongDate(td); badge = 'Hari ini · ' + fmtShortDate(td) + ' ' + y;
  } else if (period === 'bulanan') {
    t0 = +parseTs(today.slice(0, 8) + '01'); t1 = +nextMonth(y, mo);
    for (let d = 0; t0 + d * DAY < t1; d++) ticks.push({ t: t0 + (d + 0.5) * DAY, label: String(d + 1) });
    title = 'Bulan ini, ' + fmtMonthYear(td); badge = 'Bulan ini · ' + fmtMonthYear(td);
  } else {
    t0 = +parseTs(y + '-01-01'); t1 = +parseTs(y + 1 + '-01-01');
    for (let k = 0; k < 12; k++) { const a = +nextMonth(y, k), b = +nextMonth(y, k + 1); ticks.push({ t: (a + b) / 2, label: fmtMonthShort(new Date(a)) }); }
    title = 'Tahun ini, ' + y; badge = 'Tahun ' + y;
  }
  return { t0, t1, ticks, title, badge };
}

/* ---------- Pengelompokan: rata-rata berbobot jumlah pembacaan, hanya dari data yang benar-benar terkirim ---------- */
const MODE = { harian: 'h', bulanan: 'd', tahunan: 'mo' };
export function agg(rows, mode) {
  if (!rows.length) return [];
  const len = { h: 13, d: 10, mo: 7 }[mode], map = new Map();
  for (const r of rows) {
    const k = witaKey(r.t, len);
    let b = map.get(k);
    if (!b) { b = { k, n: 0, gas: 0, temp: 0, hum: 0, gmin: Infinity, gmax: -Infinity, tmin: Infinity, tmax: -Infinity, hmin: Infinity, hmax: -Infinity }; map.set(k, b); }
    b.n += r.n; b.gas += r.gas * r.n; b.temp += r.temp * r.n; b.hum += r.hum * r.n;
    b.gmin = Math.min(b.gmin, r.gmin); b.gmax = Math.max(b.gmax, r.gmax);
    b.tmin = Math.min(b.tmin, r.tmin); b.tmax = Math.max(b.tmax, r.tmax);
    b.hmin = Math.min(b.hmin, r.hmin); b.hmax = Math.max(b.hmax, r.hmax);
  }
  const GAP = { h: 1.5 * HOUR, d: 1.5 * DAY, mo: 45 * DAY }[mode];
  return [...map.values()].sort((a, b) => (a.k < b.k ? -1 : 1)).map((b) => {
    const a = parseTs(mode === 'mo' ? b.k + '-01' : mode === 'd' ? b.k : b.k + ':00:00');
    const e = mode === 'h' ? new Date(+a + HOUR) : mode === 'd' ? new Date(+a + DAY) : nextMonth(+b.k.slice(0, 4), +b.k.slice(5, 7));
    const hh = +witaKey(a, 13).slice(11), gas = b.gas / b.n;
    const label = mode === 'h' ? pad(hh) + '.00' : mode === 'd' ? fmtShortDate(a) : fmtMonthShort(a);
    const full = mode === 'h' ? `${fmtLongDate(a)} · ${pad(hh)}.00–${pad(hh + 1)}.00 WITA` : mode === 'd' ? fmtLongDate(a) : 'Bulan ' + fmtMonthYear(a);
    return { t: (+a + +e) / 2, day: b.k.slice(0, 10), label, full, n: b.n, gas, gmin: b.gmin, gmax: b.gmax, temp: b.temp / b.n, tmin: b.tmin, tmax: b.tmax,
      hum: b.hum / b.n, hmin: b.hmin, hmax: b.hmax, aqi: aqi(gas), amin: aqi(b.gmin), amax: aqi(b.gmax), gap: GAP };
  });
}
export const bucketize = (rows, period) => agg(rows, MODE[period]);

/* Satu titik mode Langsung = rata-rata pembacaan terbaru dari perangkat yang menyala (r.n = jumlah pembacaan). */
export function livePoint(r) {
  const t = r.at, hms = witaKey(t, 19).slice(11).replace(/:/g, '.'), a = aqi(r.gas);
  return { t: t.getTime(), label: hms, full: fmtShortDate(t) + ' ' + hms + ' WITA', n: r.n || 1, gas: r.gas, gmin: r.gas, gmax: r.gas, temp: r.temp, tmin: r.temp, tmax: r.temp,
    hum: r.hum, hmin: r.hum, hmax: r.hum, aqi: a, amin: a, amax: a, gap: 60e3 };
}
export const LIVE_WINDOW = 300e3;

export const METRICS = {
  air_quality: { v: 'aqi', lo: 'amin', hi: 'amax', unit: 'IKU', label: 'Indeks Kualitas Udara Kota Samarinda (IKU / ISPU)', sub: 'Area terarsir = variasi indeks dari pembacaan sensor', line: '#123B36', area: '#3E8E7E', lines: [[50, 'Baik'], [100, 'Sedang'], [200, 'Tdk Sehat']], dec: 0 },
  gas_value: { v: 'gas', lo: 'gmin', hi: 'gmax', unit: 'Gas', label: 'Kadar Gas Pencemar (Sensor MQ-135)', sub: 'Area terarsir = rentang minimum–maksimum pembacaan', line: '#3E8E7E', area: '#A9CDB8', lines: [[TH.moderate, 'Sedang'], [TH.unhealthy, 'Tdk Sehat'], [TH.dangerous, 'Berbahaya']], dec: 0 },
  temperature: { v: 'temp', lo: 'tmin', hi: 'tmax', unit: '°C', label: 'Suhu Udara Ambient (Sensor DHT22)', sub: 'Area terarsir = rentang suhu minimum–maksimum', line: '#8E653E', area: '#C4A68A', lines: [], dec: 1 },
  humidity: { v: 'hum', lo: 'hmin', hi: 'hmax', unit: '% RH', label: 'Kelembapan Relatif Udara (Sensor DHT22)', sub: 'Area terarsir = rentang kelembapan minimum–maksimum', line: '#3E8E7E', area: '#A9CDB8', lines: [], dec: 1 },
};

/* ---------- Grafik SVG: elemen tetap, hanya atribut yang bergerak ---------- */
let uid = 0;
export class LiveChart {
  constructor(host, onHover) {
    this.host = host; this.onHover = onHover; this.id = 'lc' + uid++;
    this.pts = []; this.metric = 'air_quality'; this.cur = []; this.dom = [0, 100]; this.raf = 0; this.hover = null; this.live = null; this.fixed = null; this.t1 = 0; this.vis = true; this.lt = 0; this.emptyText = 'Menunggu data dari perangkat…';
    const svg = (this.svg = svgEl('svg', { role: 'img', 'aria-label': 'Grafik kualitas udara', class: 'chart-svg' }, host));
    const defs = svgEl('defs', {}, svg);
    this.clipR = svgEl('rect', {}, svgEl('clipPath', { id: this.id + 'c' }, defs));
    const g = svgEl('linearGradient', { id: this.id + 'g', x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
    this.s1 = svgEl('stop', { offset: '0%', 'stop-opacity': 0.34 }, g); this.s2 = svgEl('stop', { offset: '100%', 'stop-opacity': 0.02 }, g);
    this.fut = svgEl('rect', { class: 'c-fut', opacity: 0 }, svg);
    this.grid = svgEl('g', {}, svg); this.lines = svgEl('g', {}, svg);
    this.band = svgEl('path', { class: 'c-band' }, svg); this.area = svgEl('path', { fill: `url(#${this.id}g)` }, svg);
    this.line = svgEl('path', { class: 'c-line', fill: 'none' }, svg); this.dots = svgEl('path', { class: 'c-pts', fill: 'none' }, svg);
    for (const e of [this.band, this.area, this.line, this.dots]) e.setAttribute('clip-path', `url(#${this.id}c)`);
    this.nowl = svgEl('line', { class: 'c-nowl', opacity: 0 }, svg);
    this.cross = svgEl('line', { class: 'c-cross', opacity: 0 }, svg);
    this.pulse = svgEl('circle', { class: 'c-pulse', r: 5, opacity: 0 }, svg); this.dot = svgEl('circle', { class: 'c-dot', r: 4.5, opacity: 0 }, svg);
    this.hdot = svgEl('circle', { class: 'c-hdot', r: 5, opacity: 0 }, svg);
    this.xl = svgEl('g', {}, svg); this.empty = svgEl('text', { class: 'c-empty', 'text-anchor': 'middle' }, svg);
    this.hit = svgEl('rect', { fill: 'transparent' }, svg);
    this.hit.addEventListener('pointermove', (e) => this.move(e)); this.hit.addEventListener('pointerleave', () => this.leave());
    this.ro = new ResizeObserver(() => this.resize()); this.ro.observe(host); this.resize();
    new IntersectionObserver((es) => { this.vis = es[es.length - 1].isIntersecting; }).observe(host);
  }
  resize() {
    const w = Math.max(300, this.host.clientWidth); this.W = w; this.H = Math.round(Math.max(250, Math.min(360, w * 0.36)));
    this.svg.setAttribute('viewBox', `0 0 ${w} ${this.H}`); this.svg.setAttribute('height', this.H);
    this.pl = w < 520 ? 40 : 50; this.pr = 22; this.pt = 26; this.pb = 34;
    this.hit.setAttribute('x', this.pl); this.hit.setAttribute('y', this.pt); this.hit.setAttribute('width', w - this.pl - this.pr); this.hit.setAttribute('height', this.H - this.pt - this.pb);
    this.clipR.setAttribute('x', this.pl - 2); this.clipR.setAttribute('y', this.pt - 8); this.clipR.setAttribute('width', w - this.pl - this.pr + 4); this.clipR.setAttribute('height', this.H - this.pt - this.pb + 16);
    this.draw();
  }
  /* Langsung: jendela waktu bergeser halus (±10 fps). Rentang kalender: penanda "sekarang" bergeser tiap 15 detik. */
  loop(ms) {
    clearInterval(this.lt); this.lt = 0; if (!ms) return;
    this.lf = performance.now();
    this.lt = setInterval(() => {
      const n = performance.now();
      if (this.live) { this.t1 += n - this.lf; const last = this.pts[this.pts.length - 1]; if (last && last.t > this.t1) this.t1 = last.t; }
      this.lf = n; if (this.vis && !document.hidden) this.draw();
    }, ms);
  }
  accessors() { return METRICS[this.metric]; }
  /* vw: { live: true } atau { fixed: view(period) }. reset=true: tiap titik naik dari dasar (dipakai saat ganti periode). */
  set(points, metric, reset = false, vw = {}) {
    const m = METRICS[metric], live = !!vw.live; this.metric = metric; this.pts = points;
    const was = !!this.live; this.live = live ? { win: LIVE_WINDOW } : null; this.fixed = vw.fixed || null; this.loop(live ? 100 : this.fixed ? 15000 : 0);
    if (live) { const last = points[points.length - 1]; if (!last) this.t1 = Date.now(); else if (reset || !was || !this.t1 || last.t > this.t1) this.t1 = last.t; }
    if (reset) this.cur = [];
    this.s1.setAttribute('stop-color', m.area); this.s2.setAttribute('stop-color', m.area); this.line.setAttribute('stroke', m.line); this.dots.setAttribute('stroke', m.line); this.dot.setAttribute('fill', m.line); this.pulse.setAttribute('fill', m.line); this.nowl.setAttribute('stroke', m.line);
    const T = points.map((p) => ({ v: p[m.v], lo: p[m.lo], hi: p[m.hi] }));
    const dom = this.domain(T);
    const old = new Map(this.cur.map((c) => [c.t, c]));
    const lastOld = this.cur[this.cur.length - 1];
    const base = dom[0];
    this.from = points.map((p, i) => {
      if (reset || !this.cur.length) return { v: base, lo: base, hi: base };
      const o = old.get(p.t); if (o) return { v: o.v, lo: o.lo, hi: o.hi };
      return p.t > lastOld.t ? { v: lastOld.v, lo: lastOld.v, hi: lastOld.v } : { ...T[i] };
    });
    this.to = T; this.fromDom = reset || !this.cur.length ? [dom[0], dom[0] + (dom[1] - dom[0]) * 0.6] : this.dom; this.toDom = dom;
    this.curT = points.map((p) => p.t);
    cancelAnimationFrame(this.raf);
    if (REDUCED) { this.apply(1); return; }
    const t0 = performance.now(), dur = reset ? 900 : 700;
    const step = (now) => { const p = Math.min(1, (now - t0) / dur); this.apply(easeOut(p)); if (p < 1) this.raf = requestAnimationFrame(step); };
    this.raf = requestAnimationFrame(step);
  }
  apply(e) {
    this.cur = this.to.map((t, i) => { const f = this.from[i]; return { t: this.curT[i], v: f.v + (t.v - f.v) * e, lo: f.lo + (t.lo - f.lo) * e, hi: f.hi + (t.hi - f.hi) * e }; });
    this.dom = [this.fromDom[0] + (this.toDom[0] - this.fromDom[0]) * e, this.fromDom[1] + (this.toDom[1] - this.fromDom[1]) * e];
    this.draw();
  }
  domain(T) {
    if (!T.length) return [0, 100];
    const mn = Math.min(...T.map((t) => t.lo)), mx = Math.max(...T.map((t) => t.hi));
    const pad = Math.max(this.metric === 'temperature' || this.metric === 'humidity' ? 1.5 : 4, (mx - mn) * 0.22);
    let lo = Math.floor(mn - pad), hi = Math.ceil(mx + pad);
    if (this.metric !== 'temperature') lo = Math.max(0, lo);
    if (this.metric === 'humidity') hi = Math.min(100, hi);
    return [lo, Math.max(lo + 1, hi)];
  }
  X(t, t0, t1) { return this.pl + (t1 === t0 ? 0.5 : (t - t0) / (t1 - t0)) * (this.W - this.pl - this.pr); }
  draw() {
    const m = this.accessors(), n = this.cur.length, [d0, d1] = this.dom, ph = this.H - this.pt - this.pb, base = this.pt + ph, fx = this.fixed, lv = this.live;
    const Y = (v) => this.pt + ph - ((v - d0) / (d1 - d0)) * ph, R = this.W - this.pr;
    /* grid + label sumbu Y */
    let gh = '';
    for (let i = 0; i <= 4; i++) { const v = d0 + ((d1 - d0) * i) / 4, y = Y(v); gh += `<line x1="${this.pl}" x2="${R}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}" class="c-grid"/><text x="${this.pl - 8}" y="${(y + 3.5).toFixed(1)}" text-anchor="end" class="c-tick">${nf(v, m.dec ? 1 : 0)}</text>`; }
    let lh = '';
    for (const [v, name] of m.lines) if (v > d0 && v < d1) { const y = Y(v); lh += `<line x1="${this.pl}" x2="${R}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}" class="c-thr"/><text x="${R - 4}" y="${(y - 4).toFixed(1)}" text-anchor="end" class="c-thr-t">${name} (${v})</text>`; }
    this.lines.innerHTML = lh;
    /* sumbu X */
    const t0 = lv ? this.t1 - lv.win : fx ? fx.t0 : n ? this.cur[0].t : 0, t1 = lv ? this.t1 : fx ? fx.t1 : n > 1 ? this.cur[n - 1].t : t0;
    let xh = '', vg = '';
    if (lv) {
      for (let tt = Math.ceil(t0 / 60e3) * 60e3; tt <= t1; tt += 60e3) { const x = this.X(tt, t0, t1); vg += `<line x1="${x.toFixed(1)}" x2="${x.toFixed(1)}" y1="${this.pt}" y2="${base}" class="c-grid"/>`; if (x > this.pl + 18 && x < R - 48) xh += `<text x="${x.toFixed(1)}" y="${this.H - 10}" text-anchor="middle" class="c-tick">${witaKey(new Date(tt), 16).slice(11).replace(':', '.')}</text>`; }
      xh += `<text x="${R}" y="${this.H - 10}" text-anchor="end" class="c-tick c-now">sekarang</text>`;
    } else if (fx) {
      const per = (R - this.pl) / fx.ticks.length, step = Math.max(1, Math.ceil((fx.ticks[0].label.length > 2 ? 40 : 24) / per));
      fx.ticks.forEach((k, i) => { if (i % step) return; const x = this.X(k.t, t0, t1); vg += `<line x1="${x.toFixed(1)}" x2="${x.toFixed(1)}" y1="${this.pt}" y2="${base}" class="c-grid"/>`; xh += `<text x="${x.toFixed(1)}" y="${this.H - 10}" text-anchor="middle" class="c-tick">${k.label}</text>`; });
    }
    this.grid.innerHTML = gh + vg; this.xl.innerHTML = xh;
    /* penanda "sekarang" + area masa depan (rentang kalender) */
    const now = Date.now(), nx = this.X(now, t0, t1);
    if (fx && now >= t0 && now <= t1) {
      this.fut.setAttribute('x', nx); this.fut.setAttribute('y', this.pt); this.fut.setAttribute('width', Math.max(0, R - nx)); this.fut.setAttribute('height', ph); this.fut.setAttribute('opacity', 1);
      for (const [k, v] of [['x1', nx], ['x2', nx], ['y1', this.pt - 6], ['y2', base]]) this.nowl.setAttribute(k, v);
      this.nowl.setAttribute('opacity', 0.55);
    } else { this.fut.setAttribute('opacity', 0); this.nowl.setAttribute('opacity', 0); }
    this.empty.textContent = n ? '' : this.emptyText;
    this.empty.setAttribute('x', (this.pl + R) / 2); this.empty.setAttribute('y', this.H / 2);
    if (!n) { for (const e of [this.line, this.area, this.band, this.dots]) e.setAttribute('d', ''); for (const e of [this.dot, this.pulse, this.cross, this.hdot]) e.setAttribute('opacity', 0); this.xs = []; return; }
    const xs = this.cur.map((c) => this.X(c.t, t0, t1)), gap = this.pts[0].gap;
    const segs = []; let s = [0];
    for (let i = 1; i < n; i++) { if (this.cur[i].t - this.cur[i - 1].t > gap) { segs.push(s); s = []; } s.push(i); } segs.push(s);
    let dl = '', da = '', db = '', dd = '';
    for (const sg of segs) {
      const f = (i) => `${xs[i].toFixed(1)} ${Y(this.cur[i].v).toFixed(1)}`;
      if (sg.length === 1) { dl += `M ${f(sg[0])} l 0.01 0 `; continue; }
      dl += 'M ' + sg.map(f).join(' L ') + ' ';
      da += `M ${xs[sg[0]].toFixed(1)} ${base} L ` + sg.map(f).join(' L ') + ` L ${xs[sg[sg.length - 1]].toFixed(1)} ${base} Z `;
      db += 'M ' + sg.map((i) => `${xs[i].toFixed(1)} ${Y(this.cur[i].hi).toFixed(1)}`).join(' L ') + ' L ' + [...sg].reverse().map((i) => `${xs[i].toFixed(1)} ${Y(this.cur[i].lo).toFixed(1)}`).join(' L ') + ' Z ';
    }
    if (fx && n <= 62) for (let i = 0; i < n; i++) dd += `M ${xs[i].toFixed(1)} ${Y(this.cur[i].v).toFixed(1)} l 0.01 0 `;
    this.line.setAttribute('d', dl); this.area.setAttribute('d', da); this.band.setAttribute('d', db); this.dots.setAttribute('d', dd); this.band.setAttribute('fill', m.area);
    this.xs = xs;
    const li = n - 1, lx = xs[li], ly = Y(this.cur[li].v);
    for (const e of [this.dot, this.pulse]) { e.setAttribute('cx', lx); e.setAttribute('cy', ly); e.setAttribute('opacity', 1); }
    this.pulse.setAttribute('opacity', 0.35);
    if (this.hover !== null && this.hover < n) {
      const hx = xs[this.hover], hy = Y(this.cur[this.hover].v);
      this.cross.setAttribute('x1', hx); this.cross.setAttribute('x2', hx); this.cross.setAttribute('y1', this.pt); this.cross.setAttribute('y2', base); this.cross.setAttribute('opacity', 1);
      this.hdot.setAttribute('cx', hx); this.hdot.setAttribute('cy', hy); this.hdot.setAttribute('opacity', 1); this.hdot.setAttribute('stroke', m.line);
    } else { this.cross.setAttribute('opacity', 0); this.hdot.setAttribute('opacity', 0); }
  }
  move(e) {
    if (!this.xs?.length) return;
    const r = this.svg.getBoundingClientRect(), x = e.clientX - r.left;
    let best = 0, bd = Infinity;
    for (let i = 0; i < this.xs.length; i++) { const d = Math.abs(this.xs[i] - x); if (d < bd) { bd = d; best = i; } }
    if (best !== this.hover) { this.hover = best; this.draw(); this.onHover?.(best); }
  }
  leave() { if (this.hover !== null) { this.hover = null; this.draw(); this.onHover?.(null); } }
}
