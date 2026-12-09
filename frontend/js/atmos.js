/* Atmosfer SAMIRA: aliran angin interaktif, warna ambient mengikuti kualitas udara, pesut melompat saat data baru, gelombang pemisah. */
import { BANDS, TH, classify } from './aq.js';
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const COL = [[62, 142, 126], [199, 154, 75], [181, 101, 74], [142, 59, 43]];            // baik, sedang, tidak sehat, berbahaya
const bandOf = (g) => BANDS.indexOf(classify(g));
const hex = (c) => '#' + c.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('');
const state = { gas: 0, col: COL[0].slice(), tgt: COL[0] };

/* ---------- 1. Aliran angin (kanvas partikel, bereaksi pada kursor) ---------- */
function wind() {
  const cv = $('#wind'), hero = $('#beranda'); if (!cv || !hero) return;
  const ctx = cv.getContext('2d'); let w = 0, h = 0, dpr = 1, P = [], run = false, raf = 0, t = 0;
  const ptr = { x: -999, y: -999, vx: 0, vy: 0, on: false };
  const size = () => { dpr = Math.min(devicePixelRatio || 1, 1.25); const r = hero.getBoundingClientRect(); w = r.width; h = r.height; cv.width = w * dpr; cv.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); const n = Math.round(Math.min(90, Math.max(40, w / 9))); while (P.length < n) P.push(seed({})); P.length = n; };
  const seed = (p) => { p.x = Math.random() * w; p.y = Math.random() * h; p.px = p.x; p.py = p.y; p.l = 0; p.m = 160 + Math.random() * 220; p.s = .6 + Math.random() * .8; return p; };
  const field = (x, y) => Math.sin(x * .0034 + t * .00031) * 1.25 + Math.cos(y * .0047 - t * .00023) * 1.1 + Math.sin((x + y) * .0021 + t * .0002) * .8 + .12;
  function step() {
    raf = requestAnimationFrame(step); t += 16;
    state.col = state.col.map((v, i) => v + (state.tgt[i] - v) * .03);
    const sp = .55 + Math.min(state.gas, TH.scaleMax) / TH.scaleMax * 1.7, c = state.col.map(Math.round);
    ctx.globalCompositeOperation = 'destination-out'; ctx.fillStyle = 'rgba(0,0,0,.032)'; ctx.fillRect(0, 0, w, h);
    ctx.globalCompositeOperation = 'source-over'; ctx.lineWidth = 1.7; ctx.lineCap = 'round';
    for (const p of P) {
      const a = field(p.x, p.y); let vx = Math.cos(a) * sp * p.s + .25, vy = Math.sin(a) * sp * p.s * .6;
      if (ptr.on) { const dx = p.x - ptr.x, dy = p.y - ptr.y, d2 = dx * dx + dy * dy; if (d2 < 22500) { const d = Math.sqrt(d2) || 1, k = (1 - d / 150) * 3.2; vx += (dx / d) * k - (dy / d) * k * .8 + ptr.vx * .06; vy += (dy / d) * k + (dx / d) * k * .8 + ptr.vy * .06; } }
      p.px = p.x; p.py = p.y; p.x += vx; p.y += vy; p.l++;
      const f = Math.sin(Math.PI * Math.min(1, p.l / p.m));
      ctx.strokeStyle = `rgba(${c[0]},${c[1]},${c[2]},${(.14 + f * .5).toFixed(3)})`; ctx.beginPath(); ctx.moveTo(p.px, p.py); ctx.lineTo(p.x, p.y); ctx.stroke();
      if (p.l > p.m || p.x < -20 || p.x > w + 20 || p.y < -20 || p.y > h + 20) { seed(p); if (Math.random() < .6) p.x = -10; }
    }
    ptr.vx *= .9; ptr.vy *= .9;
  }
  const start = () => { if (!run && !document.hidden) { run = true; raf = requestAnimationFrame(step); } }, stop = () => { run = false; cancelAnimationFrame(raf); };
  size(); addEventListener('resize', size);
  if (reduce) { for (let i = 0; i < 260; i++) { t += 40; step(); cancelAnimationFrame(raf); } return; }
  hero.addEventListener('pointermove', (e) => { const r = hero.getBoundingClientRect(); ptr.vx = e.clientX - r.left - ptr.x; ptr.vy = e.clientY - r.top - ptr.y; ptr.x = e.clientX - r.left; ptr.y = e.clientY - r.top; ptr.on = true; $('.wind-hint')?.classList.add('gone'); });
  hero.addEventListener('pointerleave', () => { ptr.on = false; });
  new IntersectionObserver((es) => es.forEach((e) => (e.isIntersecting ? (run = false, start()) : stop())), { threshold: 0 }).observe(hero);
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
}

/* ---------- 2. Warna udara: variabel --aq + kabut ambient mengikuti band live ---------- */
function ambient() {
  const a = document.createElement('div'); a.className = 'ambient'; a.setAttribute('aria-hidden', 'true'); a.innerHTML = '<i></i><i></i><i></i>'; document.body.prepend(a);
  document.addEventListener('samira:aq', (e) => { const g = e.detail?.gas; if (g == null) return; state.gas = g; state.tgt = COL[bandOf(g)]; document.documentElement.style.setProperty('--aq', hex(state.tgt)); });
  if (window.__aq?.gas != null) { state.gas = window.__aq.gas; state.tgt = COL[bandOf(state.gas)]; state.col = state.tgt.slice(); document.documentElement.style.setProperty('--aq', hex(state.tgt)); }
}

