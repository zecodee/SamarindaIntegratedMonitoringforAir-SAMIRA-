import { svgEl, witaKey, parseTs, fmtDateTime, fmtShortDate, fmtMonth, nf, easeOut, REDUCED } from './util.js';
import { aqi, TH } from './aq.js';

/* ==========================================================================
   SAMIRA — GRAFIK MULTI-SERI v4
   Satu chart berisi beberapa data sekaligus (IKU/Gas/Suhu/Kelembapan) dengan
   filter multi-pilih. Periode:
   - Langsung : 30 menit terakhir, titik baru muncul otomatis (real-time).
   - Harian   : rentang 24 jam penuh (00.00 – 23.59 WITA), agregasi per jam.
   - Bulanan  : 30 hari terakhir, satu titik per hari.
   - Tahunan  : 12 bulan terakhir, satu titik per bulan (digabung di frontend).
   ========================================================================== */

const pad = (n) => String(n).padStart(2, '0');

/* ---------- Definisi seri (metrik) yang bisa ditampilkan bersamaan ---------- */
export const METRICS = {
  air_quality: { key: 'air_quality', v: 'aqi', lo: 'amin', hi: 'amax', unit: 'IKU', short: 'IKU',
    label: 'Indeks Kualitas Udara Kota Samarinda (IKU / ISPU)',
    sub: 'Area terarsir menunjukkan variasi indeks berdasarkan pembacaan sensor',
    line: '#123B36', area: '#3E8E7E', lines: [[50, 'Baik'], [100, 'Sedang'], [200, 'Tdk Sehat']], dec: 0, axis: 'left', def: true },
  gas_value: { key: 'gas_value', v: 'gas', lo: 'gmin', hi: 'gmax', unit: 'ppm', short: 'Gas',
    label: 'Kadar Gas Pencemar (Sensor MQ-135)',
    sub: 'Area terarsir menunjukkan rentang minimum–maksimum dari pembacaan sensor',
    line: '#3E8E7E', area: '#A9CDB8', lines: [[TH.moderate, 'Sedang'], [TH.unhealthy, 'Tdk Sehat'], [TH.dangerous, 'Berbahaya']], dec: 0, axis: 'right', def: false },
  temperature: { key: 'temperature', v: 'temp', lo: 'tmin', hi: 'tmax', unit: '°C', short: 'Suhu',
    label: 'Suhu Udara Ambient (Sensor DHT22)',
    sub: 'Area terarsir menunjukkan rentang suhu minimum–maksimum per periode',
    line: '#8E653E', area: '#C4A68A', lines: [], dec: 1, axis: 'right', def: true },
  humidity: { key: 'humidity', v: 'hum', lo: 'hmin', hi: 'hmax', unit: '% RH', short: 'Lembap',
    label: 'Kelembapan Relatif Udara (Sensor DHT22)',
    sub: 'Area terarsir menunjukkan rentang kelembapan minimum–maksimum per periode',
    line: '#2E6E8E', area: '#8FBCCD', lines: [], dec: 1, axis: 'right', def: true },
};
export const METRIC_KEYS = Object.keys(METRICS);
export const DEFAULT_SET = METRIC_KEYS.filter((k) => METRICS[k].def);

/* ---------- Agregasi titik per periode ----------
   Harian  : rata-rata per jam, slot 00–23 (slot tanpa data dilewati garis).
   Bulanan : data per-hari dari backend dipakai apa adanya.
   Tahunan : data per-hari digabung frontend menjadi per-bulan. */
export function bucketize(rows, period) {
  if (!rows.length) return [];
  if (period === 'harian') return bucketHourly(rows);
  const pts = rows.map(pointFromRow).filter((p) => p && p.t);
  if (period === 'bulanan') return bucketDaily(pts); /* backend kirim per-jam -> gabung jadi per-hari */
  if (period === 'tahunan') return bucketMonthly(pts); /* backend kirim per-hari -> gabung jadi per-bulan */
  return [];
}
function pointFromRow(r) {
  const t = r.t instanceof Date ? r.t : parseTs(r.t);
  if (!t) return null;
  const acc = { ...r, t: t.getTime(), label: fmtShortDate(t), full: 'Tanggal ' + fmtShortDate(t) + ' WITA' };
  fillDerived(acc);
  return acc;
}

