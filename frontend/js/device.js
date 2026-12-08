/* Perangkat IoT SAMIRA: model 3D CSS (meniru prototipe asli di breadboard) + galeri foto asli + hitung mundur kirim data 8 detik. */
import { esc } from './util.js';
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const INTERVAL = 8;

/* Penjelasan tiap komponen. Spesifikasi MQ-135/DHT22/ESP32 diambil dari content.js (HARDWARE_SPECS) bila tersedia.
   view = [rx, ry] sudut kamera saat komponen dipilih. */
const PARTS = [
  { id: 'esp32', n: 'ESP32 DevKit', cat: 'Otak & radio WiFi', role: 'Papan mikrokontroler dual-core hitam dengan modul WiFi + Bluetooth berperisai perak. Membaca kedua sensor, memberi label kategori udara, lalu mengirim paket JSON ke server lewat WiFi.', out: 'Mengirim 1 paket data setiap 8 detik', view: [-46, 22] },
  { id: 'mq135', n: 'MQ-135', cat: 'Sensor gas', role: 'Modul biru dengan tabung jaring logam. Elemen pemanas SnO₂ di dalamnya berubah resistansinya saat terkena gas pencemar (NH₃, NOₓ, benzena, asap, CO₂), lalu dibaca sebagai angka gas.', out: 'Kadar gas → kategori Baik / Sedang / Tidak Sehat / Berbahaya', view: [-20, 6] },
  { id: 'dht22', n: 'DHT22', cat: 'Sensor suhu & kelembapan', role: 'Sensor putih berkisi yang mengukur suhu dan kelembapan udara Samarinda secara digital. Dipakai sebagai konteks iklim mikro di samping kadar gas.', out: 'Suhu (°C) dan kelembapan (%RH)', view: [-20, -10] },
  { id: 'board', n: 'Mini Breadboard', cat: 'Papan rangkai prototipe', role: 'Papan hitam berlubang tempat sensor dan ESP32 dirangkai tanpa solder, sehingga mudah dibongkar dan diganti saat pengembangan.', out: 'Menjadi dudukan seluruh komponen', view: [-58, 28] },
  { id: 'jumper', n: 'Kabel Jumper', cat: 'Jalur sinyal & daya', role: 'Kabel warna-warni penghubung pin sensor ke pin ESP32. Warna membantu membedakan fungsi, umumnya merah untuk daya, hitam untuk ground, dan warna lain untuk sinyal data.', out: 'Menyalurkan daya 5V, ground, dan sinyal sensor', view: [-42, 4] },
  { id: 'usb', n: 'Port USB-C', cat: 'Daya & pemrograman', role: 'Satu kabel untuk dua keperluan: menyuplai 5V ke seluruh node dan mengunggah program (firmware) ke ESP32 dari komputer.', out: 'Daya 5V + unggah firmware', view: [-26, 64] },
];

/* Foto asli perangkat. Judul/berkas dapat diganti lewat DEVICE_PHOTOS di config.js (urutan sama).
   spots = posisi titik komponen pada foto, dalam persen [x, y]. */
const PHOTOS = [
  { src: 'assets/device/foto-1.jpg', title: 'Tampak atas', cap: 'ESP32 di tengah, MQ-135 dan DHT22 di sisi kiri.', spots: { esp32: [54, 47], usb: [55, 63], dht22: [21, 31], mq135: [16, 46], board: [77, 45], jumper: [38, 35] } },
  { src: 'assets/device/foto-2.jpg', title: 'Tampak depan', cap: 'Kabel jumper melengkung dari sensor ke pin ESP32.', spots: { esp32: [57, 52], usb: [25, 52], mq135: [47, 27], dht22: [64, 26], board: [48, 73], jumper: [39, 13] } },
  { src: 'assets/device/foto-3.jpg', title: 'Tampak sensor', cap: 'Jaring MQ-135 menghadap udara terbuka; DHT22 di sisi kiri.', spots: { mq135: [53, 62], dht22: [34, 53], esp32: [50, 42], board: [37, 64], jumper: [36, 23] } },
];

