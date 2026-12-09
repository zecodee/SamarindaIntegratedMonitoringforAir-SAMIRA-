import { esc, nf, fmtDateTime, ago } from './util.js';
import { classify } from './aq.js';

const CENTER = [-0.4966, 117.1422];
const pin = (s, r, online) => {
  const b = r ? classify(r.gas) : null, col = b ? b.accent : '#C4A68A';
  return `<div class="pin ${online ? 'live' : 'off'}" style="--pc:${col}"><span class="ring"></span><div class="bub">${r ? nf(r.gas) : '—'}</div><div class="tag">${esc(s.device_code)}</div></div>`;
};
const popup = (s, r, online) => `<div class="pop"><p class="mono teal">${esc(s.device_code)} · <span class="${online ? 'ok' : 'bad'}">${online ? 'ONLINE' : 'OFFLINE'}</span></p><p class="pt">${esc(s.location_name || s.device_name)}</p>${s.address ? `<p class="pa">${esc(s.address)}</p>` : ''}${r ? `<div class="pg"><div><span>Gas</span><b>${nf(r.gas)}</b></div><div><span>Suhu</span><b>${nf(r.temp, 1)}°C</b></div><div><span>Lembap</span><b>${nf(r.hum, 0)}%</b></div></div><p class="mono pn">${classify(r.gas).symbol} ${classify(r.gas).key} · ${ago(r.at)}</p>` : '<p class="pa">Belum ada pembacaan.</p>'}</div>`;

/* ---------- Pemuat Leaflet tahan gagal (cdnjs → jsDelivr → unpkg) ---------- */
const LEAFLET_JS = [
  'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js',
  'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',
  'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
];
const LEAFLET_CSS = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';
const loadScript = (src) => new Promise((res, rej) => {
  const s = document.createElement('script'); s.src = src; s.async = true;
  s.onload = res; s.onerror = () => rej(new Error('gagal memuat ' + src)); document.head.appendChild(s);
});
async function ensureLeaflet() {
  if (window.L?.map) return;
  let lastErr;
  for (const u of LEAFLET_JS) {
    try {
      await loadScript(u);
      if (window.L?.map) {
        const l = document.createElement('link'); l.rel = 'stylesheet'; l.href = LEAFLET_CSS; document.head.appendChild(l); /* CSS cadangan, ikut dimuat bila CDN utama bermasalah */
        return;
      }
    } catch (e) { lastErr = e; }
  }
  throw lastErr || new Error('Leaflet tidak tersedia');
}

/* Penyedia ubin peta: OpenStreetMap, otomatis pindah ke cadangan bila ubin terus gagal dimuat. */
const TILES = [
  { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', opt: { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 } },
  { url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', opt: { attribution: '&copy; OpenStreetMap contributors &copy; CARTO', maxZoom: 19, subdomains: 'abcd' } },
];

function leafletMap(el) {
  const map = L.map(el, { center: CENTER, zoom: 14, scrollWheelZoom: false });
  let ti = 0, layer = null, bad = 0, good = 0;
  const addTiles = () => {
    if (layer) map.removeLayer(layer);
    layer = L.tileLayer(TILES[ti].url, TILES[ti].opt).addTo(map);
    layer.on('tileload', () => { good++; });
    layer.on('tileerror', () => { if (++bad >= 6 && !good && ti < TILES.length - 1) { ti++; bad = 0; addTiles(); } });
  };
  addTiles();
  const markers = new Map(); let fitted = false, touched = false, pts = null;
  el.addEventListener('pointerdown', () => { touched = true; }, { passive: true });
  const fit = () => { if (!pts) return; pts.length > 1 ? map.fitBounds(L.latLngBounds(pts), { padding: [48, 48], maxZoom: 15 }) : map.setView(pts[0], 15); };
  /* Kontainer peta sering berukuran 0 saat dibuat (animasi reveal / font belum siap) — hitung ulang saat ukuran berubah. */
  if (window.ResizeObserver) new ResizeObserver(() => { map.invalidateSize(); if (!touched) fit(); }).observe(el);
  setTimeout(() => map.invalidateSize(), 400); setTimeout(() => map.invalidateSize(), 1800);
  return {
    /* Marker dibuat sekali; selanjutnya hanya teks & warna yang diperbarui (tanpa menggambar ulang). */
    sync(stations, latest) {
      const seen = new Set();
      for (const s of stations) {
        if (!isFinite(s.latitude) || !isFinite(s.longitude)) continue;
        const r = latest[s.device_code], key = s.device_code; seen.add(key);
        let m = markers.get(key);
        if (!m) {
          const icon = L.divIcon({ className: 'pin-wrap', html: pin(s, r, s.online), iconSize: [96, 52], iconAnchor: [48, 15], popupAnchor: [0, -14] });
          m = { mk: L.marker([s.latitude, s.longitude], { icon }).addTo(map), s, r, on: s.online };
          m.mk.bindPopup(() => popup(m.s, m.r, m.on), { className: 'samira-popup' });
          markers.set(key, m);
        } else {
          m.s = s; m.r = r; m.on = s.online;
          const root = m.mk.getElement()?.querySelector('.pin');
          if (root) { const b = r ? classify(r.gas) : null; root.style.setProperty('--pc', b ? b.accent : '#C4A68A'); root.classList.toggle('live', s.online); root.classList.toggle('off', !s.online); root.querySelector('.bub').textContent = r ? nf(r.gas) : '—'; }
          if (m.mk.isPopupOpen()) m.mk.getPopup().setContent(popup(m.s, m.r, m.on));
        }
      }
      for (const [k, m] of markers) if (!seen.has(k)) { m.mk.remove(); markers.delete(k); }
      if (!fitted && markers.size) { fitted = true; pts = [...markers.values()].map((m) => m.mk.getLatLng()); fit(); }
    },
    focus(code) { const m = markers.get(code); if (m) { map.flyTo(m.mk.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.8 }); m.mk.openPopup(); } },
    refresh() { map.invalidateSize(); },
  };
}

/* ---------- Peta: OpenStreetMap (Leaflet), tanpa API key ----------
   Tidak pernah melempar error ke pemanggil: bila peta gagal, bagian lain halaman (data, grafik) tetap berjalan
   dan alasan kegagalan ditulis di kotak peta + console. */
export function initMap(el) {
  let impl = null, last = null;
  (async () => {
    try {
      await ensureLeaflet();
      impl = leafletMap(el);
      if (last) impl.sync(...last);
    } catch (e) {
      console.error('[SAMIRA] Peta gagal dimuat:', e);
      el.innerHTML = `<p class="map-fail">Peta tidak dapat dimuat.<br><small>${esc(e?.message || String(e))}</small></p>`;
    }
  })();
  return {
    sync(...a) { last = a; try { impl?.sync(...a); } catch (e) { console.warn('[SAMIRA] sync peta:', e); } },
    focus(c) { try { impl?.focus(c); } catch (e) { console.warn('[SAMIRA] fokus peta:', e); } },
    refresh() { try { impl?.refresh?.(); } catch { /* abaikan */ } },
  };
}
