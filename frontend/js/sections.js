import { $, $$, esc, REDUCED } from './util.js';
const C = window.SAMIRA_CONTENT, CFG = window.SAMIRA_CONFIG;

/* Pil geser untuk kontrol segmented / tab. */
export function slider(root, itemSel) {
  let pill = $('.pill', root); if (!pill) { pill = document.createElement('span'); pill.className = 'pill'; root.prepend(pill); }
  const move = () => { const a = $(itemSel + '.on', root); if (!a) return; pill.style.width = a.offsetWidth + 'px'; pill.style.transform = `translateX(${a.offsetLeft}px)`; pill.style.height = a.offsetHeight + 'px'; pill.style.top = a.offsetTop + 'px'; };
  new ResizeObserver(move).observe(root); new MutationObserver(move).observe(root, { subtree: true, attributes: true, attributeFilter: ['class'] }); root.addEventListener('click', () => requestAnimationFrame(move)); requestAnimationFrame(move); document.fonts?.ready.then(move); return move;
}
/* Tab generik: tombol aktif + panel yang menyala ulang dengan fade. */
function tabs(root, items, render, panel) {
  const btns = $$('[role=tab]', root);
  const show = (i) => { btns.forEach((b, k) => { b.classList.toggle('on', k === i); b.setAttribute('aria-selected', k === i); }); panel.classList.remove('swap'); void panel.offsetWidth; panel.classList.add('swap'); panel.innerHTML = render(items[i], i); };
  btns.forEach((b, i) => b.addEventListener('click', () => show(i))); show(0);
}

