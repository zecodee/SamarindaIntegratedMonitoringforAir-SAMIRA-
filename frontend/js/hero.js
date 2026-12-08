import { $, $$, LiveValue, bindText, svgEl, nf, REDUCED, fmtDateTime } from './util.js';
import { BANDS, TH, classify, aqi, ppm, frac } from './aq.js';

const R = 104, CIRC = Math.PI * R, CX = 130, CY = 128;
const TICKS = Array.from({ length: 7 }, (_, i) => Math.round((i * TH.scaleMax) / 6));

/* Kanvas aliran udara latar — kerapatan & kecepatan mengikuti kadar gas live. */
function flowCanvas(canvas, getGas) {
  const ctx = canvas.getContext('2d');
  let w = 0, h = 0, t = 0, raf = 0;
  const P = Array.from({ length: 28 }, (_, i) => ({ x: (i / 28) * 900, y: ((i * 53) % 420) + 20, vx: 0.45 + (i % 5) * 0.14, len: 34 + (i % 4) * 18, a: 0.08 + (i % 3) * 0.05, ph: i * 0.65 }));
  const size = () => { const d = Math.min(devicePixelRatio || 1, 2), r = canvas.getBoundingClientRect(); w = Math.max(300, r.width); h = Math.max(220, r.height); canvas.width = w * d; canvas.height = h * d; ctx.setTransform(d, 0, 0, d, 0, 0); };
  size(); addEventListener('resize', size);
  const frame = () => {
    ctx.clearRect(0, 0, w, h);
    const g = getGas(), col = g <= TH.moderate ? '169,205,184' : g <= TH.unhealthy ? '196,166,138' : '220,128,108', sp = g <= TH.moderate ? 1 : g <= TH.unhealthy ? 1.25 : 1.55;
    for (const p of P) {
      if (!REDUCED) { p.x += p.vx * sp; p.y += Math.sin(t * 0.018 + p.ph) * 0.25; if (p.x - p.len > w) { p.x = -p.len; p.y = ((p.y + 73) % Math.max(120, h - 40)) + 20; } }
      const gr = ctx.createLinearGradient(p.x - p.len, p.y, p.x, p.y);
      gr.addColorStop(0, `rgba(${col},0)`); gr.addColorStop(0.5, `rgba(${col},${p.a})`); gr.addColorStop(1, `rgba(${col},${p.a * 1.4})`);
      ctx.beginPath(); ctx.strokeStyle = gr; ctx.lineWidth = 1.25; ctx.lineCap = 'round'; ctx.moveTo(p.x - p.len, p.y);
      ctx.quadraticCurveTo(p.x - p.len * 0.5, p.y + Math.sin(t * 0.02 + p.ph) * 4, p.x, p.y); ctx.stroke();
    }
    t++; if (!REDUCED) raf = requestAnimationFrame(frame);
  };
  const io = new IntersectionObserver(([e]) => { cancelAnimationFrame(raf); if (e.isIntersecting) frame(); });
  io.observe(canvas);
}

