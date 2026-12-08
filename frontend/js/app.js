import { $, $$, esc, nf, ago, fmtDateTime, fmtTime, todayWITA, LiveValue, bindText } from './util.js';
import { api, BASE } from './api.js';
import { classify } from './aq.js';
import { LiveChart, METRICS, METRIC_KEYS, DEFAULT_SET, bucketize, livePoint, LIVE_WINDOW } from './chart.js';
import { initHero } from './hero.js';
import { initMap } from './map.js';
import { initChrome, initContent, slider } from './sections.js';

const CFG = window.SAMIRA_CONFIG;
const S = { stations: [], locs: [], status: [], latest: {}, history: [], period: 'harian', metric: 'air_quality', metrics: DEFAULT_SET.slice(), points: [], filter: 'all', search: '', ready: false, rows: 0 };
let hero, map, chart, lastOk = 0, fails = 0, busy = false, lastSig = '', lastSsig = '', lastLoc = 0, chartReq = 0, lastErr = '';

/* ---------- Gabungkan status perangkat + lokasi (koordinat) ---------- */
function mergeStations() {
  const byName = new Map(S.locs.map((l) => [String(l.location_name).trim().toLowerCase(), l]));
  S.stations = S.status.map((d) => {
    const l = byName.get(String(d.location || '').trim().toLowerCase()) || {};
    return { device_code: d.device_code, device_name: d.device_name, location_name: d.location || d.device_name, online: d.online, is_active: d.is_active, last: d.last,
      address: l.address, latitude: l.latitude ?? NaN, longitude: l.longitude ?? NaN, description: l.description };
  });
}
function aggregate() {
  const all = S.stations.map((s) => S.latest[s.device_code]).filter(Boolean);
  const on = S.stations.filter((s) => s.online).map((s) => S.latest[s.device_code]).filter(Boolean);
  const use = on.length ? on : all; if (!use.length) return null;
  const avg = (k) => use.reduce((a, r) => a + r[k], 0) / use.length;
  return { gas: Math.round(avg('gas')), temp: Math.round(avg('temp') * 10) / 10, hum: Math.round(avg('hum') * 10) / 10, active: on.length, total: S.stations.length, at: new Date(Math.max(...use.map((r) => r.at?.getTime() || 0))), stale: !on.length };
}

/* ---------- Status koneksi ---------- */
function paintConn() {
  const c = $('#conn'), t = $('#conn-text');
  const ok = lastOk && !fails && Date.now() - lastOk < CFG.POLL_MS * 3 + CFG.REQUEST_TIMEOUT_MS;
  c.dataset.state = ok ? 'ok' : 'wait';
  t.textContent = ok ? `Live · diperbarui ${ago(new Date(lastOk))}` : 'Menghubungkan ke server…';
  c.title = '';
}

/* ---------- Stasiun (chip live di samping peta) ---------- */
const stationEls = new Map();
function renderStations() {
  const box = $('#stations'), seen = new Set();
  for (const s of S.stations) {
    seen.add(s.device_code);
    let e = stationEls.get(s.device_code);
    if (!e) {
      const el = document.createElement('button'); el.type = 'button'; el.className = 'st';
      el.innerHTML = '<span class="dot"></span><span class="nm"><b></b><small class="mono"></small></span><span class="gv mono"><i>—</i><small></small></span>';
      el.addEventListener('click', () => { map.focus(s.device_code); });
      const lv = new LiveValue(900); bindText($('i', el), lv, 0, true);
      e = { el, lv, s }; stationEls.set(s.device_code, e); box.appendChild(el);
    }
    e.s = s; const r = S.latest[s.device_code], b = r ? classify(r.gas) : null;
    e.el.classList.toggle('off', !s.online); $('b', e.el).textContent = s.location_name; $('small.mono', e.el).textContent = `${s.device_code} · ${s.online ? 'online' : 'offline'}`;
    e.el.style.setProperty('--pc', b ? b.accent : '#C4A68A'); if (r) { e.lv.set(r.gas); $('.gv small', e.el).textContent = b.key; } e.r = r;
  }
  for (const [k, e] of stationEls) if (!seen.has(k)) { e.el.remove(); stationEls.delete(k); }
  $('#stations-empty').hidden = S.stations.length > 0;
}