function mkBucket(k, t) {
  return { k, t: t.getTime(), n: 0, gas: 0, temp: 0, hum: 0, gmin: Infinity, gmax: -Infinity, tmin: Infinity, tmax: -Infinity, hmin: Infinity, hmax: -Infinity };
}
function acc(b, r) {
  b.n += r.n; b.gas += r.gas * r.n; b.temp += r.temp * r.n; b.hum += r.hum * r.n;
  b.gmin = Math.min(b.gmin, r.gmin); b.gmax = Math.max(b.gmax, r.gmax);
  b.tmin = Math.min(b.tmin, r.tmin); b.tmax = Math.max(b.tmax, r.tmax);
  b.hmin = Math.min(b.hmin, r.hmin); b.hmax = Math.max(b.hmax, r.hmax);
}
function finish(b, label, full, gap) {
  const p = { t: b.t, label, full, n: b.n,
    gas: b.gas / b.n, gmin: b.gmin, gmax: b.gmax,
    temp: b.temp / b.n, tmin: b.tmin, tmax: b.tmax,
    hum: b.hum / b.n, hmin: b.hmin, hmax: b.hmax, gap };
  fillDerived(p);
  return p;
}
/* IKU turunan dari gas (amin/amax dari gmin/gmax). */
function fillDerived(p) {
  p.aqi = aqi(p.gas); p.amin = aqi(p.gmin); p.amax = aqi(p.gmax);
}

/* Harian: agregasi per jam (dari data mentah atau agregat jam backend). */
function bucketHourly(rows) {
  const map = new Map();
  for (const r of rows) {
    const d = r.t instanceof Date ? r.t : parseTs(r.t);
    if (!d) continue;
    const k = witaKey(d, 13); // "YYYY-MM-DD HH"
    let b = map.get(k);
    if (!b) { d.setMinutes(0, 0, 0); b = mkBucket(k, d); map.set(k, b); }
    acc(b, r);
  }
  return [...map.values()].sort((a, b) => (a.k < b.k ? -1 : 1)).map((b) => {
    const hr = +b.k.slice(11, 13);
    return finish(b, pad(hr) + '.00', fmtShortDate(new Date(b.t)) + ' ' + pad(hr) + '.00 WITA', 3 * 3600e3);
  });
}
/* Bulanan: gabung titik per-jam menjadi per-hari (rata-rata berbobot). */
function bucketDaily(hourPts) {
  const map = new Map();
  for (const r of hourPts) {
    const k = witaKey(new Date(r.t), 10); // "YYYY-MM-DD"
    let b = map.get(k); if (!b) { const d = new Date(r.t); d.setHours(0, 0, 0, 0); b = mkBucket(k, d); map.set(k, b); }
    acc(b, r);
  }
  return [...map.values()].sort((a, b) => (a.k < b.k ? -1 : 1)).map((b) =>
    finish(b, fmtShortDate(new Date(b.t)), 'Tanggal ' + fmtShortDate(new Date(b.t)) + ' WITA', 36 * 3600e3));
}
/* Tahunan: gabung titik per-hari menjadi per-bulan (rata-rata berbobot). */
function bucketMonthly(dayPts) {
  const map = new Map();
  for (const r of dayPts) {
    const k = witaKey(new Date(r.t), 7); // "YYYY-MM"
    let b = map.get(k); if (!b) { const d = new Date(r.t); b = mkBucket(k, d); map.set(k, b); }
    acc(b, r);
  }
  return [...map.values()].sort((a, b) => (a.k < b.k ? -1 : 1)).map((b) => {
    const d = new Date(b.t); d.setDate(1); d.setHours(0, 0, 0, 0);
    return finish(b, fmtMonth(d), 'Bulan ' + fmtMonth(d), Infinity);
  });
}

