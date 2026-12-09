import { $, $$, esc, nf, ago, fmtDateTime, fmtTime, todayWITA, addDays, parseTs, fmtLongDate, fmtWeekday, fmtMonthShort, LiveValue, bindText } from './util.js';
import { api, BASE } from './api.js';
import { classify, aqi, BANDS } from './aq.js';
import { LiveChart, METRICS, bucketize, agg, view, livePoint, LIVE_WINDOW } from './chart.js';
import { BarChart, CMP } from './compare.js';
import { initHero } from './hero.js';
import { initMap } from './map.js';
import { initChrome, initContent, slider } from './sections.js';

const CFG = window.SAMIRA_CONFIG;
const S = { stations: [], locs: [], status: [], latest: {}, history: [], period: 'live', metric: 'air_quality', points: [], vw: { live: true }, cmp: 'gas', days: 7, liveN: 0, filter: 'all', search: '', ready: false, rows: 0 };
let hero, map, chart, bars, cmpReq = 0, lastOk = 0, fails = 0, busy = false, lastSig = '', lastSsig = '', lastLoc = 0, chartReq = 0, lastErr = '', needRefresh = false, lastRefresh = 0;
/* Satu bagian UI yang error tidak boleh menjatuhkan bagian lain (sebelumnya error peta membuat KPI/grafik berhenti dan status "Menghubungkan" terus). */
const safe = (name, fn) => { try { return fn(); } catch (e) { console.error('[SAMIRA] ' + name, e); } };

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
/* Terjemahan error teknis -> penyebab yang bisa ditindaklanjuti (ditampilkan di layar agar mudah didiagnosis). */
function why(e) {
  if (!e) return '';
  if (/Failed to fetch|NetworkError|Load failed/i.test(e)) return 'alamat API tidak terjangkau / diblokir CORS';
  if (/abort/i.test(e)) return 'server tidak merespons (timeout)';
  if (/HTTP 530|HTTP 52\d|HTTP 502|HTTP 504/.test(e)) return 'tunnel/server mati (' + e + ')';
  if (/HTTP 404/.test(e)) return 'alamat API salah, endpoint tidak ditemukan (404)';
  if (/Invalid URL|URL/i.test(e)) return 'alamat API tidak valid';
  return e;
}
function paintConn() {
  const c = $('#conn'), t = $('#conn-text');
  /* "Live" selama koneksi terakhir berhasil dan belum gagal 2x berturut-turut. */
  const ok = !!lastOk && fails < 2;
  c.dataset.state = ok ? 'ok' : 'wait';
  t.textContent = ok ? `Live · diperbarui ${ago(new Date(lastOk))}` : `${lastOk ? 'Koneksi terputus' : 'Menghubungkan ke server'}${fails ? ' · ' + why(lastErr) : ''}…`;
  c.title = ok ? '' : `API: ${BASE}\n${lastErr}`;
  const help = $('#api-help'); if (help) help.hidden = ok || fails < 2;   // panel bantuan menampilkan alamat API yang sedang dipakai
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

/* ---------- Sumber data grafik ----------
   Query berat (harian/bulanan/tahunan/perbandingan) di-cache sebentar; pembacaan baru dari perangkat yang MENYALA
   ditambahkan langsung ke grafik tanpa menunggu query ulang, sehingga semua grafik tetap live dan ringan. */
const FEED_TTL = { harian: 30e3, bulanan: 60e3, tahunan: 120e3, cmp: 60e3 };
const feeds = { main: { key: '', at: 0, seq: 0, rows: [] }, cmp: { key: '', at: 0, seq: 0, rows: [] } };
const pend = [], seen = new Set(); let seq = 0;
const asRow = (r) => ({ t: r.at, gas: r.gas, gmin: r.gas, gmax: r.gas, temp: r.temp, tmin: r.temp, tmax: r.temp, hum: r.hum, hmin: r.hum, hmax: r.hum, n: 1 });
function collect() {
  for (const s of S.stations) {
    if (!s.online) continue;
    const r = S.latest[s.device_code]; if (!r?.at || seen.has(r.id)) continue;
    seen.add(r.id); pend.push({ seq: ++seq, row: asRow(r) });
  }
  if (pend.length > 1500) pend.splice(0, pend.length - 1500);
  if (seen.size > 3000) for (const k of [...seen].slice(0, 1000)) seen.delete(k);
}
async function feedRows(f, key, ttl, fetcher) {
  if (f.key !== key || Date.now() - f.at > ttl) { const sq = seq; f.rows = await fetcher(); f.key = key; f.at = Date.now(); f.seq = sq; }
  return f.rows.concat(pend.filter((p) => p.seq > f.seq).map((p) => p.row));
}
/* Mode Langsung: rata-rata pembacaan semua perangkat yang menyala, per slot 10 detik.
   Riwayat diambil dari server paling sering tiap 30 dtk; selebihnya pembacaan baru ditambahkan dari data yang sudah masuk (ringan untuk server).
   Jika SEMUA permintaan gagal, error dilempar (grafik lama dipertahankan) — bukan dianggap "tidak ada data". */
const liveFeed = { at: 0, seq: 0, rows: [] };
async function liveRows() {
  const on = S.stations.filter((s) => s.online); S.liveN = on.length;
  if (!on.length) return [];
  if (!liveFeed.rows.length || Date.now() - liveFeed.at > 30e3) {
    const sq = seq, res = await Promise.allSettled(on.map((s) => api.history(s.device_code, 45)));
    const ok = res.filter((r) => r.status === 'fulfilled');
    if (!ok.length) throw res[0].reason || new Error('riwayat gagal');
    liveFeed.rows = ok.flatMap((r) => r.value).filter((r) => r?.at); liveFeed.at = Date.now(); liveFeed.seq = sq;
  }
  const have = new Set(liveFeed.rows.map((r) => r.at.getTime() + r.gas));
  const extra = pend.filter((p) => p.seq > liveFeed.seq).map((p) => ({ at: new Date(p.row.t), gas: p.row.gas, temp: p.row.temp, hum: p.row.hum })).filter((r) => !have.has(r.at.getTime() + r.gas));
  const rows = liveFeed.rows.concat(extra);
  if (!rows.length) return [];
  const end = Math.max(...rows.map((r) => r.at.getTime())), slots = new Map();
  for (const r of rows) {
    const t = r.at.getTime(); if (t < end - LIVE_WINDOW - 10e3) continue;
    const k = Math.floor(t / 10e3), b = slots.get(k) || { n: 0, t: 0, gas: 0, temp: 0, hum: 0 };
    b.n++; b.t += t; b.gas += r.gas; b.temp += r.temp; b.hum += r.hum; slots.set(k, b);
  }
  return [...slots.entries()].sort((a, b) => a[0] - b[0]).map(([, b]) => livePoint({ at: new Date(b.t / b.n), gas: b.gas / b.n, temp: b.temp / b.n, hum: b.hum / b.n, n: b.n }));
}

/* ---------- Grafik utama ---------- */
const stat = {};
const seg = (root, key, cb) => { const b = $$('button', root); b.forEach((x) => x.addEventListener('click', () => { b.forEach((y) => { y.classList.toggle('on', y === x); y.setAttribute('aria-pressed', y === x); }); S[key] = x.dataset.v; cb(); })); slider(root, 'button'); };
function initChartUi() {
  chart = new LiveChart($('#chart'), (i) => readout(i));
  for (const id of ['cs-avg', 'cs-min', 'cs-max']) { const lv = new LiveValue(900); lv.v = 0; lv.to = 0; bindText($('#' + id), lv, 1, false); stat[id] = lv; }
  seg($('#seg-period'), 'period', () => loadChart(true));
  seg($('#seg-metric'), 'metric', () => { chart.set(S.points, S.metric, false, S.vw); paintStats(); readout(null); });
}
function paintStats() {
  const m = METRICS[S.metric], P = S.points, p = S.period, live = p === 'live', N = P.reduce((a, q) => a + q.n, 0), vw = live ? null : view(p);
  $$('.cs-u').forEach((e) => (e.textContent = m.unit));
  if (P.length) {
    const w = (k) => P.reduce((a, q) => a + q[k] * q.n, 0) / N;
    stat['cs-avg'].set(S.metric === 'air_quality' ? aqi(w('gas')) : w(m.v)); stat['cs-min'].set(Math.min(...P.map((q) => q[m.lo]))); stat['cs-max'].set(Math.max(...P.map((q) => q[m.hi])));
  }
  const act = S.stations.filter((s) => s.online).length, today = parseTs(todayWITA());
  const rng = live ? '5 menit terakhir' : { harian: '00.00–24.00 WITA', bulanan: `Bulan ${fmtMonthShort(today)} ${today.getUTCFullYear()}`, tahunan: `Jan–Des ${today.getUTCFullYear()}` }[p];
  $('#cs-range').innerHTML = `<b>${rng}</b><br><span class="muted">${nf(N)} pembacaan · ${act} perangkat aktif</span>`;
  $('#ch-title').textContent = m.label;
  $('#ch-badge').innerHTML = `<i class="ld" aria-hidden="true"></i>${live ? 'Langsung · 5 menit terakhir' : vw.badge}`;
  $('#ch-sub').textContent = live ? `Kota Samarinda · rata-rata ${act} perangkat yang menyala · titik baru muncul setiap data masuk (±8 detik)`
    : `Kota Samarinda · ${vw.title} · rentang per ${{ harian: 'jam', bulanan: 'hari', tahunan: 'bulan' }[p]} · rata-rata dari perangkat yang menyala · ${m.sub}`;
}
function readout(i) {
  const p = i === null || i === undefined ? S.points[S.points.length - 1] : S.points[i], m = METRICS[S.metric], el = $('#ch-readout');
  if (!p) { el.innerHTML = '<span class="muted">Belum ada data pada rentang ini</span>'; return; }
  const b = classify(p.gas);
  el.innerHTML = `<span class="muted">${esc(p.full)}</span><i></i><b>${nf(p[m.v], m.dec)} ${m.unit}</b>${S.metric === 'air_quality' ? `<span style="color:${b.accent};font-weight:700">${b.symbol} ${b.key}</span>` : ''}<span class="muted">Min ${nf(p[m.lo], m.dec)} · Maks ${nf(p[m.hi], m.dec)}</span>`;
}
async function loadChart(reset) {
  const id = ++chartReq, box = $('#chart-box'), p = S.period;
  if (reset) box.classList.add('loading');
  try {
    let pts, vw;
    if (p === 'live') { pts = await liveRows(); vw = { live: true }; chart.emptyText = S.liveN ? 'Menunggu data dari perangkat…' : 'Tidak ada perangkat yang sedang menyala'; }
    else { pts = bucketize(await feedRows(feeds.main, p + todayWITA(), FEED_TTL[p], () => api.chart(p)), p); vw = { fixed: view(p) }; chart.emptyText = 'Belum ada data pada rentang ini'; }
    if (id !== chartReq) return;
    S.points = pts; S.vw = vw; chart.set(pts, S.metric, reset, vw); paintStats(); readout(chart.hover);
    $('#chart-err').hidden = true;
  } catch (e) { needRefresh = true; if (id === chartReq) $('#chart-err').hidden = false; } finally { if (id === chartReq) box.classList.remove('loading'); }
}

/* ---------- Perbandingan rata-rata harian (grafik batang) ---------- */
function initCmpUi() {
  bars = new BarChart($('#cmp'));
  seg($('#seg-cmp'), 'cmp', () => loadCmp(true));
}
async function loadCmp(reset) {
  const id = ++cmpReq, box = $('#cmp-box'), days = +S.days, P = CMP[S.cmp];
  if (reset) box.classList.add('loading');
  try {
    const rows = await feedRows(feeds.cmp, 'c' + days + todayWITA(), FEED_TTL.cmp, () => api.chart('days', days));
    if (id !== cmpReq) return;
    const by = new Map(agg(rows, 'd').map((p) => [p.day, p])), { start, end } = api.range('days', days), items = [];
    for (let d = start; d <= end; d = addDays(d, 1)) { const p = by.get(d), t = parseTs(d); items.push({ day: d, wd: fmtWeekday(t), dn: String(+d.slice(8)), mon: fmtMonthShort(t), full: fmtLongDate(t), v: p ? p[P.key] : null, n: p ? p.n : 0, today: d === end }); }
    const has = items.filter((i) => i.v !== null), N = has.reduce((a, i) => a + i.n, 0), avg = N ? has.reduce((a, i) => a + i.v * i.n, 0) / N : null;
    bars.set(items, S.cmp, reset, avg);
    const hi = has.length ? has.reduce((a, i) => (i.v > a.v ? i : a)) : null, lo = has.length ? has.reduce((a, i) => (i.v < a.v ? i : a)) : null, u = P.unit ? ' ' + P.unit : '';
    const dl = (i) => (i ? `${fmtWeekday(parseTs(i.day))}, ${+i.day.slice(8)} ${fmtMonthShort(parseTs(i.day))}` : '—');
    $('#cm-avg').textContent = avg === null ? '—' : nf(avg, P.dec) + u; $('#cm-hi').textContent = hi ? nf(hi.v, P.dec) + u : '—'; $('#cm-lo').textContent = lo ? nf(lo.v, P.dec) + u : '—';
    $('#cm-hi-d').textContent = dl(hi); $('#cm-lo-d').textContent = dl(lo); $('#cm-n').innerHTML = `<b>${has.length}</b> dari ${items.length} hari`;
    $('#cmp-sub').textContent = `${P.name} per hari · 7 hari terakhir (${dl(items[0])} s.d. hari ini) · batang hari ini bergerak live mengikuti data masuk`;
    $('#cmp-legend').innerHTML = S.cmp === 'gas' ? BANDS.map((b) => `<span style="--c:${b.accent}"><i></i>${b.key} <small>${b.range}</small></span>`).join('') : '<span class="plain">Garis putus-putus = rata-rata periode · batang bergaris tebal = hari ini</span>';
    $('#cmp-err').hidden = true;
  } catch (e) { needRefresh = true; if (id === cmpReq) $('#cmp-err').hidden = false; } finally { if (id === cmpReq) box.classList.remove('loading'); }
}

/* ---------- Siklus pengambilan data ---------- */
function render() {
  const ag = aggregate();
  safe('hero', () => { hero.update(ag); window.__aq = ag; document.dispatchEvent(new CustomEvent('samira:aq', { detail: ag })); });
  safe('peta', () => map.sync(S.stations, S.latest));
  safe('stasiun', renderStations); safe('tabel', renderHistory);
  safe('filter', () => {
    const sig = S.stations.map((s) => s.device_code).join('|'), sel = $('#hist-filter');
    if (sel.dataset.sig !== sig) { sel.dataset.sig = sig; sel.innerHTML = `<option value="all">Semua Perangkat (${S.stations.length})</option>` + S.stations.map((s) => `<option value="${esc(s.device_code)}">${esc(s.device_code)} · ${esc(s.device_name)}</option>`).join(''); sel.value = S.filter; }
  });
}
async function refreshData() {
  const devs = S.status.filter((d) => d.last), today = todayWITA();
  needRefresh = false; lastRefresh = Date.now();
  const miss = () => { needRefresh = true; return null; };
  const [lat, hist, all, td] = await Promise.all([
    Promise.all(devs.map((d) => api.latestOf(d).catch(() => { needRefresh = true; return S.latest[d.device_code] || null; }))),
    api.history(S.filter === 'all' ? undefined : S.filter, 30).catch(() => { needRefresh = true; return S.history; }),
    api.summary().catch(miss), api.summary(today, today).catch(miss)]);
  S.latest = {}; lat.forEach((r) => r && (S.latest[r.device_code] = r)); S.history = hist;
  safe('collect', collect); render(); safe('ringkasan', () => renderSummary(all, td)); loadChart(false); loadCmp(false);
}
async function tick() {
  if (busy) return; busy = true;
  try {
    /* Lokasi diminta paralel (tidak lagi menahan tampilan pertama). */
    const wantLoc = !S.ready || Date.now() - lastLoc > 60000;
    const [status, lt, locs] = await Promise.all([api.status(), api.latest(), wantLoc ? api.locations().catch(() => S.locs) : S.locs]);
    S.status = status; if (wantLoc) { S.locs = locs; lastLoc = Date.now(); }
    lastOk = Date.now(); fails = 0; lastErr = '';           // server terjangkau -> status "Live" langsung, apa pun yang terjadi pada UI
    mergeStations();
    const sig = lt ? `${lt.device_code}|${lt.at?.getTime()}|${lt.gas}` : 'none', ss = status.map((s) => s.device_code + s.status).join(',');
    const retry = needRefresh && Date.now() - lastRefresh > 15000;   // ada bagian (ringkasan/grafik) yang gagal -> coba lagi walau data belum berubah
    if (!S.ready || sig !== lastSig || retry) { lastSig = sig; S.ready = true; await refreshData().catch((e) => console.error('[SAMIRA] refreshData', e)); } else if (ss !== lastSsig) render();
    lastSsig = ss; S.ready = true;
  } catch (e) { fails++; lastErr = e?.message || String(e); console.warn('[SAMIRA] gagal menghubungi server:', lastErr); } finally { busy = false; paintConn(); setTimeout(tick, document.hidden ? CFG.POLL_HIDDEN_MS : Math.min(CFG.POLL_MS * 2 ** Math.min(fails, 2), 15000)); }
}

/* ---------- Mulai ---------- */
import('./culture.js'); initChrome(); initContent(); hero = initHero(); map = initMap($('#map')); initKpis(); initChartUi(); initCmpUi();
$('#hist-filter').addEventListener('change', async (e) => { S.filter = e.target.value; try { S.history = await api.history(S.filter === 'all' ? undefined : S.filter, 30); } catch {} rowEls.forEach((el) => el.remove()); rowEls.clear(); S.rows = 0; renderHistory(); });
$('#hist-search').addEventListener('input', (e) => { S.search = e.target.value; renderHistory(); });
$('#api-help').innerHTML = `<span>Alamat API yang sedang dipakai: <code id="api-url"></code></span><br><span>Ubah di <code>js/config.js</code> → <code>API_BASE_URL</code>, atau uji sementara dengan <code>?api=https://alamat-anda/api</code> pada URL.</span>`; $('#api-url').textContent = BASE;
document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });
addEventListener('online', tick);
setInterval(() => { paintConn(); stationEls.forEach((e) => { if (e.r) $('small.mono', e.el).textContent = `${e.s.device_code} · ${e.s.online ? 'online' : 'offline'} · ${ago(e.r.at)}`; }); }, 1000);
paintConn(); tick();