/* ---------- Tabel pembacaan (baris dipertahankan; yang baru muncul disorot) ---------- */
const rowEls = new Map();
function renderHistory() {
  const q = S.search.trim().toLowerCase();
  const rows = S.history.filter((r) => !q || [r.location_name, r.device_code, classify(r.gas).key].some((x) => String(x || '').toLowerCase().includes(q))).slice(0, CFG.HISTORY_ROWS);
  const tb = $('#hist-body'), first = !S.rows; S.rows = rows.length || S.rows;
  const keep = new Set(rows.map((r) => r.id));
  for (const [id, el] of rowEls) if (!keep.has(id)) { el.remove(); rowEls.delete(id); }
  let prev = null;
  rows.forEach((r) => {
    let tr = rowEls.get(r.id);
    if (!tr) {
      const b = classify(r.gas); tr = document.createElement('tr'); if (!first) tr.className = 'row-new';
      tr.innerHTML = `<td class="mono">${fmtDateTime(r.at)}</td><td><b>${esc(r.location_name || '—')}</b></td><td class="mono muted">${esc(r.device_code)}</td><td class="mono r"><b>${nf(r.gas)}</b></td><td class="mono r">${nf(r.temp, 1)}°C</td><td class="mono r">${nf(r.hum, 1)}%</td><td class="cat" style="color:${b.accent}">${b.symbol} ${b.key}</td>`;
      rowEls.set(r.id, tr);
    }
    const want = prev ? prev.nextSibling : tb.firstChild;
    if (tr !== want) tb.insertBefore(tr, want);
    prev = tr;
  });
  $('#hist-empty').hidden = rows.length > 0; $('#hist-count').textContent = rows.length;
}

/* ---------- Ringkasan (endpoint /sensor-data/summary) ---------- */
const K = {};
function initKpis() {
  for (const [id, dec] of [['k-total', 0], ['k-today', 0], ['k-avg', 0], ['k-peak', 0]]) { const lv = new LiveValue(1200); lv.v = 0; lv.to = 0; bindText($('#' + id), lv, dec); K[id] = lv; }
}
function renderSummary(all, today) {
  if (all) K['k-total'].set(all.total_readings);
  if (today) { K['k-today'].set(today.total_readings); K['k-avg'].set(today.gas_avg); K['k-peak'].set(today.gas_max); }
}

