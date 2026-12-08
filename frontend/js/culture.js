import { installTiles, installFlow } from './motif.js';
import { initAtmos } from './atmos.js';
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
installTiles(); installFlow(); initAtmos();
import('./device.js').then((m) => m.initDevice()).catch((e) => console.warn('[SAMIRA] perangkat 3D dilewati', e));

/* Header berbayang saat digulir */
const top = document.querySelector('.top'); let tk = false;
const f = () => { tk = false; top.classList.toggle('scrolled', scrollY > 24); };
addEventListener('scroll', () => { if (!tk) { tk = true; requestAnimationFrame(f); } }, { passive: true }); f();

/* Kartu miring halus + tombol magnetik */
if (!reduce) {
  document.addEventListener('pointermove', (e) => {
    const c = e.target.closest?.('.member, .st-card'); if (c) { const r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5; c.style.setProperty('--rx', (-y * 4).toFixed(2) + 'deg'); c.style.setProperty('--ry', (x * 6).toFixed(2) + 'deg'); c.style.setProperty('--gx', (x + .5) * 100 + '%'); c.style.setProperty('--gy', (y + .5) * 100 + '%'); }
    const b = !window.gsap && e.target.closest?.('.btn'); if (b) { const r = b.getBoundingClientRect(); b.style.transform = `translate(${((e.clientX - r.left) / r.width - .5) * 6}px,${((e.clientY - r.top) / r.height - .5) * 4}px)`; }
  });
  document.addEventListener('pointerout', (e) => { const c = e.target.closest?.('.member, .st-card'); if (c && !c.contains(e.relatedTarget)) { c.style.setProperty('--rx', '0deg'); c.style.setProperty('--ry', '0deg'); } const b = e.target.closest?.('.btn'); if (b) b.style.transform = ''; });
}
const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .12 });
$$('.reveal').forEach((el) => io.observe(el));
document.getElementById('totop')?.addEventListener('click', () => (window.__lenis ? window.__lenis.scrollTo(0, { duration: 1.6 }) : scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' })));
import('./fx.js').then((m) => m.initFx()).catch((e) => console.warn('[SAMIRA] fx dilewati', e));