/* Mode Langsung: satu pembacaan = satu titik. */
export function livePoint(r) {
  const t = r.at, hms = witaKey(t, 19).slice(11).replace(/:/g, '.'), a = aqi(r.gas);
  return { t: t.getTime(), label: hms, full: fmtShortDate(t) + ' ' + hms + ' WITA', n: 1,
    gas: r.gas, gmin: r.gas, gmax: r.gas, temp: r.temp, tmin: r.temp, tmax: r.temp,
    hum: r.hum, hmin: r.hum, hmax: r.hum, aqi: a, amin: a, amax: a, gap: 60e3 };
}
export const LIVE_WINDOW = 1800e3; /* mode Langsung: tampilkan 30 menit terakhir */

/* ==========================================================================
   LiveChart — satu SVG, banyak seri
   ========================================================================== */
let uid = 0;
export class LiveChart {
  constructor(host, onHover) {
    this.host = host; this.onHover = onHover; this.id = 'lc' + uid++;
    this.pts = []; this.active = DEFAULT_SET.slice(); this.cur = []; this.dom = { left: [0, 100], right: [0, 100] };
    this.raf = 0; this.hover = null; this.live = null; this.t1 = 0; this.vis = true; this.lt = 0;
    const svg = (this.svg = svgEl('svg', { role: 'img', 'aria-label': 'Grafik kualitas udara', class: 'chart-svg' }, host));
    const defs = svgEl('defs', {}, svg);
    this.clipR = svgEl('rect', {}, svgEl('clipPath', { id: this.id + 'c' }, defs));
    this.grads = {};
    for (const k of METRIC_KEYS) {
      const g = svgEl('linearGradient', { id: `${this.id}g-${k}`, x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
      svgEl('stop', { offset: '0%', 'stop-opacity': 0.07 }, g); svgEl('stop', { offset: '100%', 'stop-opacity': 0.01 }, g);
      this.grads[k] = g;
    }
    this.grid = svgEl('g', {}, svg); this.lines = svgEl('g', {}, svg);
    /* caption unit di atas sumbu kiri & kanan */
    this.capL = svgEl('text', { class: 'axis-cap', 'text-anchor': 'end', y: 12 }, svg);
    this.capR = svgEl('text', { class: 'axis-cap', 'text-anchor': 'start', y: 12 }, svg);
    /* satu grup path per seri: band min–maks, area, garis, titik akhir, titik hover */
    this.series = {};
    for (const k of METRIC_KEYS) {
      const G = svgEl('g', { class: 'c-ser', 'data-m': k }, svg);
      const band = svgEl('path', { class: 'c-band', fill: METRICS[k].area }, G);
      const area = svgEl('path', { fill: `url(#${this.id}g-${k})` }, G);
      const line = svgEl('path', { class: 'c-line', fill: 'none', stroke: METRICS[k].line }, G);
      const dot = svgEl('circle', { class: 'c-dot', r: 4, fill: METRICS[k].line, opacity: 0 }, G);
      const pulse = svgEl('circle', { class: 'c-pulse', r: 4.5, fill: METRICS[k].line, opacity: 0 }, G);
      const hdot = svgEl('circle', { class: 'c-hdot', r: 5, fill: '#FFFFFF', stroke: METRICS[k].line, 'stroke-width': 2.5, opacity: 0 }, G);
      const endL = svgEl('text', { class: 'c-end', 'text-anchor': 'start' }, G);
      for (const e of [band, area, line]) e.setAttribute('clip-path', `url(#${this.id}c)`);
      this.series[k] = { g: G, band, area, line, dot, pulse, hdot };
      this.endLabels = this.endLabels || {}; this.endLabels[k] = endL;
    }
    this.cross = svgEl('line', { class: 'c-cross', opacity: 0 }, svg);
    this.xl = svgEl('g', {}, svg); this.empty = svgEl('text', { class: 'c-empty', 'text-anchor': 'middle' }, svg);
    this.hit = svgEl('rect', { fill: 'transparent' }, svg);
    this.hit.addEventListener('pointermove', (e) => this.move(e)); this.hit.addEventListener('pointerleave', () => this.leave());
    this.ro = new ResizeObserver(() => this.resize()); this.ro.observe(host); this.resize();
    new IntersectionObserver((es) => { this.vis = es[es.length - 1].isIntersecting; }).observe(host);
  }
  resize() {
    const w = Math.max(300, this.host.clientWidth); this.W = w; this.H = Math.round(Math.max(250, Math.min(360, w * 0.36)));
    this.svg.setAttribute('viewBox', `0 0 ${w} ${this.H}`); this.svg.setAttribute('height', this.H);
    this.pl = w < 520 ? 46 : 58; this.pr = w < 520 ? 44 : 58; this.pt = 24; this.pb = 34;
    this.capR.setAttribute('x', this.W - this.pr + 9);
    this.hit.setAttribute('x', this.pl); this.hit.setAttribute('y', this.pt);
    this.hit.setAttribute('width', Math.max(0, w - this.pl - this.pr)); this.hit.setAttribute('height', Math.max(0, this.H - this.pt - this.pb));
    this.clipR.setAttribute('x', this.pl - 2); this.clipR.setAttribute('y', this.pt - 8);
    this.clipR.setAttribute('width', Math.max(0, w - this.pl - this.pr + 4)); this.clipR.setAttribute('height', this.H - this.pt - this.pb + 16);
    this.draw();
  }
  /* Mode Langsung: jendela waktu bergeser halus mengikuti waktu berjalan. */
  loop(on) {
    if (!on) { clearInterval(this.lt); this.lt = 0; return; }
    if (this.lt) return; this.lf = performance.now();
    this.lt = setInterval(() => { const n = performance.now(); this.t1 += n - this.lf; this.lf = n; const last = this.pts[this.pts.length - 1]; if (last && last.t > this.t1) this.t1 = last.t; if (this.live && this.vis && !document.hidden) this.draw(); }, 100);
  }
  /* set(): (points, activeKeys, reset, live) — dipanggil saat data/pilihan berubah. */
  set(points, activeKeys, reset = false, live = false) {
    this.pts = points; this.active = activeKeys.slice();
    const was = !!this.live; this.live = live ? { win: LIVE_WINDOW } : null; this.loop(live);
    if (live) { const last = points[points.length - 1]; if (last && (reset || !was || !this.t1 || last.t > this.t1)) this.t1 = last.t; }
    if (live && reset) this.cur = [];
    const dom = this.domain(points, this.active);
    const old = new Map(this.cur.map((c) => [c.t, c]));
    const lastOld = this.cur[this.cur.length - 1];
    const T = points.map((p) => this.vals(p));
    this.from = points.map((p, i) => {
      if (reset || !this.cur.length) return this.zeroVals();
      const o = old.get(p.t); if (o) return o;
      if (lastOld && p.t > lastOld.t) return this.cloneVals(lastOld);
      return T[i];
    });
    this.to = T;
    this.fromDom = reset || !this.cur.length ? this.zoomDom(dom) : this.dom;
    this.toDom = dom;
    this.curT = points.map((p) => p.t);
    cancelAnimationFrame(this.raf);
    if (REDUCED) { this.apply(1); return; }
    const t0 = performance.now(), dur = reset ? 900 : 700;
    const step = (now) => { const p = Math.min(1, (now - t0) / dur); this.apply(easeOut(p)); if (p < 1) this.raf = requestAnimationFrame(step); };
    this.raf = requestAnimationFrame(step);
  }
  zoomDom(dom) {
    const z = ([a, b]) => [a, a + (b - a) * 0.6 + 1e-9 || a + 1];
    return { left: z(dom.left), right: z(dom.right) };
  }
  cloneVals(o) { const c = {}; for (const k of METRIC_KEYS) c[k] = { ...o[k] }; return c; }
  vals(p) { const o = {}; for (const k of METRIC_KEYS) { const m = METRICS[k]; o[k] = { v: p[m.v], lo: p[m.lo], hi: p[m.hi] }; } return o; }
  zeroVals() { const o = {}; for (const k of METRIC_KEYS) o[k] = { v: 0, lo: 0, hi: 0 }; return o; }
  /* Domain: hanya seri aktif; kanan dipakai jika ada seri aktif axis right. */
  domain(points, active) {
    const L = { lo: Infinity, hi: -Infinity }, R = { lo: Infinity, hi: -Infinity };
    for (const p of points) for (const k of active) { const m = METRICS[k]; const t = m.axis === 'left' ? L : R; t.lo = Math.min(t.lo, p[m.lo]); t.hi = Math.max(t.hi, p[m.hi]); }
    const fix = (t, padMin, isHum, isTemp) => {
      if (t.lo === Infinity) return [0, 100];
      const pad = Math.max(padMin, (t.hi - t.lo) * 0.22);
      let lo = t.lo - pad, hi = t.hi + pad;
      if (!isTemp) lo = Math.max(0, lo);
      if (isHum) hi = Math.min(100, hi);
      lo = Math.floor(lo); hi = Math.ceil(hi);
      return [lo, Math.max(lo + 1, hi)];
    };
    const hum = active.includes('humidity'), temp = active.includes('temperature');
    return { left: fix(L, active.includes('air_quality') ? 4 : 1, false, false), right: fix(R, 1.5, hum, temp) };
  }
  X(t, t0, t1) { return this.pl + (t1 === t0 ? 0.5 : (t - t0) / (t1 - t0)) * (this.W - this.pl - this.pr); }
  apply(e) {
    this.cur = this.to.map((t, i) => {
      const f = this.from[i], o = {};
      for (const k of METRIC_KEYS) o[k] = { v: f[k].v + (t[k].v - f[k].v) * e, lo: f[k].lo + (t[k].lo - f[k].lo) * e, hi: f[k].hi + (t[k].hi - f[k].hi) * e };
      return { t: this.curT[i], ...o };
    });
    this.dom = {
      left: [this.fromDom.left[0] + (this.toDom.left[0] - this.fromDom.left[0]) * e, this.fromDom.left[1] + (this.toDom.left[1] - this.fromDom.left[1]) * e],
      right: [this.fromDom.right[0] + (this.toDom.right[0] - this.fromDom.right[0]) * e, this.fromDom.right[1] + (this.toDom.right[1] - this.fromDom.right[1]) * e],
    };
    this.draw();
  }
  /* Tick "nice numbers": 1/2/2.5/5 × 10^n agar label sumbu mudah dibaca. */
  niceStep(span, target = 4) {
    const raw = span / target, mag = Math.pow(10, Math.floor(Math.log10(Math.max(1e-9, raw)))), norm = raw / mag;
    const step = norm <= 1 ? 1 : norm <= 2 ? 2 : norm <= 2.5 ? 2.5 : norm <= 5 ? 5 : 10;
    return step * mag;
  }
  niceTicks(lo, hi) {
    const st = this.niceStep(hi - lo);
    const first = Math.ceil(lo / st) * st, ticks = [];
    for (let v = first; v <= hi + 1e-9; v += st) ticks.push(Math.round(v * 1000) / 1000);
    return ticks;
  }
  draw() {
    const n = this.cur.length, hasL = this.active.some((k) => METRICS[k].axis === 'left'), hasR = this.active.some((k) => METRICS[k].axis === 'right');
    const [l0, l1] = this.dom.left, [r0, r1] = this.dom.right, ph = this.H - this.pt - this.pb, base = this.pt + ph;
    const YL = (v) => this.pt + ph - ((v - l0) / (l1 - l0)) * ph;
    const YR = (v) => this.pt + ph - ((v - r0) / (r1 - r0)) * ph;
    const decR = this.active.some((k) => METRICS[k].dec && METRICS[k].axis === 'right') ? 1 : 0;
    /* grid: garis horizontal halus pada tick "nice" (maks 5) */
    /* posisi label ujung garis (nilai terkini) — dipakai utk menyembunyikan tick kanan yang bertabrakan */
    const n2 = this.cur.length, endPos = [];
    if (n2) for (const k of this.active) { const Yk = METRICS[k].axis === 'left' ? YL : YR; endPos.push(Yk(this.cur[n2 - 1][k].v)); }
    const clash = (y) => endPos.some((ey) => Math.abs(ey - y) < 13);
    let gh = '';
    for (const v of this.niceTicks(l0, l1)) { const y = YL(v); gh += `<line x1="${this.pl}" x2="${this.W - this.pr}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}" class="c-grid"/>`; }
    for (const v of this.niceTicks(r0, r1)) { const y = YR(v); if (hasR && !clash(y)) gh += `<text x="${this.W - this.pr + 9}" y="${(y + 3.5).toFixed(1)}" text-anchor="start" class="c-tick c-tick-r">${nf(v, decR)}</text>`; }
    if (hasL) for (const v of this.niceTicks(l0, l1)) { const y = YL(v); if (!clash(y)) gh += `<text x="${this.pl - 8}" y="${(y + 3.5).toFixed(1)}" text-anchor="end" class="c-tick">${nf(v, 0)}</text>`; }
    /* label unit di puncak tiap sumbu: langsung menjelaskan arti angka kiri/kanan */
    if (this.capL) { this.capL.textContent = hasL ? this.active.filter((k) => METRICS[k].axis === 'left').map((k) => METRICS[k].short).join(' · ') : ''; this.capL.setAttribute('x', this.pl - 8); }
    if (this.capR) { this.capR.textContent = hasR ? this.active.filter((k) => METRICS[k].axis === 'right').map((k) => METRICS[k].short).join(this.W < 560 ? '·' : ' · ') : ''; if (this.W < 560) { this.capR.setAttribute('text-anchor', 'end'); this.capR.setAttribute('x', this.W - 2); } else { this.capR.setAttribute('text-anchor', 'start'); this.capR.setAttribute('x', this.W - this.pr + 9); } }
    this.grid.innerHTML = gh;
    /* garis ambang hanya untuk seri kiri pertama yang punya threshold */
    let lh = '';
    for (const k of this.active) {
      const m = METRICS[k]; if (!m.lines.length || m.axis !== 'left') continue;
      for (const [v, name] of m.lines) if (v > l0 && v < l1) { const y = YL(v); lh += `<line x1="${this.pl}" x2="${this.W - this.pr}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}" class="c-thr"/><text x="${this.pl + 4}" y="${(y - 4).toFixed(1)}" text-anchor="start" class="c-thr-t">${name} (${v})</text>`; }
      break;
    }
    this.lines.innerHTML = lh;
    this.empty.textContent = n ? '' : 'Menunggu data dari perangkat…';
    this.empty.setAttribute('x', this.W / 2); this.empty.setAttribute('y', this.H / 2);
    if (!n) {
      for (const k of METRIC_KEYS) { const s = this.series[k]; s.g.style.display = 'none'; for (const e of [s.line, s.area, s.band]) e.setAttribute('d', ''); for (const e of [s.dot, s.pulse, s.hdot]) e.setAttribute('opacity', 0); this.endLabels[k].textContent = ''; }
      this.cross.setAttribute('opacity', 0); this.xl.innerHTML = ''; return;
    }
    const lv = this.live, t0 = lv ? this.t1 - lv.win : this.cur[0].t, t1 = lv ? this.t1 : n > 1 ? this.cur[n - 1].t : t0;
    const gap = this.pts[0]?.gap ?? 3600e3;
    const xs = this.cur.map((c) => this.X(c.t, t0, t1));
    const segs = []; let s = [0];
    for (let i = 1; i < n; i++) { if (this.cur[i].t - this.cur[i - 1].t > gap) { segs.push(s); s = []; } s.push(i); } segs.push(s);
    /* gambar tiap seri aktif; band min-maks hanya saat 1 seri (multi-seri: bersih) */
    const single = this.active.length === 1;
    for (const k of METRIC_KEYS) {
      const m = METRICS[k], S = this.series[k], on = this.active.includes(k);
      S.g.style.display = on ? '' : 'none';
      if (!on) continue;
      const Y = m.axis === 'left' ? YL : YR;
      let dl = '', da = '', db = '';
      for (const sg of segs) {
        const f = (i) => `${xs[i].toFixed(1)} ${Y(this.cur[i][k].v).toFixed(1)}`;
        if (sg.length === 1) { const i = sg[0]; dl += `M ${f(i)} l 0.01 0 `; continue; }
        dl += 'M ' + sg.map(f).join(' L ') + ' ';
        if (single) da += `M ${xs[sg[0]].toFixed(1)} ${base} L ` + sg.map(f).join(' L ') + ` L ${xs[sg[sg.length - 1]].toFixed(1)} ${base} Z `; /* area hanya mode 1 seri */
        if (single) db += 'M ' + sg.map((i) => `${xs[i].toFixed(1)} ${Y(this.cur[i][k].hi).toFixed(1)}`).join(' L ') + ' L ' + [...sg].reverse().map((i) => `${xs[i].toFixed(1)} ${Y(this.cur[i][k].lo).toFixed(1)}`).join(' L ') + ' Z ';
      }
      S.line.setAttribute('d', dl); S.area.setAttribute('d', da); S.band.setAttribute('d', db);
      S.band.setAttribute('fill', m.area);
      const li = n - 1;
      for (const e of [S.dot, S.pulse]) { e.setAttribute('cx', xs[li]); e.setAttribute('cy', Y(this.cur[li][k].v)); e.setAttribute('opacity', 1); }
      S.pulse.setAttribute('opacity', 0.35);
      /* label nilai terkini di ujung tiap garis (dibaca langsung tanpa lihat legenda) */
      const end = this.endLabels[k];
      const ev = this.cur[li][k].v;
      const inNarrow = this.W < 560; end.setAttribute('x', inNarrow ? xs[li] - 16 : Math.min(xs[li] + 7, this.W - this.pr + 9)); end.setAttribute('y', Y(ev) + 3.5); if (inNarrow) end.setAttribute('text-anchor', 'end'); else end.setAttribute('text-anchor', 'start');
      end.textContent = nf(ev, m.dec) + (m.unit === '°C' ? '°' : m.unit === '% RH' ? '%' : '');
      end.setAttribute('fill', m.line);
    }
    this.xs = xs;
    /* label sumbu X */
    if (lv) {
      let xh = '', vg = '';
      /* label menit: selang 1 mnt di layar lebar, 5 mnt di layar sempit; tanpa garis vertikal (bersih) */
      const step = this.W < 560 ? 10 * 60e3 : 2 * 60e3;
      for (let tt = Math.ceil(t0 / step) * step; tt <= t1; tt += step) { const x = this.X(tt, t0, t1); if (x > this.pl + 18 && x < this.W - this.pr - (this.W < 560 ? 84 : 64)) xh += `<text x="${x.toFixed(1)}" y="${this.H - 10}" text-anchor="middle" class="c-tick">${witaKey(new Date(tt), 16).slice(11).replace(':', '.')}</text>`; }
      this.xl.innerHTML = xh + `<text x="${this.W - this.pr - 2}" y="${this.H - 10}" text-anchor="end" class="c-tick c-now">sekarang</text>`;
    } else {
      const cnt = Math.min(n, this.W < 520 ? 4 : 6); let xh = '';
      for (let k = 0; k < cnt; k++) { const i = cnt === 1 ? 0 : Math.round((k * (n - 1)) / (cnt - 1)); xh += `<text x="${xs[i].toFixed(1)}" y="${this.H - 10}" text-anchor="${k === 0 && cnt > 1 ? 'start' : k === cnt - 1 && cnt > 1 ? 'end' : 'middle'}" class="c-tick">${this.pts[i].label}</text>`; }
      this.xl.innerHTML = xh;
    }
    /* kursor hover: garis silang + titik penanda pada tiap seri aktif */
    if (this.hover !== null && this.hover < n) {
      const hx = xs[this.hover];
      this.cross.setAttribute('x1', hx); this.cross.setAttribute('x2', hx); this.cross.setAttribute('y1', this.pt); this.cross.setAttribute('y2', base); this.cross.setAttribute('opacity', 1);
      for (const k of this.active) {
        const Y = METRICS[k].axis === 'left' ? YL : YR, h2 = this.series[k].hdot;
        h2.setAttribute('cx', hx); h2.setAttribute('cy', Y(this.cur[this.hover][k].v)); h2.setAttribute('opacity', 1);
      }
    } else { for (const k of METRIC_KEYS) this.series[k].hdot.setAttribute('opacity', 0); this.cross.setAttribute('opacity', 0); }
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