/* ---------- 3. Pesut melompat di atas gauge setiap ada data baru ---------- */
function leap() {
  const layer = $('.leap-layer'); if (!layer || reduce) return; let last = null, busy = false;
  const mk = (cls) => { const d = document.createElement('i'); d.className = cls; layer.appendChild(d); return d; };
  const fire = (info) => {
    if (busy) return; busy = true; const W = layer.clientWidth, H = layer.clientHeight, y0 = H - 22, rise = Math.min(H * .5, 230), x0 = W * .06, x1 = W * .9;
    const p = document.createElement('img'); p.src = 'assets/logo.png'; p.alt = ''; p.className = 'pesut'; layer.appendChild(p);
    const kf = []; for (let i = 0; i <= 24; i++) { const u = i / 24, x = x0 + (x1 - x0) * u, y = y0 - Math.sin(Math.PI * u) * rise, dy = -Math.cos(Math.PI * u) * rise * Math.PI / (x1 - x0), ang = Math.atan(dy) * 180 / Math.PI; kf.push({ transform: `translate(${x}px,${y}px) rotate(${ang * .8}deg) scale(${.85 + Math.sin(Math.PI * u) * .25})`, opacity: u < .04 || u > .96 ? 0 : 1, offset: u }); }
    p.animate(kf, { duration: 2300, easing: 'linear' }).onfinish = () => { p.remove(); busy = false; };
    [[x0, 0], [x1, 1700]].forEach(([x, d]) => { for (let k = 0; k < 2; k++) { const r = mk('ripple'); r.style.cssText = `left:${x}px;top:${y0 + 30}px`; r.animate([{ transform: 'translate(-50%,-50%) scale(.2)', opacity: .7 }, { transform: 'translate(-50%,-50%) scale(2.6)', opacity: 0 }], { duration: 1300, delay: d + k * 260, easing: 'ease-out', fill: 'both' }).onfinish = () => r.remove(); } });
    const tag = mk('toast'); tag.textContent = info; tag.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none', offset: .12 }, { opacity: 1, offset: .85 }, { opacity: 0 }], { duration: 3000 }).onfinish = () => tag.remove();
  };
  document.addEventListener('samira:aq', (e) => { const a = e.detail; if (!a || a.at == null) return; const k = String(+a.at); if (last === null) { last = k; return; } if (k !== last) { last = k; fire('Data baru masuk · ' + new Date(a.at).toLocaleTimeString('id-ID', { timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WITA'); } });
}

/* ---------- 4. Gelombang pemisah yang mengalir mengikuti gulir ---------- */
function waves() {
  const set = { sage: ['#A9CDB8', '#3E8E7E', '#C4A68A'], tan: ['#C4A68A', '#A9CDB8', '#3E8E7E'] };
  const path = (amp, per, ph) => { let d = `M0 40`; for (let x = 0; x <= 2400; x += 20) d += ` L${x} ${(40 + Math.sin((x / per) * Math.PI * 2 + ph) * amp).toFixed(1)}`; return d; };
  const items = $$('.wave-div').map((el) => { const c = set[el.dataset.c] || set.sage; el.innerHTML = `<svg viewBox="0 0 1200 80" preserveAspectRatio="none"><g class="wg wg1" fill="none" stroke-linecap="round"><path d="${path(14, 400, 0)}" stroke="${c[0]}" stroke-width="2.2" opacity=".9"/></g><g class="wg wg2" fill="none"><path d="${path(10, 300, 1.7)}" stroke="${c[1]}" stroke-width="1.6" opacity=".7"/></g><g class="wg wg3" fill="none"><path d="${path(7, 240, 3.1)}" stroke="${c[2]}" stroke-width="1.2" opacity=".7"/></g></svg>`; return { el, gs: $$('.wg', el) }; });
  if (reduce) return; let vis = new Set(), tk = false;
  items.forEach((i) => { new IntersectionObserver((es) => es.forEach((e) => (e.isIntersecting ? vis.add(i) : vis.delete(i)))).observe(i.el); });
  const f = () => { tk = false; const y = scrollY; vis.forEach((i) => i.gs.forEach((g, k) => { g.style.transform = `translateX(${(-(y * (.12 + k * .07)) % 1200).toFixed(1)}px)`; })); };
  addEventListener('scroll', () => { if (!tk) { tk = true; requestAnimationFrame(f); } }, { passive: true }); f();
}

/* ---------- 5. Judul muncul kata demi kata ---------- */
function headlines() {
  $$('.h2, .hero h1').forEach((el) => { if (el.children.length) return; const txt = el.textContent.trim(); el.setAttribute('aria-label', txt); el.innerHTML = txt.split(/\s+/).map((w, i) => `<span class="w" aria-hidden="true"><span style="--i:${i}">${w}</span></span>`).join(' '); el.classList.add('hsplit'); });
  requestAnimationFrame(() => $('.hero h1')?.classList.add('go'));
}

export function initAtmos() { headlines(); ambient(); wind(); leap(); waves(); }
