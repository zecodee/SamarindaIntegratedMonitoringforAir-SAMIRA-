/* Lapisan gerak: Lenis (gulir halus) + GSAP/ScrollTrigger (animasi gulir) + Motion (pegas mikro-interaksi).
   Semua pustaka opsional: bila CDN gagal dimuat, situs tetap berfungsi dengan animasi CSS bawaan. */
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

export async function initFx() {
  if (reduce) return;
  const G = window.gsap, ST = window.ScrollTrigger, LN = window.Lenis, root = document.documentElement;

  /* ---- Lenis: gulir halus, selaras dengan GSAP ticker ---- */
  let lenis = null;
  if (LN) {
    try {
      lenis = new LN({ lerp: 0.09, smoothWheel: true, wheelMultiplier: 1 }); window.__lenis = lenis;
      $$('#map, .tbl').forEach((e) => e.setAttribute('data-lenis-prevent', ''));
      if (G && ST) { G.registerPlugin(ST); lenis.on('scroll', ST.update); G.ticker.add((t) => lenis.raf(t * 1000)); G.ticker.lagSmoothing(0); }
      else { const raf = (t) => { lenis.raf(t); requestAnimationFrame(raf); }; requestAnimationFrame(raf); }
      document.addEventListener('click', (e) => {
        const a = e.target.closest?.('a[href^="#"]'); if (!a) return; const id = a.getAttribute('href'); if (id.length < 2) return;
        const t = document.querySelector(id); if (!t) return; e.preventDefault(); lenis.scrollTo(t, { offset: -72, duration: 1.5 }); history.replaceState(null, '', id);
      });
    } catch (e) { console.warn('[SAMIRA] Lenis gagal', e); lenis = null; window.__lenis = null; }
  }

  /* ---- GSAP: masuk hero, reveal bertahap, paralaks, tombol magnetik ---- */
  if (G) {
    try {
      if (ST && !lenis) G.registerPlugin(ST);
      root.classList.add('fx-gsap');
      const intro = 1.5;                                   // setelah layar pembuka
      G.from('.hero .eyebrow, .masthead .cov', { y: 26, opacity: 0, duration: 0.9, stagger: 0.12, delay: intro, ease: 'power3.out', clearProps: 'all' });
      G.from('.stage > *', { y: 70, opacity: 0, duration: 1.2, stagger: 0.2, delay: intro + 0.1, ease: 'power4.out', clearProps: 'all' });
      if (ST) {
        const items = $$('.reveal').filter((e) => !e.closest('.hero'));
        G.set(items, { opacity: 0, y: 40 });
        ST.batch(items, { start: 'top 90%', once: true, onEnter: (b) => G.to(b, { opacity: 1, y: 0, duration: 1.1, stagger: 0.12, ease: 'power3.out', overwrite: true, clearProps: 'transform' }) });
        G.to('.ambient', { yPercent: -14, ease: 'none', scrollTrigger: { start: 0, end: 'max', scrub: 0.6 } });
        G.to('.scale-card', { yPercent: -3, ease: 'none', scrollTrigger: { trigger: '.stage', start: 'top 70%', end: 'bottom top', scrub: 0.5 } });
        $$('.wave-div').forEach((w) => G.fromTo(w, { opacity: 0, scaleY: 0.2 }, { opacity: 1, scaleY: 1, ease: 'none', scrollTrigger: { trigger: w, start: 'top 100%', end: 'top 60%', scrub: true } }));
        addEventListener('load', () => ST.refresh());
      }
      $$('.btn').forEach((b) => {
        const x = G.quickTo(b, 'x', { duration: 0.5, ease: 'power3.out' }), y = G.quickTo(b, 'y', { duration: 0.5, ease: 'power3.out' });
        b.addEventListener('pointermove', (e) => { const r = b.getBoundingClientRect(); x(((e.clientX - r.left) / r.width - 0.5) * 12); y(((e.clientY - r.top) / r.height - 0.5) * 8); });
        b.addEventListener('pointerleave', () => { x(0); y(0); });
      });
    } catch (e) { console.warn('[SAMIRA] GSAP gagal', e); root.classList.remove('fx-gsap'); G.set?.('.reveal', { clearProps: 'all' }); $$('.reveal').forEach((r) => r.classList.add('in')); }
  }

  /* ---- Motion: transisi panel & pegas tekan ---- */
  let M = null;
  try { M = await import('https://cdn.jsdelivr.net/npm/motion@11.11.17/+esm'); } catch { /* opsional */ }
  if (M?.animate) {
    const { animate, stagger } = M;
    $$('#rd-panel, #sdg-panel, #pipe-panel').forEach((p) => new MutationObserver(() => animate(p, { opacity: [0, 1], transform: ['translateY(14px)', 'translateY(0px)'] }, { duration: 0.5, ease: [0.16, 1, 0.3, 1] })).observe(p, { childList: true }));
    const sel = '[role=tab], .seg button, .chip, .filter button, #team-filter button';
    document.addEventListener('pointerdown', (e) => { const b = e.target.closest?.(sel); if (b) animate(b, { scale: 0.95 }, { type: 'spring', stiffness: 520, damping: 26 }); });
    const up = (e) => { const b = e.target.closest?.(sel); if (b) animate(b, { scale: 1 }, { type: 'spring', stiffness: 380, damping: 14 }); };
    document.addEventListener('pointerup', up); document.addEventListener('pointerout', up);
    const st = $('#stations'); if (st) { const mo = new MutationObserver(() => { if (st.children.length) { mo.disconnect(); animate(st.children, { opacity: [0, 1], transform: ['translateX(-18px)', 'translateX(0px)'] }, { delay: stagger(0.1), duration: 0.7, ease: [0.16, 1, 0.3, 1] }); } }); mo.observe(st, { childList: true }); }
  }
}