/* ---------- pembangun model 3D ---------- */
const face = (cls, w, h, tf, extra = '') => `<i class="f ${cls}" style="width:${w}px;height:${h}px;left:${-w / 2}px;top:${-h / 2}px;transform:${tf};${extra}"></i>`;
const cuboid = (w, h, d, c, o = {}) => `<div class="cub ${c}" style="${o.pos || ''}">${face('fr', w, h, `translateZ(${d / 2}px)`)}${face('bk', w, h, `rotateY(180deg) translateZ(${d / 2}px)`)}${face('rt', d, h, `rotateY(90deg) translateZ(${w / 2}px)`)}${face('lf', d, h, `rotateY(-90deg) translateZ(${w / 2}px)`)}${o.notop ? '' : face('tp', w, d, `rotateX(90deg) translateZ(${h / 2}px)`)}</div>`;
const cyl = (r, h, c, n = 12) => { const sw = 2 * r * Math.tan(Math.PI / n) + 1, ap = r * Math.cos(Math.PI / n); let s = ''; for (let i = 0; i < n; i++) s += face('sd', sw, h, `rotateY(${(i * 360) / n}deg) translateZ(${ap}px)`); return `<div class="cub cyl ${c}">${s}${face('tp', 2 * r, 2 * r, `rotateX(90deg) translateZ(${h / 2}px)`, 'border-radius:50%')}</div>`; };
const at = (id, x, y, z, inner) => `<div class="part" data-id="${id}" style="transform:translate3d(${x}px,${y}px,${z}px)">${inner}</div>`;
const lay = (dx, dy, dz, inner) => `<div class="layer" style="--dx:${dx};--dy:${dy};--dz:${dz}">${inner}</div>`;

/* satu kabel jumper = rangkaian segmen tipis mengikuti kurva Bezier kuadratik */
function wire(col, A, B, arc, side = 0, n = 7) {
  const C = [(A[0] + B[0]) / 2 + side, (A[1] + B[1]) / 2 - arc * 2, (A[2] + B[2]) / 2];
  const pt = (t) => [0, 1, 2].map((k) => (1 - t) ** 2 * A[k] + 2 * (1 - t) * t * C[k] + t * t * B[k]);
  let out = '';
  for (let i = 0; i < n; i++) {
    const P = pt(i / n), Q = pt((i + 1) / n), dx = Q[0] - P[0], dy = Q[1] - P[1], dz = Q[2] - P[2], h = Math.hypot(dx, dz), L = Math.hypot(h, dy) + 1.4, t = 3.2;
    const M = [(P[0] + Q[0]) / 2, (P[1] + Q[1]) / 2, (P[2] + Q[2]) / 2];
    out += `<div class="cub wr ${col}" style="transform:translate3d(${M[0].toFixed(1)}px,${M[1].toFixed(1)}px,${M[2].toFixed(1)}px) rotateY(${(-Math.atan2(dz, dx)).toFixed(3)}rad) rotateZ(${Math.atan2(dy, h).toFixed(3)}rad)">${face('fr', L, t, '')}${face('tp', L, t, 'rotateX(90deg)')}</div>`;
  }
  return out;
}

