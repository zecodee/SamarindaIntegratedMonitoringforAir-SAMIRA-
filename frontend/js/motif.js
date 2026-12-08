/* Ubin motif pinggiran bergaya Dayak (dipakai sebagai hiasan tepi, bukan ilustrasi utama). */
const enc = (s) => 'url("data:image/svg+xml,' + encodeURIComponent(s) + '")';
const hook = '<path d="M23 12H17C13 12 12.5 6.5 8.5 6.5C5.5 6.5 4.8 10 7.2 10.8C8.8 11.3 9.8 9.6 8.6 8.8"/><path d="M23 12H17C13 12 12.5 17.5 8.5 17.5C5.5 17.5 4.8 14 7.2 13.2C8.8 12.7 9.8 14.4 8.6 15.2"/>';
const band = (c) => enc(`<svg xmlns="http://www.w3.org/2000/svg" width="64" height="24" viewBox="0 0 64 24" fill="none" stroke="${c}" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M32 3.5L41.5 12L32 20.5L22.5 12Z"/><path d="M32 8L37 12L32 16L27 12Z" stroke-width="1"/><circle cx="32" cy="12" r="1.6" fill="${c}" stroke="none"/>${hook}<g transform="translate(64 0) scale(-1 1)">${hook}</g></svg>`);
const tumpal = (c) => enc(`<svg xmlns="http://www.w3.org/2000/svg" width="28" height="12" viewBox="0 0 28 12"><path d="M0 0H28L14 12Z" fill="${c}"/></svg>`);
export function installTiles() {
  const r = document.documentElement.style;
  r.setProperty('--band-teal', band('#3E8E7E')); r.setProperty('--band-tan', band('#C4A68A')); r.setProperty('--band-sage', band('#A9CDB8'));
  r.setProperty('--tumpal-forest', tumpal('#123B36')); r.setProperty('--tumpal-tan', tumpal('#C4A68A'));
}

/* Garis aliran SAMIRA: gelombang udara dengan pusaran kecil seperti ornamen pada logo. */
const sp = (cx, cy, r0, r1, turns, a0) => { let d = ''; for (let i = 0; i <= 40; i++) { const t = i / 40, a = a0 + t * turns * Math.PI * 2, r = r0 + (r1 - r0) * t; d += (i ? 'L' : 'M') + (cx + r * Math.cos(a)).toFixed(1) + ' ' + (cy + r * Math.sin(a)).toFixed(1); } return d; };
export const flow = (c, w = 0.9) => enc(`<svg xmlns="http://www.w3.org/2000/svg" width="220" height="18" viewBox="0 0 220 18" fill="none" stroke="${c}" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M0 11C14 11 22 4 36 4C46 4 50 9 46 12C43 14 39 12 40 9.5"/><path d="M46 12C60 15 72 15 88 11C104 7 112 7 128 11C142 14.6 150 14 160 11"/><path d="${sp(176, 8, 0.6, 5.5, 1.9, 0.4)}"/><path d="M181 12C196 15 206 11 220 11"/><circle cx="108" cy="9" r="1.2" fill="${c}" stroke="none"/><circle cx="132" cy="12.5" r=".9" fill="${c}" stroke="none"/></svg>`);
export function installFlow() { const r = document.documentElement.style; r.setProperty('--flow-teal', flow('#3E8E7E')); r.setProperty('--flow-tan', flow('#C4A68A')); r.setProperty('--flow-sage', flow('#A9CDB8')); }
