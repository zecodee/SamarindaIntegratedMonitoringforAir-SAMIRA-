import { num, parseTs, todayWITA, addDays } from './util.js';

const CFG = window.SAMIRA_CONFIG;
/* Alamat API: config.js SELALU dipakai. Satu-satunya pengecualian: ?api=https://alamat/api pada URL halaman (hanya untuk kunjungan itu, tidak disimpan).
   Alamat lama yang dulu tersimpan di localStorage dibersihkan, supaya tidak mengalahkan config.js lagi. */
function resolveBase() {
  let b = CFG.API_BASE_URL;
  try { localStorage.removeItem('samira_api'); } catch { /* storage dapat diblokir */ }
  try { const q = new URLSearchParams(location.search).get('api'); if (q && q !== 'reset') b = q; } catch { /* abaikan */ }
  b = String(b || '').trim().replace(/\/+$/, '');
  /* Jika hanya domain tanpa path (mis. https://xxx.trycloudflare.com), tambahkan /api otomatis. */
  try { if (new URL(b).pathname === '/') b += '/api'; } catch { /* URL tidak valid -> ditampilkan sebagai error di layar */ }
  return b;
}
export const BASE = resolveBase();

/* Satu kali percobaan ulang untuk gangguan jaringan/timeout/5xx (GET aman diulang). Error 4xx tidak diulang. */
async function once(url) {
  const ctl = new AbortController();
  const timer = setTimeout(() => ctl.abort(), CFG.REQUEST_TIMEOUT_MS);
  try {
    const res = await fetch(url, { headers: { Accept: 'application/json' }, signal: ctl.signal, cache: 'no-store' });
    if (!res.ok) { const e = new Error('HTTP ' + res.status); e.status = res.status; throw e; }
    return await res.json();
  } finally { clearTimeout(timer); }
}
/* Batasi permintaan bersamaan (maks 3). Server PHP bawaan (php artisan serve) memproses satu permintaan sekali waktu;
   puluhan permintaan sekaligus membuat antrean, timeout, lalu dibatalkan browser ("context canceled" di cloudflared). */
const MAX_PARALLEL = 3; let active = 0; const waiters = [];
const acquire = () => (active < MAX_PARALLEL ? (active++, Promise.resolve()) : new Promise((r) => waiters.push(r)));
const release = () => { const n = waiters.shift(); if (n) n(); else active--; };
async function get(path, params) {
  await acquire();
  try { return await getNow(path, params); } finally { release(); }
}
async function getNow(path, params) {
  const url = new URL(BASE + path);
  if (params) for (const k in params) if (params[k] !== undefined && params[k] !== null && params[k] !== '') url.searchParams.set(k, params[k]);
  try { return await once(url); }
  catch (e) {
    if (e.status && e.status < 500) throw e;
    await new Promise((r) => setTimeout(r, 600));
    return once(url);
  }
}

const reading = (r, dev) => r && ({
  id: r.id,
  device_code: r.device?.device_code ?? r.device_code ?? dev?.device_code,
  device_name: r.device?.device_name ?? r.device_name ?? dev?.device_name,
  location_name: r.device?.location?.location_name ?? r.location ?? dev?.location,
  gas: num(r.gas_value), temp: num(r.temperature), hum: num(r.humidity),
  at: parseTs(r.recorded_at),
});

export const api = {
  async status() {
    const j = await get('/system/status');
    return (j.data || []).map((d) => ({ ...d, last: parseTs(d.last_reading), online: d.status === 'ONLINE' }));
  },
  async locations() {
    const j = await get('/locations');
    return (j.data || []).map((l) => ({ ...l, latitude: num(l.latitude, NaN), longitude: num(l.longitude, NaN) }));
  },
  async latest() {
    const j = await get('/sensor-data/latest');
    return j.data ? reading(j.data) : null;
  },
  async latestOf(dev) {
    const j = await get('/sensor-data/history', { device_code: dev.device_code, per_page: 1 });
    return j.data?.[0] ? reading(j.data[0], dev) : null;
  },
  async history(deviceCode, perPage) {
    const j = await get('/sensor-data/history', { device_code: deviceCode, per_page: perPage });
    return (j.data || []).map((r) => reading(r));
  },
  async summary(start, end) {
    const j = await get('/sensor-data/summary', { start_date: start, end_date: end });
    const d = j.data || {};
    return Object.fromEntries(Object.entries(d).map(([k, v]) => [k, num(v)]));
  },
  /* Rentang kalender saat ini (WITA): hari ini, bulan ini (tgl 1 s.d. hari ini), tahun ini (1 Jan s.d. hari ini), atau N hari terakhir.
     Aturan backend: 1 hari = data mentah, 2–31 hari = per jam, >31 = per hari. Pengelompokan akhir dilakukan di chart.js. */
  range(period, days) {
    const end = todayWITA();
    if (period === 'days') return { start: addDays(end, -(days - 1)), end };
    return { start: period === 'harian' ? end : period === 'bulanan' ? end.slice(0, 8) + '01' : end.slice(0, 4) + '-01-01', end };
  },
  async chart(period, days) {
    const { start, end } = api.range(period, days);
    const j = await get('/sensor-data/chart', { start_date: start, end_date: end });
    return (j.data || []).map((r) => ({
      t: parseTs(r.period),
      gas: num(r.gas_avg), gmin: num(r.gas_min, num(r.gas_avg)), gmax: num(r.gas_max, num(r.gas_avg)),
      temp: num(r.temperature_avg), tmin: num(r.temperature_min, num(r.temperature_avg)), tmax: num(r.temperature_max, num(r.temperature_avg)),
      hum: num(r.humidity_avg), hmin: num(r.humidity_min, num(r.humidity_avg)), hmax: num(r.humidity_max, num(r.humidity_avg)),
      n: Math.max(1, num(r.total_readings, 1)),
    })).filter((r) => r.t);
  },
};