/* Sumbu: x kanan, y bawah (negatif = naik), z ke arah penonton. Permukaan atas breadboard = y 0. */
function model() {
  const BZ = 18; /* z pusat ESP32 */
  const shadow = '<i class="sh" aria-hidden="true"></i>';
  const board = lay(0, 0, 0, `${shadow}${at('board', 0, 4.5, 0, cuboid(262, 9, 150, 'bb'))}${at('board', 0, 4.5, -2, '<i class="f chan" style="width:230px;height:6px;left:-115px;top:-3px;transform:rotateX(90deg) translateZ(4.6px)"></i>')}`);
  const esp = lay(0, -64, 22, `${at('esp32', 0, -8, BZ, cuboid(150, 4, 68, 'espb'))}
    ${at('esp32', 0, -3, BZ - 31, cuboid(140, 6, 4, 'hdr'))}${at('esp32', 0, -3, BZ + 31, cuboid(140, 6, 4, 'hdr'))}
    ${at('esp32', 22, -12, BZ, cuboid(54, 4, 36, 'esp'))}${at('esp32', 62, -10.6, BZ, cuboid(26, 1.2, 36, 'ant'))}
    ${at('esp32', -34, -11, BZ + 8, cuboid(18, 3, 18, 'chip'))}${at('esp32', -12, -10.5, BZ - 14, cuboid(16, 2, 12, 'chip'))}
    ${at('esp32', -60, -11, BZ - 24, cuboid(8, 4, 8, 'btn'))}${at('esp32', -60, -11, BZ + 24, cuboid(8, 4, 8, 'btn'))}
    ${at('esp32', -44, -10.6, BZ - 22, cyl(1.8, 1.6, 'led', 6))}
    ${at('usb', -72, -13.5, BZ, cuboid(15, 7, 18, 'usbc'))}
    <div class="rings" style="transform:translate3d(22px,-14px,${BZ}px)"><b></b><b></b><b></b></div>`);
  const mqx = -50, mqz = -52, dhx = 48;
  const sens = lay(0, -84, -26, `
    ${at('mq135', mqx, -3, mqz, cuboid(30, 6, 3, 'hdr'))}${at('mq135', mqx, -29, mqz, cuboid(42, 46, 3, 'mqb'))}
    ${at('mq135', mqx + 13, -42, mqz + 6, cuboid(9, 9, 8, 'pot'))}${at('mq135', mqx - 15, -41, mqz + 2.4, cyl(1.6, 1.4, 'led', 6))}
    ${at('mq135', mqx, -30, mqz + 5, `<div class="cub" style="transform:rotateX(-90deg)">${cyl(15.5, 3, 'mqr')}</div>`)}
    ${at('mq135', mqx, -30, mqz + 14, `<div class="cub" style="transform:rotateX(-90deg)">${cyl(13, 16, 'mq')}</div>`)}
    ${at('dht22', dhx, -3, mqz, cuboid(18, 6, 3, 'hdr'))}${at('dht22', dhx, -24, mqz, cuboid(28, 36, 2, 'dhb'))}
    ${at('dht22', dhx, -28, mqz + 9, cuboid(30, 38, 15, 'dht'))}`);
  const W = [
    ['c-red', [mqx - 14, -7, mqz], [-62, -9, BZ - 28], 52, -14], ['c-blk', [mqx - 8, -7, mqz], [-48, -9, BZ - 28], 74, -30],
    ['c-org', [mqx + 4, -7, mqz], [-14, -9, BZ - 28], 92, 8], ['c-yel', [mqx + 12, -7, mqz], [12, -9, BZ + 28], 108, -18],
    ['c-wht', [dhx - 6, -7, mqz], [32, -9, BZ - 28], 70, 4], ['c-gry', [dhx - 2, -7, mqz], [52, -9, BZ + 28], 98, 26],
    ['c-red', [dhx + 2, -7, mqz], [70, -9, BZ - 28], 62, 18], ['c-org', [dhx + 6, -7, mqz], [-84, -9, BZ + 28], 120, 0],
  ];
  const wires = lay(0, -120, 18, at('jumper', 0, 0, 0, W.map((w) => wire(...w)).join('')));
  return board + esp + sens + wires;
}