export function initHero() {
  const svg = $('#gauge'), tg = $('#g-ticks');
  for (const tk of TICKS) {
    const a = Math.PI * (1 - tk / TH.scaleMax), c = Math.cos(a), s = Math.sin(a);
    svgEl('line', { x1: CX + (R - 14) * c, y1: CY - (R - 14) * s, x2: CX + (R + 12) * c, y2: CY - (R + 12) * s, stroke: '#F4F4EF', 'stroke-opacity': 0.22 }, tg);
    const tx = svgEl('text', { x: CX + (R + 24) * c, y: CY - (R + 24) * s + 3, 'text-anchor': 'middle', class: 'g-tick' }, tg); tx.textContent = tk === TH.scaleMax ? tk + '+' : tk;
  }
  const arc = $('#g-arc'), dot = $('#g-dot'), ptr = $('#s-pointer');
  arc.setAttribute('stroke-dasharray', CIRC); arc.setAttribute('stroke-dashoffset', CIRC);

  const gas = new LiveValue(1500), temp = new LiveValue(1100), hum = new LiveValue(1100);
  for (const v of [gas, temp, hum]) { v.v = 0; v.to = 0; }
  const els = { gas: $('#g-gas'), aqi: $('#m-aqi'), ppm: $('#m-ppm'), temp: $('#m-temp'), hum: $('#m-hum'), act: $('#s-actual') };
  const cat = $('#g-cat'), advT = $('#adv-title'), adv = $('#adv'), act = $('#adv-act'), advBox = $('#adv-box');
  let curBand = null, inspect = null, shown = false;

  const cells = $$('#s-cells .cell'), bandBars = $$('#s-bands i');
  cells.forEach((c, i) => { const sm = $('small', c); if (sm) sm.textContent = BANDS[i].range; });
  $('#s-bands').style.gridTemplateColumns = `${TH.moderate}fr ${TH.unhealthy - TH.moderate}fr ${TH.dangerous - TH.unhealthy}fr ${TH.scaleMax - TH.dangerous}fr`;
  const mx = $('#s-max'); if (mx) mx.textContent = TH.scaleMax;
  const renderAdvice = () => {
    const b = inspect || curBand; if (!b) return;
    advBox.classList.remove('swap'); void advBox.offsetWidth; advBox.classList.add('swap');
    advT.textContent = inspect && inspect !== curBand ? `Pratinjau Panduan Rentang ${b.key} (${b.range})` : `Rekomendasi Kondisi Saat Ini (${b.key})`;
    adv.textContent = b.advice; act.textContent = b.activity;
  };
  const setBand = (b) => {
    if (b === curBand) return; curBand = b;
    cat.textContent = `${b.symbol} ${b.key}`; cat.style.color = b.arc; arc.style.stroke = b.arc;
    cells.forEach((c, i) => c.classList.toggle('on', BANDS[i] === b)); bandBars.forEach((c, i) => c.classList.toggle('on', BANDS[i] === b));
    $('#g-cat').closest('.readout')?.setAttribute('aria-label', `Kategori ${b.key}`); renderAdvice();
  };
  cells.forEach((c, i) => {
    const on = () => { inspect = BANDS[i]; renderAdvice(); }, off = () => { inspect = null; renderAdvice(); };
    c.addEventListener('mouseenter', on); c.addEventListener('focus', on); c.addEventListener('mouseleave', off); c.addEventListener('blur', off);
  });

  gas.on((v) => {
    const f = frac(v), a = Math.PI * (1 - f);
    arc.setAttribute('stroke-dashoffset', CIRC * (1 - f));
    dot.setAttribute('cx', CX + R * Math.cos(a)); dot.setAttribute('cy', CY - R * Math.sin(a));
    ptr.style.left = f * 100 + '%';
    els.gas.textContent = nf(Math.round(v)); els.aqi.textContent = nf(aqi(v)); els.ppm.textContent = nf(ppm(v)); els.act.textContent = nf(Math.round(v));
    setBand(classify(v));
  });
  temp.on((v) => { els.temp.textContent = nf(v, 1); }); hum.on((v) => { els.hum.textContent = nf(v, 1); });
  flowCanvas($('#flow'), () => gas.v ?? 0);

  return {
    /* a = { gas, temp, hum, active, total, at, stale } */
    update(a) {
      if (!a) { $('#hero').classList.add('is-empty'); return; }
      $('#hero').classList.remove('is-empty'); $('#hero').classList.toggle('is-stale', !!a.stale);
      gas.set(a.gas); temp.set(a.temp); hum.set(a.hum);
      $('#cov-nodes').textContent = a.stale ? `0 dari ${a.total} node aktif (menampilkan data terakhir)` : `${a.active} dari ${a.total} node aktif`;
      $('#cov-time').textContent = fmtDateTime(a.at);
      if (!shown) { shown = true; }
    },
  };
}
