import { svgEl, nf, easeOut, esc, REDUCED } from './util.js';
import { classify } from './aq.js';

/* Parameter yang dapat dibandingkan. key = nama field pada titik hasil agg(). */
export const CMP = {
  gas: { key: 'gas', unit: '', name: 'Rata-rata MQ-135', short: 'MQ-135', dec: 0, color: (v) => classify(v).accent },
  temp: { key: 'temp', unit: '°C', name: 'Rata-rata suhu', short: 'suhu', dec: 1, color: () => '#B67B3E' },
  hum: { key: 'hum', unit: '%', name: 'Rata-rata kelembapan', short: 'kelembapan', dec: 1, color: () => '#3E8E7E' },
};
const niceMax = (v) => { if (!(v > 0)) return 4; const p = 10 ** Math.floor(Math.log10(v)); for (const k of [1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10]) if (k * p >= v) return k * p; return 10 * p; };

/* Grafik batang SVG ringan: batang tumbuh berurutan, nilai berubah halus saat data live masuk. */
export class BarChart {
  constructor(host) {
    this.host = host; this.items = []; this.param = CMP.gas; this.cur = []; this.max = 4; this.avg = null; this.hover = -1; this.raf = 0; this.slot = 30;
    this.svg = svgEl('svg', { class: 'chart-svg', role: 'img', 'aria-label': 'Grafik batang rata-rata harian' }, host);
    this.gGrid = svgEl('g', {}, this.svg); this.gBars = svgEl('g', {}, this.svg); this.gAvg = svgEl('g', {}, this.svg); this.gVal = svgEl('g', {}, this.svg); this.gX = svgEl('g', {}, this.svg); this.gHit = svgEl('g', {}, this.svg);
    this.tip = document.createElement('div'); this.tip.className = 'bar-tip'; this.tip.hidden = true; host.appendChild(this.tip);
    this.ro = new ResizeObserver(() => this.resize()); this.ro.observe(host); this.resize();
  }
  resize() {
    const w = Math.max(300, this.host.clientWidth); this.W = w; this.H = Math.round(Math.max(260, Math.min(340, w * 0.34)));
    this.svg.setAttribute('viewBox', `0 0 ${w} ${this.H}`); this.svg.setAttribute('height', this.H);
    this.pl = w < 520 ? 40 : 50; this.pr = 14; this.pt = 22; this.pb = 46;
    this.build(); this.draw();
  }
  /* items: [{ day, wd, dn, mon, full, v|null, n, today }]; avg = rata-rata periode (berbobot jumlah pembacaan). */
  set(items, param, reset, avg) {
    const was = this.items.length === items.length && !reset;
    this.items = items; this.param = CMP[param]; this.avg = avg;
    const mx = Math.max(0, ...items.map((i) => i.v ?? 0));
    this.max = param === 'hum' ? Math.min(100, niceMax(mx * 1.08)) : niceMax(mx * 1.12);
    const from = items.map((_, i) => (was ? this.cur[i] ?? 0 : 0));
    this.from = from; this.to = items.map((i) => i.v ?? 0); this.reset = !was;
    this.build();
    const sum = items.filter((i) => i.v !== null).length;
    this.svg.setAttribute('aria-label', `Grafik batang ${this.param.name} ${items.length} hari terakhir; ${sum} hari memiliki data`);
    cancelAnimationFrame(this.raf);
    if (REDUCED) { this.cur = this.to.slice(); this.draw(); return; }
    const t0 = performance.now(), dur = 650, stag = this.reset ? Math.min(28, 520 / Math.max(1, items.length)) : 0;
    const step = (now) => {
      let done = true;
      this.cur = this.to.map((t, i) => { const p = Math.max(0, Math.min(1, (now - t0 - i * stag) / dur)); if (p < 1) done = false; return this.from[i] + (t - this.from[i]) * easeOut(p); });
      this.draw(); if (!done) this.raf = requestAnimationFrame(step);
    };
    this.raf = requestAnimationFrame(step);
  }
  /* Elemen dibuat ulang hanya saat jumlah hari / ukuran / parameter berubah. */
  build() {
    const n = this.items.length; if (!n || !this.W) return;
    const pw = this.W - this.pl - this.pr; this.slot = pw / n; this.bw = Math.min(46, Math.max(5, this.slot * 0.62));
    this.gBars.innerHTML = ''; this.gVal.innerHTML = ''; this.gHit.innerHTML = ''; this.gX.innerHTML = ''; this.bars = []; this.vals = [];
    const every = Math.max(1, Math.ceil(36 / this.slot)), roomy = this.slot >= 44;
    this.items.forEach((it, i) => {
      const cx = this.pl + (i + 0.5) * this.slot;
      this.bars.push(svgEl('rect', { class: 'bar' + (it.today ? ' today' : ''), rx: Math.min(6, this.bw / 3), x: cx - this.bw / 2, width: this.bw }, this.gBars));
      this.vals.push(this.slot >= 34 ? svgEl('text', { class: 'bar-v', 'text-anchor': 'middle', x: cx }, this.gVal) : null);
      if (i % every === 0 || it.today) {
        const t = svgEl('text', { class: 'c-tick bar-x' + (it.today ? ' now' : ''), 'text-anchor': 'middle', x: cx, y: this.H - this.pb + 16 }, this.gX); t.textContent = it.wd;
        const d = svgEl('text', { class: 'c-tick bar-d' + (it.today ? ' now' : ''), 'text-anchor': 'middle', x: cx, y: this.H - this.pb + 30 }, this.gX); d.textContent = roomy || it.dn === '1' ? `${it.dn} ${it.mon}` : it.dn;
      }
      const h = svgEl('rect', { x: cx - this.slot / 2, y: this.pt, width: this.slot, height: this.H - this.pt - this.pb, fill: 'transparent' }, this.gHit);
      h.addEventListener('pointerenter', () => this.over(i)); h.addEventListener('pointermove', () => this.over(i)); h.addEventListener('pointerleave', () => this.over(-1));
    });
  }
  over(i) { if (i === this.hover) return; this.hover = i; this.draw(); this.showTip(); }
  draw() {
    const n = this.items.length; if (!n || !this.bars) return;
    const ph = this.H - this.pt - this.pb, base = this.pt + ph, R = this.W - this.pr, Y = (v) => base - (v / this.max) * ph, P = this.param;
    let gh = '';
    for (let i = 0; i <= 4; i++) { const v = (this.max * i) / 4, y = Y(v); gh += `<line x1="${this.pl}" x2="${R}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}" class="c-grid"/><text x="${this.pl - 8}" y="${(y + 3.5).toFixed(1)}" text-anchor="end" class="c-tick">${nf(v, this.max < 10 ? 1 : 0)}</text>`; }
    this.gGrid.innerHTML = gh;
    this.items.forEach((it, i) => {
      const b = this.bars[i], v = this.cur[i] ?? 0, has = it.v !== null, h = has ? Math.max(has && v > 0 ? 2 : 0, (v / this.max) * ph) : 3;
      b.setAttribute('y', (base - h).toFixed(1)); b.setAttribute('height', h.toFixed(1));
      b.setAttribute('fill', has ? P.color(it.v) : 'rgba(18,59,54,.12)');
      b.classList.toggle('dim', this.hover >= 0 && this.hover !== i); b.classList.toggle('hov', this.hover === i);
      const t = this.vals[i];
      if (t) { t.textContent = has ? nf(v, P.dec) : ''; t.setAttribute('y', (base - h - 6).toFixed(1)); t.classList.toggle('dim', this.hover >= 0 && this.hover !== i); }
    });
    this.gAvg.innerHTML = this.avg === null ? '' : (() => { const y = Y(this.avg); return `<line x1="${this.pl}" x2="${R}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}" class="bar-avg"/><text x="${R}" y="${(y - 5).toFixed(1)}" text-anchor="end" class="bar-avg-t">rata-rata ${nf(this.avg, P.dec)}${P.unit ? ' ' + P.unit : ''}</text>`; })();
  }
  showTip() {
    const i = this.hover, it = this.items[i];
    if (i < 0 || !it) { this.tip.hidden = true; return; }
    const P = this.param, has = it.v !== null; let prev = null;
    for (let k = i - 1; k >= 0; k--) if (this.items[k].v !== null) { prev = this.items[k].v; break; }
    const d = has && prev !== null ? it.v - prev : null, cat = has && P.key === 'gas' ? classify(it.v) : null;
    this.tip.innerHTML = `<b>${esc(it.full)}</b>${it.today ? '<em>Hari ini · diperbarui live</em>' : ''}` + (has
      ? `<div class="bar-big mono">${nf(it.v, P.dec)}<small>${P.unit || 'Gas'}</small></div>${cat ? `<span style="color:${cat.accent};font-weight:700">${cat.symbol} ${cat.key}</span>` : ''}<span class="muted">${nf(it.n)} pembacaan</span>${d !== null ? `<span class="${d > 0 ? 'up' : d < 0 ? 'dn' : ''}">${d > 0 ? '▲' : d < 0 ? '▼' : '='} ${nf(Math.abs(d), P.dec)} dari hari sebelumnya</span>` : ''}`
      : '<span class="muted">Tidak ada data terkirim pada hari ini</span>');
    this.tip.hidden = false;
    const cx = this.pl + (i + 0.5) * this.slot, tw = this.tip.offsetWidth, x = Math.max(4, Math.min(this.W - tw - 4, cx - tw / 2));
    const ph = this.H - this.pt - this.pb, top = has ? this.pt + ph - (it.v / this.max) * ph : this.pt + ph;
    this.tip.style.transform = `translate(${x.toFixed(0)}px, ${Math.max(0, top - this.tip.offsetHeight - 10).toFixed(0)}px)`;
  }
}