export function initDevice() {
  const root = $('#device'); if (!root) return;
  const C = window.SAMIRA_CONTENT || {}, CFG = window.SAMIRA_CONFIG || {};
  const spec = Object.fromEntries((C.HARDWARE_SPECS || []).map((h) => [h.id, h]));
  const stage = $('.d-stage', root), obj = $('.d-obj', root), list = $('#d-list', root), info = $('#d-info', root), photo = $('#d-photo', root);
  obj.innerHTML = model();
  const photos = PHOTOS.map((x, i) => ({ ...x, ...((CFG.DEVICE_PHOTOS || [])[i] || {}) }));
  let pi = 0;
  photo.innerHTML = '<div class="thumbs" role="tablist" aria-label="Pilih foto"></div><div class="phbox"><div class="phwrap"></div></div><p class="d-cap mono"></p>';
  list.innerHTML = PARTS.map((p, i) => `<button type="button" class="dp" data-id="${p.id}"><b class="mono">${String(i + 1).padStart(2, '0')}</b><span>${esc(p.n)}<small>${esc(p.cat)}</small></span><i aria-hidden="true">→</i></button>`).join('');

  /* detail komponen */
  const overview = `<p class="mono sm teal">Cara kerja node</p><h4>Baca, olah, kirim: satu siklus tiap ${INTERVAL} detik</h4><ol class="steps"><li><b>Baca</b><span>MQ-135 mengukur gas, DHT22 mengukur suhu &amp; kelembapan.</span></li><li><b>Olah</b><span>ESP32 menyusun paket dan menentukan kategori kualitas udara.</span></li><li><b>Kirim</b><span>Paket JSON dikirim ke backend Laravel tiap ${INTERVAL} detik, lalu tampil live di dasbor ini.</span></li></ol><p class="muted sm">Pilih komponen di daftar, klik bagian pada model, atau seret model untuk memutarnya.</p>`;
  const detail = (p) => { const s = spec[p.id]; return `<p class="mono sm teal">${esc(p.cat)}</p><h4>${esc(p.n)}</h4><p>${esc(p.role)}</p><p class="d-out"><span class="mono">Keluaran</span>${esc(p.out)}</p>${s ? `<div class="specs">${s.specs.map((x) => `<div><small class="mono">${esc(x.label)}</small><b>${esc(x.value.replace('60 detik', INTERVAL + ' detik'))}</b></div>`).join('')}</div><p class="pin mono sm">${esc(s.pinMapping)}</p>` : ''}<button type="button" class="d-back mono">← Kembali ke ringkasan</button>`; };
  let sel = null;
  const paintPhoto = () => {
    const ph = photos[pi];
    $('.thumbs', photo).innerHTML = photos.map((x, i) => `<button type="button" class="th${i === pi ? ' on' : ''}" role="tab" aria-selected="${i === pi}" data-i="${i}" aria-label="${esc(x.title)}"><img src="${esc(x.src)}" alt="" loading="lazy"><span class="mono">${esc(x.title)}</span></button>`).join('');
    $('.phwrap', photo).innerHTML = `<img src="${esc(ph.src)}" alt="Foto asli perangkat SAMIRA, ${esc(ph.title.toLowerCase())}" decoding="async">` + Object.entries(ph.spots || {}).map(([id, c]) => { const p = PARTS.find((x) => x.id === id); return p ? `<button type="button" class="hs${id === sel ? ' sel' : ''}${id === stage.dataset.hl ? ' on' : ''}" data-id="${id}" style="left:${c[0]}%;top:${c[1]}%" aria-label="${esc(p.n)}"><span>${esc(p.n)}</span></button>` : ''; }).join('');
    $('.d-cap', photo).textContent = `${pi + 1}/${photos.length} · ${ph.title}. ${ph.cap || ''}`;
  };
  paintPhoto();
  const show = (html) => { info.innerHTML = html; info.animate?.([{ opacity: 0, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }], { duration: 420, easing: 'cubic-bezier(.16,1,.3,1)' }); };
  show(overview);
  const hl = (id) => { stage.dataset.hl = id || ''; $$('.part', obj).forEach((e) => { const on = !!id && e.dataset.id === id; e.classList.toggle('on', on); e.classList.toggle('dim', !!id && !on); }); $$('.dp', list).forEach((b) => b.classList.toggle('hl', b.dataset.id === id)); $$('.hs', photo).forEach((b) => b.classList.toggle('on', b.dataset.id === id)); };
  const pick = (id) => { sel = sel === id ? null : id; hl(sel); if (sel) { const p = PARTS.find((x) => x.id === sel); show(detail(p)); $$('.dp', list).forEach((b) => b.classList.toggle('sel', b.dataset.id === sel)); $$('.hs', photo).forEach((b) => b.classList.toggle('sel', b.dataset.id === sel)); if (!reduce) { st.tx = p.view[0]; st.ty = p.view[1]; st.auto = false; syncAuto(); } } else { show(overview); $$('.dp.sel, .hs.sel', root).forEach((b) => b.classList.remove('sel')); } };
  list.addEventListener('click', (e) => { const b = e.target.closest('.dp'); if (b) pick(b.dataset.id); });
  photo.addEventListener('click', (e) => { const t = e.target.closest('.th'); if (t) { pi = +t.dataset.i; paintPhoto(); return; } const b = e.target.closest('.hs'); if (b) pick(b.dataset.id); });
  info.addEventListener('click', (e) => { if (e.target.closest('.d-back')) pick(sel); });
  [list, photo].forEach((c) => { c.addEventListener('pointerover', (e) => { const b = e.target.closest('[data-id]'); if (b && !sel) hl(b.dataset.id); }); c.addEventListener('pointerleave', () => { if (!sel) hl(null); }); c.addEventListener('focusin', (e) => { const b = e.target.closest('[data-id]'); if (b && !sel) hl(b.dataset.id); }); c.addEventListener('focusout', () => { if (!sel) hl(null); }); });

  /* ---------- putar / seret / urai ---------- */
  const st = { rx: -30, ry: 30, tx: -30, ty: 30, vx: 0, vy: 0, drag: false, moved: 0, auto: !reduce, ex: false, x: 0, y: 0 };
  const apply = () => { obj.style.transform = `rotateX(${st.rx.toFixed(2)}deg) rotateY(${st.ry.toFixed(2)}deg)`; };
  let vis = false, raf = 0, last = 0, lastKey = '';
  const frame = (t) => {
    raf = requestAnimationFrame(frame); const dt = Math.min(48, t - last || 16); last = t;
    if (st.drag) { /* langsung */ } else {
      if (st.auto && !sel) st.ty += dt * 0.012; 
      st.rx += (st.tx - st.rx) * 0.12 + st.vx; st.ry += (st.ty - st.ry) * 0.12 + st.vy; if (!st.drag) { st.vx *= 0.92; st.vy *= 0.92; st.tx += st.vx; st.ty += st.vy; }
    }
    st.rx = Math.max(-82, Math.min(-8, st.rx)); st.tx = Math.max(-82, Math.min(-8, st.tx)); const key = st.rx.toFixed(2) + st.ry.toFixed(2); if (key !== lastKey) { lastKey = key; apply(); }
    countdown(t);
  };
  const run = () => { if (!raf && vis && !document.hidden && stage.dataset.mode !== 'photo') { last = 0; raf = requestAnimationFrame(frame); } }, halt = () => { cancelAnimationFrame(raf); raf = 0; };
  new IntersectionObserver((es) => es.forEach((e) => { vis = e.isIntersecting; vis ? run() : halt(); })).observe(stage);
  document.addEventListener('visibilitychange', () => (document.hidden ? halt() : run()));
  const view = $('.d-view', root);
  view.addEventListener('pointerdown', (e) => { if (e.target.closest('button, .hs')) return; st.drag = true; st.moved = 0; st.x = e.clientX; st.y = e.clientY; view.setPointerCapture(e.pointerId); view.classList.add('grab'); });
  view.addEventListener('pointermove', (e) => { if (!st.drag) return; const dx = e.clientX - st.x, dy = e.clientY - st.y; st.x = e.clientX; st.y = e.clientY; st.moved += Math.abs(dx) + Math.abs(dy); st.ty += dx * 0.45; st.ry = st.ty; st.tx += dy * 0.35; st.rx = st.tx; st.vy = dx * 0.04; st.vx = dy * 0.03; });
  const end = (e) => { if (!st.drag) return; st.drag = false; view.classList.remove('grab'); if (st.moved < 5) { const t = e.target.closest?.('.part'); const el = document.elementFromPoint(e.clientX, e.clientY)?.closest('.part'); if (el) pick(el.dataset.id); } };
  view.addEventListener('pointerup', end); view.addEventListener('pointercancel', () => { st.drag = false; view.classList.remove('grab'); });
  view.addEventListener('keydown', (e) => { const k = { ArrowLeft: [0, -8], ArrowRight: [0, 8], ArrowUp: [-6, 0], ArrowDown: [6, 0] }[e.key]; if (k) { e.preventDefault(); st.tx += k[0]; st.ty += k[1]; } });
  view.addEventListener('pointerover', (e) => { const p = e.target.closest?.('.part'); if (p && !sel) hl(p.dataset.id); });
  view.addEventListener('pointerleave', () => { if (!sel) hl(null); });
  const syncAuto = () => { $('#d-auto').setAttribute('aria-pressed', st.auto); $('#d-ex').setAttribute('aria-pressed', st.ex); stage.classList.toggle('ex', st.ex); };
  $('#d-auto').addEventListener('click', () => { st.auto = !st.auto; syncAuto(); });
  $('#d-ex').addEventListener('click', () => { st.ex = !st.ex; syncAuto(); });
  $('#d-reset').addEventListener('click', () => { st.tx = -30; st.ty = 30; st.ex = false; st.auto = !reduce; if (sel) pick(sel); syncAuto(); });
  syncAuto();

  /* ---------- mode: model 3D / foto ---------- */
  $$('.d-mode button', root).forEach((b) => b.addEventListener('click', () => { const m = b.dataset.m; stage.dataset.mode = m; $$('.d-mode button', root).forEach((x) => { x.setAttribute('aria-selected', x === b); x.classList.toggle('on', x === b); }); $('.d-mode', root).style.setProperty('--i', m === 'photo' ? 1 : 0); m === 'photo' ? halt() : run(); }));

  /* ---------- hitung mundur 8 detik + pancaran sinyal ---------- */
  const ring = $('.d-count i', root), num = $('.d-count b', root); let t0 = 0, cycle = -1, lastRing = 0;
  function countdown(t) { if (!t0) t0 = t; const el = ((t - t0) / 1000) % INTERVAL, c = Math.floor((t - t0) / 1000 / INTERVAL); if (t - lastRing > 90) { lastRing = t; ring.style.setProperty('--p', (el / INTERVAL).toFixed(3)); } const left = Math.ceil(INTERVAL - el); if (num.textContent != left) num.textContent = left; if (c !== cycle) { cycle = c; stage.classList.remove('emit'); void stage.offsetWidth; stage.classList.add('emit'); } }
  apply();
}
