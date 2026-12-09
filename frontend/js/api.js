import { num, parseTs, todayWITA, addDays } from './util.js';

const CFG = window.SAMIRA_CONFIG;
/* Prioritas alamat API: ?api=... (disimpan di browser) > config.js.
   Agar alamat tunnel lama tidak "menempel": override hanya berlaku selama API_BASE_URL di config.js belum diganti.
   Begitu config.js diubah (mis. tunnel baru), override lama otomatis dibuang. Buka ?api=reset untuk menghapusnya manual. */
const KEY = 'samira_api';
function normalize(u) {
  let s = String(u || '').trim().replace(/\/+$/, '');
  if (!s) return '';
  if (!/^https?:\/\//i.test(s)) s = 'https://' + s;
  try { const x = new URL(s); if (x.pathname === '/' || x.pathname === '') s = x.origin + '/api'; } catch { return ''; }
  return s;
}
function resolveBase() {
  const cfgUrl = normalize(CFG.API_BASE_URL);
  let b = cfgUrl;
  const q = new URLSearchParams(location.search).get('api'), qn = q && q !== 'reset' ? normalize(q) : '';
  try {
    if (q === 'reset') localStorage.removeItem(KEY);
    else if (qn) localStorage.setItem(KEY, JSON.stringify({ api: qn, cfg: cfgUrl }));
    const raw = localStorage.getItem(KEY);
    if (raw) {
      let o = null; try { o = JSON.parse(raw); } catch { /* format lama */ }
      if (o && o.api && o.cfg === cfgUrl) b = o.api; else localStorage.removeItem(KEY);
    }
  } catch { if (qn) b = qn; /* storage diblokir: ?api= tetap berlaku untuk halaman ini */ }
  return b;
}
export const BASE = resolveBase();

/* PERBAIKAN: tanpa cache:'no-store' (opsi itu membuat browser menambah header Cache-Control/Pragma,
   yang memicu preflight CORS ke tunnel). Pesan error dibuat jelas agar mudah didiagnosis. */
async function get(path, params) {
  const url = new URL(BASE + path);
  if (params) for (const k in params) if (params[k] !== undefined && params[k] !== null && params[k] !== '') url.searchParams.set(k, params[k]);
  const ctl = new AbortController();
  const timer = setTimeout(() => ctl.abort(), CFG.REQUEST_TIMEOUT_MS);
  try {
    const res = await fetch(url, { headers: { Accept: 'application/json' }, signal: ctl.signal });
    if (!res.ok) throw new Error('HTTP ' + res.status + ' dari ' + url.pathname);
    const text = await res.text();
    try { return JSON.parse(text); }
    catch { throw new Error('Respons bukan JSON (tunnel mati / alamat salah): ' + text.slice(0, 60).replace(/\s+/g, ' ')); }
  } catch (e) {
    if (e.name === 'AbortError') throw new Error('Timeout > ' + CFG.REQUEST_TIMEOUT_MS + ' ms ke ' + BASE);
    if (e instanceof TypeError) throw new Error('Gagal terhubung ke ' + BASE + ' (jaringan diblokir / CORS / tunnel mati)');
    throw e;
  } finally { clearTimeout(timer); }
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
