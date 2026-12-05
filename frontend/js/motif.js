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
