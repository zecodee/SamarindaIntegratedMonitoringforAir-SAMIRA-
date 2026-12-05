import { $, $$, esc } from './util.js';
const C = window.SAMIRA_CONTENT, CFG = window.SAMIRA_CONFIG;

/* Pil geser untuk kontrol segmented / tab. */
export function slider(root, itemSel) {
  let pill = $('.pill', root); if (!pill) { pill = document.createElement('span'); pill.className = 'pill'; root.prepend(pill); }
  const move = () => { const a = $(itemSel + '.on', root); if (!a) return; pill.style.width = a.offsetWidth + 'px'; pill.style.transform = `translateX(${a.offsetLeft}px)`; pill.style.height = a.offsetHeight + 'px'; pill.style.top = a.offsetTop + 'px'; };
  new ResizeObserver(move).observe(root); requestAnimationFrame(move); return move;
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

  /* Video */
  const V = C.VIDEO_DOCUMENTATION_CHAPTERS, raw = CFG.YOUTUBE_URL || C.SAMIRA_YOUTUBE_CONFIG.videoUrl;
  const id = (raw.match(/^[\w-]{11}$/) || raw.match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([\w-]{11})/) || [])[1];
  const frame = $('#yt');
  if (id) frame.src = `https://www.youtube-nocookie.com/embed/${id}?rel=0&modestbranding=1&enablejsapi=1`; else frame.replaceWith(Object.assign(document.createElement('p'), { className: 'muted', textContent: 'Video belum dikonfigurasi.' }));
  const cmd = (f, a = []) => frame.contentWindow?.postMessage(JSON.stringify({ event: 'command', func: f, args: a }), '*');
  $('#ch-tabs').innerHTML = V.map((c) => `<button type="button" role="tab"><span class="row-b mono sm"><span>${esc(c.number)} · ${esc(c.division)}</span><span>${esc(c.timestamp)}</span></span><h3>${esc(c.title)}</h3><p class="muted clamp">${esc(c.description)}</p></button>`).join('');
  let cur = V[0];
  tabs($('#ch-tabs'), V, (c) => { cur = c; return `<div class="row-b mono sm"><span>Bab ${esc(c.number)} · ${esc(c.division)}</span><span>${esc(c.timestamp)} / ${esc(C.SAMIRA_YOUTUBE_CONFIG.totalDurationLabel)}</span></div><p><b>${esc(c.title)}</b></p><p class="muted sm">${esc(c.highlights.join(' · '))}</p>`; }, $('#ch-panel'));
  $$('#ch-tabs [role=tab]').forEach((b, i) => b.addEventListener('click', () => cmd('seekTo', [V[i].startSeconds, true])));
  $('#yt-play').addEventListener('click', () => { cmd('seekTo', [cur.startSeconds, true]); cmd('playVideo'); });
  $('#yt-ext').href = id ? `https://www.youtube.com/watch?v=${id}` : '#';

  /* Tim */
  const D = ['Semua', 'IoT', 'Backend', 'Frontend', 'Tim Riset & Jurnal'];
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
  const bar = $('#progress'), secs = ['beranda', 'pemantauan', 'tentang', 'perangkat', 'dokumentasi-video', 'tim', 'survei'].map((i) => document.getElementById(i));
  const links = $$('#nav a[data-s]'); let tgt = 0, cur = 0;
  const loop = () => { cur += (tgt - cur) * 0.2; bar.style.transform = `scaleX(${cur.toFixed(4)})`; if (Math.abs(tgt - cur) > 0.001) requestAnimationFrame(loop); };
  addEventListener('scroll', () => { const h = document.documentElement; tgt = h.scrollTop / Math.max(1, h.scrollHeight - h.clientHeight); requestAnimationFrame(loop); }, { passive: true });
  const spy = new IntersectionObserver((es) => { const v = es.filter((e) => e.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0]; if (v) links.forEach((a) => a.classList.toggle('on', a.dataset.s === v.target.id)); }, { rootMargin: '-25% 0px -55% 0px', threshold: [0.1, 0.3, 0.6] });
  secs.forEach((s) => s && spy.observe(s));
  const btn = $('#menu'), dr = $('#drawer');
  btn.addEventListener('click', () => { const o = dr.classList.toggle('open'); btn.setAttribute('aria-expanded', o); });
  $$('#drawer a').forEach((a) => a.addEventListener('click', () => { dr.classList.remove('open'); btn.setAttribute('aria-expanded', false); }));
  const rv = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); rv.unobserve(e.target); } }), { threshold: 0.12 });
  $$('.reveal').forEach((e) => rv.observe(e));
}