export function initContent() {
  /* Tentang: tahap R&D + SDG */
  const P = C.RD_PROTOTYPING_PHASES;
  $('#rd-tabs').innerHTML = P.map((p) => `<button type="button" role="tab" class="mono">Tahap ${p.step}</button>`).join('');
  tabs($('#rd-tabs'), P, (p) => `<div class="row-b"><span class="chip">Tahap ${p.step} dari 05</span><span class="mono teal sm">${esc(p.deliverable)}</span></div><h4>${esc(p.title)}</h4><p class="muted">${esc(p.summary)}</p>`, $('#rd-panel'));
  slider($('#rd-tabs'), '[role=tab]');
  const G = C.SDG_GOALS;
  $('#sdg-tabs').innerHTML = G.map((g) => `<button type="button" role="tab"><span><small class="mono">${esc(g.number)}</small><b>${esc(g.title)}</b></span><i>→</i></button>`).join('');
  tabs($('#sdg-tabs'), G, (g) => `<p class="mono teal sm">${esc(g.number)} · Target Ekologi Samarinda</p><h4>${esc(g.title)}</h4><p class="muted">${esc(g.description)}</p>`, $('#sdg-panel'));

  /* Perangkat IoT */
  const S = C.PIPELINE_STAGES;
  $('#pipe-tabs').innerHTML = S.map((s) => `<button type="button" role="tab"><div class="row-b mono sm"><span>0${s.step} · ${esc(s.layer)}</span><span class="state">Tinjau</span></div><h3>${esc(s.title)}</h3><p class="muted">${esc(s.description)}</p><p class="mono teal sm">${esc(s.detailLabel)}</p></button>`).join('');
  tabs($('#pipe-tabs'), S, (s) => `<div><p class="mono teal sm">Tahap 0${s.step} · ${esc(s.protocolNote)}</p><p>${esc(s.flowHighlight)}</p></div><span class="chip">${esc(s.layer)}</span>`, $('#pipe-panel'));
  $$('#pipe-tabs [role=tab]').forEach((b) => b.addEventListener('click', () => $$('#pipe-tabs .state').forEach((s, k) => (s.textContent = $$('#pipe-tabs [role=tab]')[k].classList.contains('on') ? 'Aktif' : 'Tinjau'))));
  $('#pipe-tabs .state').textContent = 'Aktif';
  const H = C.HARDWARE_SPECS, short = { mq135: 'MQ-135', dht22: 'DHT22', esp32: 'ESP32' };
  $('#hw-tabs').innerHTML = H.map((h) => `<button type="button" role="tab">${short[h.id] || esc(h.name)}</button>`).join('');
  tabs($('#hw-tabs'), H, (h) => `<p class="mono teal sm">${esc(h.category)}</p><h4>${esc(h.name)}</h4><p>${esc(h.role)}</p><p class="muted">${esc(h.summary)}</p><div class="specs">${h.specs.map((s) => `<div><span class="mono sm muted">${esc(s.label)}</span><b>${esc(s.value)}</b></div>`).join('')}</div><div class="pins"><p class="mono teal sm">Koneksi Pin &amp; Perakitan Breadboard</p><p class="mono sm">${esc(h.pinMapping)}</p></div>`, $('#hw-panel'));
  const K = C.SYSTEM_SECURITY_HIGHLIGHTS;
  $('#sec-tabs').innerHTML = K.map((k) => `<button type="button" role="tab">${esc(k.badge)}</button>`).join('');
  tabs($('#sec-tabs'), K, (k) => `<span class="chip">${esc(k.badge)}</span><h4>${esc(k.title)}</h4><p class="muted">${esc(k.summary)}</p>`, $('#sec-panel'));

  /* Video: pemutar ringan (iframe dimuat saat diklik) + jelajah bagian sistem yang dibahas, tanpa penanda waktu. */
  const V = C.VIDEO_DOCUMENTATION_CHAPTERS, raw = CFG.YOUTUBE_URL || C.SAMIRA_YOUTUBE_CONFIG.videoUrl;
  const id = (raw.match(/^[\w-]{11}$/) || raw.match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([\w-]{11})/) || [])[1];
  const box = $('#yt-box');
  if (id) $('#yt-thumb').src = `https://i.ytimg.com/vi/${id}/hqdefault.jpg`; else box.innerHTML = '<p class="muted" style="padding:24px">Video belum dikonfigurasi.</p>';
  $('#yt-thumb')?.addEventListener('error', (e) => e.target.remove());
  const play = () => {
    if (!id || box.querySelector('iframe')) return;
    const f = document.createElement('iframe'); f.title = 'Dokumentasi Video SAMIRA'; f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture'; f.referrerPolicy = 'strict-origin-when-cross-origin'; f.allowFullscreen = true;
    f.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1`; box.append(f); box.classList.add('playing');
  };
  $('#yt-face')?.addEventListener('click', play);
  $('#yt-ext').href = id ? `https://www.youtube.com/watch?v=${id}` : '#';
  const ic = (d) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
  const ICON = ['<img src="assets/logo.png" alt="">',
    ic('<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>'),
    ic('<rect x="3" y="4" width="18" height="6" rx="1.5"/><rect x="3" y="14" width="18" height="6" rx="1.5"/><path d="M7 7h.01M7 17h.01"/>'),
    ic('<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4M7 13l3-3 3 2 4-5"/>')];
  const trk = $('#v-track'), det = $('#v-detail'), sec = $('#dokumentasi-video');
  trk.style.setProperty('--n', V.length);
  trk.innerHTML = '<div class="vt-line" aria-hidden="true"><i class="vt-fill"></i><b class="vt-pkt"></b></div>' + V.map((c, i) => `<button type="button" role="tab" class="vt-node" aria-selected="false" data-i="${i}"><span class="vt-ic">${ICON[i] || ICON[0]}</span><span class="mono vt-n">${esc(c.number)}</span><strong>${esc(c.division)}</strong></button>`).join('');
  const nodes = $$('.vt-node', trk); let cur = -1, touched = false, hov = false, vis = false;
  const go = (i, byUser) => {
    if (byUser) touched = true; if (i === cur) return; cur = i; const c = V[i];
    nodes.forEach((b, k) => { b.classList.toggle('on', k === i); b.classList.toggle('done', k < i); b.setAttribute('aria-selected', k === i); b.tabIndex = k === i ? 0 : -1; });
    trk.style.setProperty('--p', V.length > 1 ? i / (V.length - 1) : 0);
    det.classList.remove('swap'); void det.offsetWidth;
    det.innerHTML = `<div class="v-top"><p class="eyebrow mono">Bagian ${esc(c.number)} · ${esc(c.division)}</p><span class="mono sm muted">${i + 1} / ${V.length}</span></div><h3>${esc(c.title)}</h3><p class="muted">${esc(c.description)}</p><ul class="v-chips">${(c.highlights || []).map((h, k) => `<li style="--i:${k}">${esc(h)}</li>`).join('')}</ul><div class="v-cta"><button type="button" class="btn sm v-play">▶ Tonton Videonya</button><span class="v-arrows"><button type="button" class="v-prev" aria-label="Bagian sebelumnya">‹</button><button type="button" class="v-next" aria-label="Bagian berikutnya">›</button></span></div>`;
    det.classList.add('swap');
  };
  trk.addEventListener('click', (e) => { const b = e.target.closest('.vt-node'); if (b) go(+b.dataset.i, true); });
  trk.addEventListener('keydown', (e) => { const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key]; if (!d) return; e.preventDefault(); go((cur + d + V.length) % V.length, true); nodes[cur].focus(); });
  det.addEventListener('click', (e) => { if (e.target.closest('.v-play')) { play(); $('#yt-box').scrollIntoView({ behavior: 'smooth', block: 'center' }); } else if (e.target.closest('.v-next')) go((cur + 1) % V.length, true); else if (e.target.closest('.v-prev')) go((cur - 1 + V.length) % V.length, true); });
  [trk, det].forEach((el) => { el.addEventListener('pointerenter', () => (hov = true)); el.addEventListener('pointerleave', () => (hov = false)); });
  new IntersectionObserver((es) => { vis = es[es.length - 1].isIntersecting; }, { threshold: 0.2 }).observe(sec);
  setInterval(() => { if (!touched && !hov && vis && !document.hidden && !REDUCED) go((cur + 1) % V.length); }, 6500);
  go(0);

  /* Tim */
  const D = ['Semua', 'IoT Engineer', 'Backend', 'Frontend', 'Tim Riset & Jurnal'];
  $('#team-filter').innerHTML = D.map((d) => `<button type="button" aria-pressed="false">${esc(d)}</button>`).join('');
  const IG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6" fill="currentColor"/></svg>';
  const ig = (m) => { const u = (CFG.TEAM_INSTAGRAM || {})[m.id] || m.instagram; if (!u) return ''; const h = String(u).replace(/\/+$/, '').split('/').pop(); return `<a class="ig" href="${esc(u)}" target="_blank" rel="noopener noreferrer" aria-label="Instagram ${esc(m.name)}">${IG}<span>@${esc(h)}</span></a>`; };
  const grid = $('#team-grid');
  grid.innerHTML = C.SAMIRA_TEAM.map((m) => `<article class="member" data-div="${esc(m.division)}"><div class="portrait"><span class="ini">${esc(m.initials)}</span><img src="${esc(m.photoUrl)}" alt="Foto ${esc(m.name)}, ${esc(m.role)} SAMIRA" loading="lazy" onerror="this.remove()"></div><p class="mono teal sm">${esc(m.division)} · ${esc(m.affiliation)}</p><h3>${esc(m.name)}</h3><p><b>${esc(m.role)}</b></p><p class="muted sm">${esc(m.focus)}</p>${ig(m)}</article>`).join('');
  const fb = $$('#team-filter button');
  fb.forEach((b, i) => b.addEventListener('click', () => { fb.forEach((x, k) => { x.classList.toggle('on', k === i); x.setAttribute('aria-pressed', k === i); }); $$('.member', grid).forEach((m) => m.classList.toggle('hide', i > 0 && m.dataset.div !== D[i])); }));
  fb[0].classList.add('on'); fb[0].setAttribute('aria-pressed', true); slider($('#team-filter'), 'button');

  /* Survei */
  const Q = C.SURVEY_EVALUATION_PILLARS;
  $('#sv-tabs').innerHTML = Q.map((q) => `<button type="button" role="tab"><small class="mono">Aspek ${esc(q.step)}</small><b>${esc(q.title)}</b></button>`).join('');
  tabs($('#sv-tabs'), Q, (q) => `<p class="quote">&ldquo;${esc(q.questionPreview)}&rdquo;</p><p class="mono sm sage">Dampak Evaluasi: ${esc(q.impact)}</p>`, $('#sv-panel'));
  $('#sv-link').href = CFG.SURVEY_URL;
}

