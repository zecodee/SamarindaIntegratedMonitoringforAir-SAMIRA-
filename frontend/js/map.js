import { esc, nf, fmtDateTime, ago } from './util.js';
import { classify } from './aq.js';

const CENTER = [-0.4966, 117.1422];
const pin = (s, r, online) => {
  const b = r ? classify(r.gas) : null, col = b ? b.accent : '#C4A68A';
  return `<div class="pin ${online ? 'live' : 'off'}" style="--pc:${col}"><span class="ring"></span><div class="bub">${r ? nf(r.gas) : '—'}</div><div class="tag">${esc(s.device_code)}</div></div>`;
};
const popup = (s, r, online) => `<div class="pop"><p class="mono teal">${esc(s.device_code)} · <span class="${online ? 'ok' : 'bad'}">${online ? 'ONLINE' : 'OFFLINE'}</span></p><p class="pt">${esc(s.location_name || s.device_name)}</p>${s.address ? `<p class="pa">${esc(s.address)}</p>` : ''}${r ? `<div class="pg"><div><span>Gas</span><b>${nf(r.gas)}</b></div><div><span>Suhu</span><b>${nf(r.temp, 1)}°C</b></div><div><span>Lembap</span><b>${nf(r.hum, 0)}%</b></div></div><p class="mono pn">${classify(r.gas).symbol} ${classify(r.gas).key} · ${ago(r.at)}</p>` : '<p class="pa">Belum ada pembacaan.</p>'}</div>`;

/* ==========================================================================
   PETA — OpenStreetMap saja (Leaflet). Tanpa Google Maps / API key.
   ========================================================================== */
const TILES = [
  { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attr: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors' },
  { url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', attr: '&copy; OpenStreetMap contributors &copy; CARTO', sub: 'abcd' },
];

export function initMap(el) {
  if (!window.L) { el.innerHTML = '<p class="map-fail">Peta tidak dapat dimuat (Leaflet). Periksa koneksi internet atau muat ulang halaman.</p>'; return { sync() {}, focus() {}, refresh() {} }; }

  const map = L.map(el, { center: CENTER, zoom: 14, scrollWheelZoom: false });

  /* Jika server tile utama gagal (>=4 tile error), otomatis pindah ke server tile cadangan. */
  let ti = 0, errs = 0, layer = null;
  const useTiles = (i) => {
    if (layer) map.removeLayer(layer);
    const t = TILES[i]; errs = 0;
    layer = L.tileLayer(t.url, { attribution: t.attr, maxZoom: 19, subdomains: t.sub || 'abc', crossOrigin: true }).addTo(map);
    layer.on('tileerror', () => { if (++errs >= 4 && ti < TILES.length - 1) { ti++; console.warn('[SAMIRA] Tile peta gagal, pindah ke server cadangan.'); useTiles(ti); } });
  };
  useTiles(0);

  /* Peta kosong/abu-abu biasanya karena ukuran wadah belum final saat dibuat -> hitung ulang ukuran. */
  const fix = () => map.invalidateSize();
  new ResizeObserver(fix).observe(el);
  setTimeout(fix, 300); setTimeout(fix, 1200); addEventListener('load', fix);

  const markers = new Map(); let fitted = false;
  return {
    /* Marker dibuat sekali; selanjutnya hanya teks & warna yang diperbarui. */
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
      if (!fitted && markers.size) { fitted = true; fix(); const pts = [...markers.values()].map((m) => m.mk.getLatLng()); pts.length > 1 ? map.fitBounds(L.latLngBounds(pts), { padding: [48, 48], maxZoom: 15 }) : map.setView(pts[0], 15); }
    },
    focus(code) { const m = markers.get(code); if (m) { map.flyTo(m.mk.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.8 }); m.mk.openPopup(); } },
    refresh() { fix(); },
  };
}