/* ---------- Grafik (multi-seri: IKU + Gas + Suhu + Kelembapan sekaligus) ---------- */
const stat = {};
function initChartUi() {
  chart = new LiveChart($('#chart'), (i) => readout(i));
  for (const id of ['cs-avg', 'cs-min', 'cs-max']) { const lv = new LiveValue(900); lv.v = 0; lv.to = 0; bindText($('#' + id), lv, 1, false); stat[id] = lv; }
  /* Periode: pilihan tunggal (Langsung jadi yang pertama & utama). */
  const segP = (root, key, cb) => { const b = $$('button', root); b.forEach((x) => x.addEventListener('click', () => { b.forEach((y) => { y.classList.toggle('on', y === x); y.setAttribute('aria-pressed', y === x); }); S[key] = x.dataset.v; cb(); })); slider(root, 'button'); };
  segP($('#seg-period'), 'period', () => loadChart(true));
  /* Metrik: multi-pilih — toggle tiap tombol; wajib minimal satu aktif. */
  const box = $('#seg-metric');
  $$('button', box).forEach((x) => x.addEventListener('click', () => {
    const k = x.dataset.v;
    const next = S.metrics.includes(k) ? S.metrics.filter((m) => m !== k) : S.metrics.concat(k);
    if (!next.length) return; /* jangan kosongkan seluruh pilihan */
    S.metrics = next;
    x.classList.toggle('on', S.metrics.includes(k)); x.setAttribute('aria-pressed', S.metrics.includes(k));
    chart.set(S.points, S.metrics, false, S.period === 'live'); paintStats(); readout(chart.hover); paintLegend();
  }));
  slider(box, 'button');
}
/* Legenda warna seri aktif (titik warna + nama). */
function paintLegend() {
  const lg = $('#chart-legend');
  lg.innerHTML = S.metrics.map((k) => { const m = METRICS[k]; return `<span class="lg"><i style="background:${m.line}"></i>${m.short} <small>(${m.unit})</small></span>`; }).join('');
}
function paintStats() {
  /* statistik periode mengikuti metrik pertama yang aktif */
  const k = S.metrics[0], m = METRICS[k], vals = S.points.map((p) => p[m.v]);
  $$('.cs-u').forEach((e) => (e.textContent = m.unit));
  if (vals.length) { stat['cs-avg'].set(vals.reduce((a, b) => a + b, 0) / vals.length); stat['cs-min'].set(Math.min(...S.points.map((p) => p[m.lo]))); stat['cs-max'].set(Math.max(...S.points.map((p) => p[m.hi]))); }
  const live = S.period === 'live', { start, end } = api.range(live ? 'harian' : S.period);
  $('#cs-range').textContent = live ? '30 menit terakhir' : start === end ? start : `${start} s.d. ${end}`;
  /* judul mengikuti jumlah seri aktif: gabungan atau nama metrik tunggal */
  const names = S.metrics.map((k2) => METRICS[k2].short);
  $('#ch-title').textContent = S.metrics.length === 1 ? METRICS[S.metrics[0]].label : `Tren ${names.join(' · ')} Kota Samarinda`;
  const scope = { harian: '24 jam terakhir per jam (00–23 WITA)', bulanan: '30 hari terakhir per hari', tahunan: '12 bulan terakhir per bulan' }[S.period];
  $('#ch-sub').textContent = live
    ? 'Kota Samarinda · Langsung · 30 menit terakhir · titik baru muncul setiap data masuk (±8 detik)'
    : `Kota Samarinda · ${scope} · aktif: ${names.join(', ')}`;
}
function readout(i) {
  const p = i === null || i === undefined ? S.points[S.points.length - 1] : S.points[i], el = $('#ch-readout');
  if (!p) { el.innerHTML = '<span class="muted">Belum ada data pada rentang ini</span>'; return; }
  const b = classify(p.gas);
  const chips = S.metrics.map((k) => { const m = METRICS[k]; return `<b style="color:${m.line}">${m.short}</b> <b>${nf(p[m.v], m.dec)} ${m.unit}</b> <span class="muted">(${nf(p[m.lo], m.dec)}–${nf(p[m.hi], m.dec)})</span>`; }).join('<i></i>');
  el.innerHTML = `<span class="muted">${esc(p.full)}</span><i></i>${chips}${S.metrics.includes('air_quality') || S.metrics.includes('gas_value') ? `<span style="color:${b.accent};font-weight:700">${b.symbol} ${b.key}</span>` : ''}`;
}
/* Gagal 1× hanya karena jaringan sesaat tidak perlu alarm: tampilkan setelah 2 kali gagal beruntun. */
let chartFails = 0;
async function loadChart(reset) {
  const id = ++chartReq, box = $('#chart-box');
  if (reset) box.classList.add('loading');
  try {
    const live = S.period === 'live';
    let pts;
    if (live) {
      const lt = Object.values(S.latest).sort((a, b) => b.at - a.at)[0];
      const rows = lt ? await api.history(lt.device_code, 230) : []; /* ±30 menit @ 8 dtk */
      pts = rows.filter((r) => r.at).sort((a, b) => a.at - b.at).map(livePoint);
      const last = pts[pts.length - 1]; if (last) pts = pts.filter((p) => p.t >= last.t - LIVE_WINDOW - 5000);
    } else pts = bucketize(await api.chart(S.period), S.period);
    if (id !== chartReq) return;
    S.points = pts; chartFails = 0; $('#chart-err').hidden = true;
    chart.set(S.points, S.metrics, reset, live); paintStats(); readout(chart.hover); paintLegend();
  } catch (e) {
    if (id !== chartReq) return;
    chartFails++;
    const el = $('#chart-err');
    el.textContent = chartFails >= 2
      ? `Gagal memuat data grafik dari API (${chartFails}× beruntun). Menampilkan data terakhir yang tersimpan — dicoba lagi otomatis setiap beberapa detik.`
      : 'Sambungan ke server terputus sesaat — mencoba lagi otomatis.';
    el.hidden = chartFails < 2;
  } finally { if (id === chartReq) box.classList.remove('loading'); }
}

