export const TZ = 'Asia/Makassar';
export const REDUCED = matchMedia('(prefers-reduced-motion: reduce)').matches;
export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];
export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export const num = (v, d = 0) => (v === null || v === undefined || v === '' || !isFinite(Number(v)) ? d : Number(v));

/* Waktu dari Laravel: ISO UTC ("...Z"), "YYYY-MM-DD HH:MM:SS" (dianggap WITA) atau "YYYY-MM-DD". */
export function parseTs(v) {
  if (!v) return null;
  if (v instanceof Date) return v;
  let s = String(v).trim();
  if (/^\d{4}-\d{2}-\d{2}$/.test(s)) s += 'T00:00:00+08:00';
  else if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2}(\.\d+)?)?$/.test(s)) s = s.replace(' ', 'T') + '+08:00';
  const d = new Date(s);
  return isNaN(d) ? null : d;
}
const shift = (d) => new Date(d.getTime() + 8 * 3600e3); // pakai getUTC* untuk komponen WITA
export const witaKey = (d, len = 16) => shift(d).toISOString().slice(0, len).replace('T', ' ');
export const todayWITA = () => shift(new Date()).toISOString().slice(0, 10);
export function addDays(dateStr, n) {
  const d = new Date(dateStr + 'T00:00:00Z');
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}
const fDT = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false });
const fT = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
const fD = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, day: '2-digit', month: 'short' });
const fM = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, month: 'short', year: '2-digit' });
export const fmtDateTime = (d) => (d ? fDT.format(d).replace(',', '') + ' WITA' : '—');
export const fmtTime = (d) => (d ? fT.format(d).replace(/:/g, '.') : '—');
export const fmtShortDate = (d) => fD.format(d);
export const fmtMonth = (d) => fM.format(d);
export const nf = (v, dec = 0) => Number(v).toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
export function ago(d) {
  if (!d) return '—';
  const s = Math.max(0, Math.round((Date.now() - d.getTime()) / 1000));
  if (s < 5) return 'baru saja';
  if (s < 60) return `${s} dtk lalu`;
  if (s < 3600) return `${Math.floor(s / 60)} mnt lalu`;
  if (s < 86400) return `${Math.floor(s / 3600)} jam lalu`;
  return `${Math.floor(s / 86400)} hari lalu`;
}

/* Warna & easing */
export const hex2rgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
export const mix = (a, b, t) => a.map((v, i) => Math.round(v + (b[i] - v) * t));
export const rgb = (c) => `rgb(${c[0]},${c[1]},${c[2]})`;
export const easeOut = (t) => 1 - Math.pow(1 - t, 3);
export const easeExpo = (t) => (t === 1 ? 1 : 1 - Math.pow(2, -10 * t));

/* Nilai yang bergerak halus dari angka lama ke angka baru (tidak pernah mulai dari nol). */
export class LiveValue {
  constructor(dur = 1000) { this.v = null; this.to = null; this.dur = dur; this.raf = 0; this.subs = []; }
  on(fn) { this.subs.push(fn); if (this.v !== null) fn(this.v); return this; }
  emit() { for (const f of this.subs) f(this.v); }
  set(target) {
    if (target === null || target === undefined || !isFinite(target)) return;
    if (this.v === null || REDUCED) { this.v = this.to = target; this.emit(); return; }
    if (target === this.to) return;
    this.to = target;
    cancelAnimationFrame(this.raf);
    const from = this.v, t0 = performance.now();
    const step = (now) => {
      const p = Math.min(1, (now - t0) / this.dur);
      this.v = from + (target - from) * easeExpo(p);
      this.emit();
      if (p < 1) this.raf = requestAnimationFrame(step);
    };
    this.raf = requestAnimationFrame(step);
  }
}
/* Tampilkan LiveValue sebagai teks; sorot singkat saat nilai target berubah. */
export function bindText(el, lv, dec = 0, flash = true) {
  let last = null;
  lv.on((v) => { el.textContent = nf(v, dec); });
  const set = lv.set.bind(lv);
  lv.set = (t) => {
    if (flash && last !== null && t !== last) { el.classList.remove('tick'); void el.offsetWidth; el.classList.add('tick'); }
    last = t; set(t);
  };
  return lv;
}
export const NS = 'http://www.w3.org/2000/svg';
export function svgEl(tag, attrs = {}, parent) {
  const e = document.createElementNS(NS, tag);
  for (const k in attrs) e.setAttribute(k, attrs[k]);
  if (parent) parent.appendChild(e);
  return e;
}

/* Format tanggal panjang untuk judul grafik. */
const fLD = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const fWD = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, weekday: 'short' });
const fMY = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, month: 'long', year: 'numeric' });
const fMS = new Intl.DateTimeFormat('id-ID', { timeZone: TZ, month: 'short' });
export const fmtLongDate = (d) => fLD.format(d);
export const fmtWeekday = (d) => fWD.format(d).replace('.', '');
export const fmtMonthYear = (d) => fMY.format(d);
export const fmtMonthShort = (d) => fMS.format(d).replace('.', '');
