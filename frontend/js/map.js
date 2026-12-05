import { esc, nf, fmtDateTime, ago } from './util.js';
import { classify } from './aq.js';

const CENTER = [-0.4966, 117.1422];
const pin = (s, r, online) => {
  const b = r ? classify(r.gas) : null, col = b ? b.accent : '#C4A68A';
  return `<div class="pin ${online ? 'live' : 'off'}" style="--pc:${col}"><span class="ring"></span><div class="bub">${r ? nf(r.gas) : '—'}</div><div class="tag">${esc(s.device_code)}</div></div>`;
};
const popup = (s, r, online) => `<div class="pop"><p class="mono teal">${esc(s.device_code)} · <span class="${online ? 'ok' : 'bad'}">${online ? 'ONLINE' : 'OFFLINE'}</span></p><p class="pt">${esc(s.location_name || s.device_name)}</p>${s.address ? `<p class="pa">${esc(s.address)}</p>` : ''}${r ? `<div class="pg"><div><span>Gas</span><b>${nf(r.gas)}</b></div><div><span>Suhu</span><b>${nf(r.temp, 1)}°C</b></div><div><span>Lembap</span><b>${nf(r.hum, 0)}%</b></div></div><p class="mono pn">${classify(r.gas).symbol} ${classify(r.gas).key} · ${ago(r.at)}</p>` : '<p class="pa">Belum ada pembacaan.</p>'}</div>`;

function leafletMap(el) {
  if (!window.L) { el.innerHTML = '<p class="map-fail">Peta tidak dapat dimuat (Leaflet). Periksa koneksi internet.</p>'; return { sync() {}, focus() {} }; }
  const map = L.map(el, { center: CENTER, zoom: 14, scrollWheelZoom: false });
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 }).addTo(map);
  const markers = new Map(); let fitted = false;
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
      if (!fitted && markers.size) { fitted = true; const pts = [...markers.values()].map((m) => m.mk.getLatLng()); pts.length > 1 ? map.fitBounds(L.latLngBounds(pts), { padding: [48, 48], maxZoom: 15 }) : map.setView(pts[0], 15); }
    },
    focus(code) { const m = markers.get(code); if (m) { map.flyTo(m.mk.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.8 }); m.mk.openPopup(); } },
    refresh() { map.invalidateSize(); },
  };
}

/* ---------- Google Maps (utama) dengan cadangan OpenStreetMap ---------- */
const CFG = window.SAMIRA_CONFIG || {};
let gmLoading;
const loadGoogle = (key) => gmLoading || (gmLoading = new Promise((res, rej) => {
  if (window.google?.maps?.importLibrary) return res();
  window.__gmReady = res; window.gm_authFailure = () => rej(new Error('auth'));
  const s = document.createElement('script');
  s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&v=weekly&loading=async&language=id&region=ID&callback=__gmReady`;
  s.async = true; s.onerror = () => rej(new Error('load')); document.head.appendChild(s);
  setTimeout(() => rej(new Error('timeout')), 12000);
}));

export function initMap(el) {
  const key = CFG.GOOGLE_MAPS_API_KEY;
  if (!key) return leafletMap(el);
  let impl = null, last = null, failed = false;
  const fallback = () => { if (failed) return; failed = true; el.innerHTML = ''; el.className = (el.className || '').replace(/\bgm\b/, ''); impl = leafletMap(el); if (last) impl.sync(...last); console.warn('[SAMIRA] Google Maps gagal dimuat, memakai OpenStreetMap.'); };
  window.gm_authFailure = fallback;
  (async () => {
    try {
      await loadGoogle(key);
      const { Map: GMap, InfoWindow } = await google.maps.importLibrary('maps');
      const { AdvancedMarkerElement } = await google.maps.importLibrary('marker');
      if (failed) return;
      const map = new GMap(el, { center: { lat: CENTER[0], lng: CENTER[1] }, zoom: 14, mapId: CFG.GOOGLE_MAP_ID || 'DEMO_MAP_ID', gestureHandling: 'cooperative', clickableIcons: false, disableDefaultUI: true, zoomControl: true, fullscreenControl: true, streetViewControl: false });
      el.classList.add('gm');
      const iw = new InfoWindow({ maxWidth: 280 }), markers = new Map(); let fitted = false, openKey = null;
      const impl2 = {
        sync(stations, latest) {
          const seen = new Set();
          for (const s of stations) {
            const lat = +s.latitude, lng = +s.longitude; if (!isFinite(lat) || !isFinite(lng) || s.latitude == null) continue;
            const r = latest[s.device_code], k = s.device_code; seen.add(k);
            let m = markers.get(k);
            if (!m) {
              const box = document.createElement('div'); box.className = 'gm-pin'; box.innerHTML = pin(s, r, s.online);
              const mk = new AdvancedMarkerElement({ map, position: { lat, lng }, content: box, title: s.device_code });
              m = { mk, box, s, r, on: s.online };
              mk.addListener('click', () => { openKey = k; iw.setContent(popup(m.s, m.r, m.on)); iw.open({ map, anchor: mk }); });
              markers.set(k, m);
            } else {
              m.s = s; m.r = r; m.on = s.online;
              const root = m.box.querySelector('.pin'), b = r ? classify(r.gas) : null;
              root.style.setProperty('--pc', b ? b.accent : '#C4A68A'); root.classList.toggle('live', s.online); root.classList.toggle('off', !s.online);
              const bub = root.querySelector('.bub'), t = r ? nf(r.gas) : '—'; if (bub.textContent !== t) bub.textContent = t;
              if (openKey === k) iw.setContent(popup(m.s, m.r, m.on));
            }
          }
          for (const [k, m] of markers) if (!seen.has(k)) { m.mk.map = null; markers.delete(k); }
          if (!fitted && markers.size) {
            fitted = true; const bd = new google.maps.LatLngBounds(); markers.forEach((m) => bd.extend(m.mk.position));
            if (markers.size > 1) { map.fitBounds(bd, 56); google.maps.event.addListenerOnce(map, 'idle', () => { if (map.getZoom() > 15) map.setZoom(15); }); } else { map.setCenter(bd.getCenter()); map.setZoom(15); }
          }
        },
        focus(code) { const m = markers.get(code); if (!m) return; map.panTo(m.mk.position); if ((map.getZoom() || 0) < 15) map.setZoom(15); openKey = code; iw.setContent(popup(m.s, m.r, m.on)); iw.open({ map, anchor: m.mk }); },
        refresh() { google.maps.event.trigger(map, 'resize'); },
      };
      impl = impl2; if (last) impl.sync(...last);
    } catch (e) { fallback(); }
  })();
  return { sync(...a) { last = a; impl?.sync(...a); }, focus(c) { impl?.focus(c); }, refresh() { impl?.refresh?.(); } };
}