/* Navbar: progres gulir, scroll-spy, drawer mobile, kemunculan bagian saat digulir. */
export function initChrome() {
  const secs = ['beranda', 'pemantauan', 'tentang', 'perangkat', 'dokumentasi-video', 'tim', 'survei'].map((i) => document.getElementById(i));
  const links = $$('#nav a[data-s]');
  /* Scroll-spy: tautan aktif = bagian terakhir yang bagian atasnya sudah melewati garis 35% tinggi layar. */
  let spyRaf = 0;
  const spyNow = () => {
    spyRaf = 0; const line = innerHeight * 0.35; let cur = null;
    for (const s of secs) if (s && s.getBoundingClientRect().top <= line) cur = s.id;
    links.forEach((a) => { const on = a.dataset.s === cur; if (a.classList.contains('on') !== on) a.classList.toggle('on', on); });
  };
  const spyQ = () => { if (!spyRaf) spyRaf = requestAnimationFrame(spyNow); };
  addEventListener('scroll', spyQ, { passive: true }); addEventListener('resize', spyQ); addEventListener('load', spyQ); spyNow();
  const btn = $('#menu'), dr = $('#drawer');
  btn.addEventListener('click', () => { const o = dr.classList.toggle('open'); btn.setAttribute('aria-expanded', o); });
  $$('#drawer a').forEach((a) => a.addEventListener('click', () => { dr.classList.remove('open'); btn.setAttribute('aria-expanded', false); }));
  const rv = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); rv.unobserve(e.target); } }), { threshold: 0.12 });
  $$('.reveal').forEach((e) => rv.observe(e));
}