/* ---------- Siklus pengambilan data ---------- */
function render() {
  const ag = aggregate(); hero.update(ag); window.__aq = ag; document.dispatchEvent(new CustomEvent('samira:aq', { detail: ag })); map.sync(S.stations, S.latest); renderStations(); renderHistory();
  const sig = S.stations.map((s) => s.device_code).join('|'), sel = $('#hist-filter');
  if (sel.dataset.sig !== sig) { sel.dataset.sig = sig; sel.innerHTML = `<option value="all">Semua Perangkat (${S.stations.length})</option>` + S.stations.map((s) => `<option value="${esc(s.device_code)}">${esc(s.device_code)} · ${esc(s.device_name)}</option>`).join(''); sel.value = S.filter; }
}
async function refreshData() {
  const devs = S.status.filter((d) => d.last), today = todayWITA();
  const [lat, hist, all, td] = await Promise.all([
    Promise.all(devs.map((d) => api.latestOf(d).catch(() => S.latest[d.device_code] || null))),
    api.history(S.filter === 'all' ? undefined : S.filter, 30).catch(() => S.history),
    api.summary().catch(() => null), api.summary(today, today).catch(() => null)]);
  S.latest = {}; lat.forEach((r) => r && (S.latest[r.device_code] = r)); S.history = hist;
  render(); renderSummary(all, td); loadChart(false);
}
async function tick() {
  if (busy) return; busy = true;
  try {
    const [status, lt] = await Promise.all([api.status(), api.latest()]);
    S.status = status;
    if (!S.ready || Date.now() - lastLoc > 60000) { S.locs = await api.locations().catch(() => S.locs); lastLoc = Date.now(); }
    mergeStations();
    const sig = lt ? `${lt.device_code}|${lt.at?.getTime()}|${lt.gas}` : 'none', ss = status.map((s) => s.device_code + s.status).join(',');
    if (!S.ready || sig !== lastSig) { lastSig = sig; await refreshData(); } else if (ss !== lastSsig) render();
    lastSsig = ss; S.ready = true; lastOk = Date.now(); fails = 0; lastErr = '';
  } catch (e) { fails++; lastErr = e?.message || String(e); } finally { busy = false; paintConn(); setTimeout(tick, document.hidden ? CFG.POLL_HIDDEN_MS : Math.min(CFG.POLL_MS * 2 ** Math.min(fails, 3), 30000)); }
}

/* ---------- Mulai ---------- */
import('./culture.js'); initChrome(); initContent(); hero = initHero(); map = initMap($('#map')); initKpis(); initChartUi();
$('#hist-filter').addEventListener('change', async (e) => { S.filter = e.target.value; try { S.history = await api.history(S.filter === 'all' ? undefined : S.filter, 30); } catch {} rowEls.forEach((el) => el.remove()); rowEls.clear(); S.rows = 0; renderHistory(); });
$('#hist-search').addEventListener('input', (e) => { S.search = e.target.value; renderHistory(); });
$('#api-url').textContent = BASE;
document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });
addEventListener('online', tick);
setInterval(() => { paintConn(); stationEls.forEach((e) => { if (e.r) $('small.mono', e.el).textContent = `${e.s.device_code} · ${e.s.online ? 'online' : 'offline'} · ${ago(e.r.at)}`; }); }, 1000);
paintConn(); tick();
