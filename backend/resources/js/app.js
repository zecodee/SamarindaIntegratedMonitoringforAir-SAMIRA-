/**
 * SAMIRA Admin — lapisan interaktivitas.
 *
 * Seluruh perilaku dipasang lewat atribut data-* sehingga tiap halaman
 * cukup memakai markup deklaratif tanpa JS tambahan:
 *
 *   [data-sam-clock]                       → jam WITA berjalan
 *   [data-rel-time]                        → waktu relatif ("4 menit lalu")
 *   [data-count]  [data-decimals]          → angka berhitung naik saat masuk
 *   [data-sam-dropdown]                    → menu tarik-turun
 *   [data-sam-modal-open="id"]             → buka modal
 *   [data-sam-modal-close]                 → tutup modal
 *   [data-sam-confirm] [data-sam-message]  → form konfirmasi lewat modal
 *   [data-sam-copy]                        → salin teks ke clipboard
 *   [data-sam-token-modal]                 → modal token perangkat (sekali tampil)
 *   [data-sam-toggle-password]             → lihat/sembunyi kata sandi
 *   [data-sam-chart]                       → render Chart.js dari JSON payload
 *   [data-sam-chart-series]                → tombol seri (toggle dataset)
 *   [data-sam-live] [data-sam-live-region] → polling endpoint live: tukar isi
 *                                             region saat data berubah (realtime)
 *   [data-sam-flash]                       → flash session → toast
 *   [data-sam-sidebar-toggle]              → sidebar mobile/collapse
 *   [data-sam-submitting]                  → status "memproses..." pada form
 *   [data-sam-select-all]                  → pilih semua baris tabel
 *   [data-sam-map-picker]                  → peta pemilih titik (form lokasi)
 */

import Chart from 'chart.js/auto';

/* Ekspos untuk keperluan pengujian/pengawasan (tanpa dependensi lain). */
window.Chart = Chart;

/* ============================================================
 * Utilitas dasar
 * ============================================================ */

const SAM = {
    chartDefaults: {
        color: '#5d756e',
        font: { family: "'JetBrains Mono', monospace", size: 11 },
    },
};

window.SAM = SAM;

const formatThousands = new Intl.NumberFormat('id-ID');

function fmtNumber(value, decimals = 0) {
    return Number(value).toLocaleString('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

function escapeHtml(text) {
    const el = document.createElement('div');
    el.textContent = String(text);
    return el.innerHTML;
}

function debounce(fn, ms = 250) {
    let t;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}

/* Pasang listener hanya sekali per elemen — aman dipanggil ulang pada
 * elemen hasil tukar region live (data-sam-live-region). */
function once(el, key = 'samBound') {
    if (!el || el.dataset[key]) return false;
    el.dataset[key] = '1';
    return true;
}

/* ============================================================
 * Toast
 * ============================================================ */

const TOAST_ICONS = {
    success: '<path d="M20 6 9 17l-5-5"/>',
    error: '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
    warning: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 20h16a2 2 0 0 0 1.73-2Z"/><path d="M12 9v4M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
};
const TOAST_COLOR = {
    success: 'var(--color-leaf)',
    error: 'var(--color-severe)',
    warning: 'var(--color-warn)',
    info: 'var(--color-leaf-600)',
};

function toast(message, type = 'success', duration = 4200) {
    let host = document.querySelector('[data-sam-toasts]');
    if (!host) {
        host = document.createElement('div');
        host.setAttribute('data-sam-toasts', '');
        host.className =
            'pointer-events-none fixed z-[70] bottom-4 right-4 flex flex-col gap-3 max-w-[calc(100vw-2rem)]';
        document.body.appendChild(host);
    }

    const el = document.createElement('div');
    el.className = 'toast';
    el.setAttribute('role', 'status');
    el.innerHTML = `
        <span class="mt-0.5 shrink-0" style="color:${TOAST_COLOR[type] ?? TOAST_COLOR.info}">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${TOAST_ICONS[type] ?? TOAST_ICONS.info}</svg>
        </span>
        <p class="text-sm leading-relaxed text-ink m-0 pr-3">${escapeHtml(message)}</p>
        <button type="button" class="btn btn-ghost btn-icon shrink-0 -mr-1 -mt-1" aria-label="Tutup notifikasi">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <span class="toast-progress" style="animation-duration:${duration}ms"></span>
    `;

    const dismiss = () => {
        el.classList.add('toast-out');
        el.addEventListener('animationend', () => el.remove(), { once: true });
    };

    el.querySelector('button').addEventListener('click', dismiss);
    host.appendChild(el);
    setTimeout(dismiss, duration);
}

SAM.toast = toast;

/* Flash session Laravel → toast.
 * Saat modal token perangkat sedang terbuka, toast ditunda agar tidak
 * menumpuk di atas kartu modal (bug lama: tombol modal tak bisa ditekan). */
const flashQueue = [];
let tokenModalOpen = false;

function flushFlashQueue() {
    while (flashQueue.length) {
        const { message, type } = flashQueue.shift();
        toast(message, type);
    }
}

function initFlashToasts() {
    document.querySelectorAll('[data-sam-flash]').forEach((node) => {
        const type = node.dataset.samFlash || 'success';
        if (tokenModalOpen) {
            flashQueue.push({ message: node.textContent.trim(), type });
        } else {
            toast(node.textContent.trim(), type);
        }
        node.remove();
    });
}

/* ============================================================
 * Jam WITA + waktu relatif
 * ============================================================ */

const WITA = 'Asia/Makassar';

function initClocks() {
    const clocks = document.querySelectorAll('[data-sam-clock]');
    if (!clocks.length) return;

    const tick = () => {
        const now = new Date();
        const parts = new Intl.DateTimeFormat('id-ID', {
            timeZone: WITA,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).formatToParts(now);
        const get = (type) => parts.find((p) => p.type === type)?.value ?? '';
        const label = `${get('hour')}:${get('minute')}:${get('second')} WITA`;
        clocks.forEach((c) => (c.textContent = label));
    };

    tick();
    setInterval(tick, 1000);
}

function relativeTime(iso) {
    const date = new Date(String(iso).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return iso;

    const diff = Date.now() - date.getTime();
    const minutes = Math.floor(diff / 60000);

    if (minutes < 1) return 'baru saja';
    if (minutes < 60) return `${minutes} menit lalu`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours} jam lalu`;
    const days = Math.floor(hours / 24);
    if (days < 7) return `${days} hari lalu`;
    return new Intl.DateTimeFormat('id-ID', {
        timeZone: WITA,
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

function initRelativeTimes() {
    /* Node di-query ulang pada tiap detik supaya elemen hasil tukar region
     * live juga ikut diperbarui (node lama terganti oleh innerHTML swap). */
    const update = () =>
        document.querySelectorAll('[data-rel-time]').forEach((n) => (n.textContent = relativeTime(n.dataset.relTime)));
    update();
    setInterval(update, 30000);
}

SAM.relativeTime = relativeTime;

/* ============================================================
 * Angka berhitung naik (count-up)
 * ============================================================ */

function initCounters(root = document, { silent = false } = {}) {
    const nodes = (root instanceof Element ? root : document).querySelectorAll('[data-count]');
    if (!nodes.length) return;

    /* Mode silent: angka langsung ditulis final tanpa animasi hitung —
     * dipakai untuk elemen hasil tukar region live agar nilai tidak
     * "menghitung dari nol" setiap kali data masuk. */
    if (silent) {
        nodes.forEach((el) => {
            const target = Number(el.dataset.count);
            const decimals = Number(el.dataset.decimals || 0);
            if (Number.isFinite(target)) el.textContent = (el.dataset.prefix || '') + fmtNumber(target, decimals);
        });
        return;
    }

    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                io.unobserve(el);

                const target = Number(el.dataset.count);
                const decimals = Number(el.dataset.decimals || 0);
                const prefix = el.dataset.prefix || '';
                const duration = 700;
                const start = performance.now();

                const step = (now) => {
                    const t = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - t, 3);
                    el.textContent = prefix + fmtNumber(target * eased, decimals);
                    if (t < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            });
        },
        { threshold: 0.4 }
    );

    nodes.forEach((n) => io.observe(n));
}

/* ============================================================
 * Dropdown
 * ============================================================ */

function initDropdowns() {
    document.querySelectorAll('[data-sam-dropdown]').forEach((wrap) => {
        const btn = wrap.querySelector('[data-sam-dropdown-btn]');
        const menu = wrap.querySelector('[data-sam-dropdown-menu]');
        if (!btn || !menu) return;

        const close = () => {
            menu.classList.add('hidden');
            menu.classList.remove('animate-scale-in');
        };

        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = !menu.classList.contains('hidden');
            document.querySelectorAll('[data-sam-dropdown-menu]').forEach((m) => m.classList.add('hidden'));
            if (!open) {
                menu.classList.remove('hidden');
                menu.classList.add('animate-scale-in');
            }
        });

        wrap.addEventListener('click', (e) => e.stopPropagation());
        menu.querySelectorAll('a, button').forEach((item) => item.addEventListener('click', close));
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-sam-dropdown-menu]:not(.hidden)').forEach((m) => {
            m.classList.add('hidden');
            m.classList.remove('animate-scale-in');
        });
    });
}

/* ============================================================
 * Modal
 * ============================================================ */

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;

    modal.classList.remove('hidden');
    document.documentElement.style.overflow = 'hidden';
    const first = modal.querySelector(FOCUSABLE);
    if (first) first.focus();

    if (!modal.dataset.bound) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal || e.target.closest('[data-sam-modal-close]')) closeModal(modal);
        });
        modal.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal(modal);
            if (e.key === 'Tab') {
                const items = [...modal.querySelectorAll(FOCUSABLE)];
                if (!items.length) return;
                const firstItem = items[0];
                const lastItem = items[items.length - 1];
                if (e.shiftKey && document.activeElement === firstItem) {
                    e.preventDefault();
                    lastItem.focus();
                } else if (!e.shiftKey && document.activeElement === lastItem) {
                    e.preventDefault();
                    firstItem.focus();
                }
            }
        });
        modal.dataset.bound = '1';
    }
}

function closeModal(modal) {
    modal.classList.add('hidden');
    document.documentElement.style.overflow = '';
}

SAM.openModal = openModal;
SAM.closeModal = closeModal;

function initModals() {
    document.querySelectorAll('[data-sam-modal-open]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openModal(btn.dataset.samModalOpen);
        });
    });
}

/* ============================================================
 * Konfirmasi form (pengganti confirm() bawaan)
 * ============================================================ */

function initConfirmForms(root = document) {
    (root instanceof Element ? root : document).querySelectorAll('form[data-sam-confirm]').forEach((form) => {
        if (!once(form)) return;
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === '1') {
                delete form.dataset.confirmed;
                return;
            }

            e.preventDefault();

            const message = form.dataset.samMessage || 'Lanjutkan aksi ini?';
            const title = form.dataset.samTitle || 'Konfirmasi';
            const confirmText = form.dataset.samConfirmText || 'Ya, lanjutkan';
            const danger = form.dataset.samDanger !== 'false';

            openModal('sam-confirm-modal');

            const modal = document.getElementById('sam-confirm-modal');
            modal.querySelector('[data-confirm-title]').textContent = title;
            modal.querySelector('[data-confirm-body]').textContent = message;

            const yesBtn = modal.querySelector('[data-confirm-yes]');
            const newYes = yesBtn.cloneNode(true);
            yesBtn.replaceWith(newYes);
            newYes.classList.remove('btn-primary');
            newYes.classList.add(danger ? 'btn-danger' : 'btn-primary');

            newYes.addEventListener('click', () => {
                form.dataset.confirmed = '1';
                closeModal(modal);
                form.requestSubmit();
            });
        });
    });
}

/* ============================================================
 * Salin ke clipboard (dengan fallback untuk konteks non-aman,
 * mis. http:// alamat LAN) + umpan balik pada tombol.
 * ============================================================ */

async function copyText(text) {
    if (!text) return false;

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch {}

    /* Fallback klasik — tetap berfungsi tanpa Secure Context. */
    try {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        ta.setSelectionRange(0, text.length);
        const ok = document.execCommand('copy');
        ta.remove();
        return ok;
    } catch {
        return false;
    }
}

function initCopyButtons() {
    document.querySelectorAll('[data-sam-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            let text = btn.dataset.samCopy;
            const targetSel = btn.dataset.samCopyTarget;
            if (targetSel) {
                const target = document.querySelector(targetSel);
                text = target ? target.textContent.trim() : '';
            }
            if (!text) return;

            const ok = await copyText(text);
            toast(ok ? 'Berhasil disalin ke clipboard.' : 'Gagal menyalin — salin manual dari teks.', ok ? 'success' : 'error', 2600);
        });
    });
}

/* ============================================================
 * Modal token perangkat (dirender server, tampil sekali).
 * Mandiri: tidak bergantung pada openModal() — handler dipasang
 * langsung sehingga tombol "Salin Token" dan "Sudah Tersimpan"
 * benar-benar dapat ditekan.
 * ============================================================ */

function initTokenModal() {
    const modal = document.getElementById('sam-token-modal');
    if (!modal) return;

    tokenModalOpen = true;
    document.documentElement.style.overflow = 'hidden';

    const dismiss = () => {
        tokenModalOpen = false;
        modal.classList.add('modal-closing');
        modal.addEventListener('animationend', () => {
            modal.remove();
            document.documentElement.style.overflow = '';
            flushFlashQueue();
        }, { once: true });
        /* Jeda cadangan bila animasi diblokir (reduced-motion). */
        setTimeout(() => {
            if (modal.isConnected) {
                modal.remove();
                document.documentElement.style.overflow = '';
                flushFlashQueue();
            }
        }, 400);
    };

    /* Tutup: tombol, tombol Escape — klik backdrop sengaja TIDAK
     * menutup agar token tidak hilang karena klik ngawur. */
    modal.querySelectorAll('[data-sam-modal-close]').forEach((btn) => btn.addEventListener('click', dismiss));
    modal.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') dismiss();
    });

    /* Fokus awal ke tombol salin agar bisa langsung ditekan. */
    const copyBtn = modal.querySelector('[data-sam-token-copy]');
    setTimeout(() => copyBtn?.focus(), 250);

    /* Salin token + umpan balik langsung pada tombol. */
    const label = copyBtn?.querySelector('span');
    const labelDefault = label ? label.textContent : null;

    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const value = modal.querySelector('#sam-token-value')?.textContent.trim() ?? '';
            if (!value) return;

            const ok = await copyText(value);
            const box = modal.querySelector('[data-sam-token-box]');

            if (ok) {
                box?.classList.add('copied');
                copyBtn.classList.add('btn-copied');
                if (label) label.textContent = 'Tersalin';
                setTimeout(() => {
                    box?.classList.remove('copied');
                    copyBtn.classList.remove('btn-copied');
                    if (label) label.textContent = labelDefault;
                }, 2200);
            } else {
                /* Pilih teks token agar mudah disalin manual (Ctrl+C). */
                const range = document.createRange();
                const node = modal.querySelector('#sam-token-value');
                if (node) {
                    range.selectNodeContents(node);
                    const sel = window.getSelection();
                    sel?.removeAllRanges();
                    sel?.addRange(range);
                    toast('Browser memblokir clipboard — teks token sudah diseleksi, tekan Ctrl+C.', 'warning', 5000);
                }
            }
        });
    }

    /* Klik pada kotak token = salin juga (perilaku cepat). */
    modal.querySelector('[data-sam-token-box]')?.addEventListener('click', () => copyBtn?.click());
}

/* ============================================================
 * Kata sandi: lihat / sembunyikan
 * ============================================================ */

function initPasswordToggles() {
    document.querySelectorAll('[data-sam-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.querySelector(btn.dataset.samTogglePassword);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
            btn.querySelectorAll('[data-icon-eye], [data-icon-eye-off]').forEach((icon) => icon.classList.toggle('hidden'));
        });
    });
}

/* ============================================================
 * Sidebar
 * ============================================================ */

function initSidebar() {
    const sidebar = document.getElementById('sam-sidebar');
    const overlay = document.getElementById('sam-sidebar-overlay');
    if (!sidebar) return;

    document.querySelectorAll('[data-sam-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const isDesktop = window.matchMedia('(min-width: 1024px)').matches;
            if (isDesktop) {
                document.documentElement.classList.toggle('sidebar-collapsed');
                const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
                try {
                    localStorage.setItem('samira.sidebar', collapsed ? '1' : '0');
                } catch {}
            } else {
                sidebar.classList.toggle('mobile-open');
                overlay?.classList.toggle('hidden');
            }
        });
    });

    overlay?.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        overlay.classList.add('hidden');
    });

    try {
        if (localStorage.getItem('samira.sidebar') === '1') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    } catch {}
}

/* ============================================================
 * Form: status "memproses"
 * ============================================================ */

function initSubmittingForms(root = document) {
    (root instanceof Element ? root : document).querySelectorAll('form[data-sam-submitting]').forEach((form) => {
        if (!once(form)) return;
        form.addEventListener('submit', () => {
            const btn = form.querySelector('[type="submit"]');
            if (!btn || btn.dataset.samFree) return;
            window.setTimeout(() => {
                btn.dataset.origin = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML =
                    '<svg class="w-4 h-4 animate-spin-slow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg><span>Memproses…</span>';
            }, 30);
        });
    });
}

/* ============================================================
 * Pilih semua baris
 * ============================================================ */

function initSelectAll() {
    const master = document.querySelector('[data-sam-select-all]');
    if (!master) return;
    /* Bisa dipasang ulang: saat region live menukar isi form aksi massal,
     * master dan baris adalah elemen baru yang belum terpasang listener. */

    const form = master.closest('form');
    const boxes = () => [...document.querySelectorAll('[data-sam-row-check]:not(:disabled)')];
    const counter = document.querySelector('[data-sam-selected-count]');

    const refresh = () => {
        const all = boxes();
        const checked = all.filter((b) => b.checked).length;
        master.checked = all.length > 0 && checked === all.length;
        master.indeterminate = checked > 0 && checked < all.length;
        if (counter) counter.textContent = `${checked} dipilih`;
        document.querySelectorAll('[data-sam-bulk-actions]').forEach((el) =>
            el.classList.toggle('hidden', checked === 0)
        );
    };

    if (once(master)) {
        master.addEventListener('change', () => boxes().forEach((b) => (b.checked = master.checked)));
    }
    document.querySelectorAll('[data-sam-row-check]').forEach((b) => {
        if (once(b)) b.addEventListener('change', refresh);
    });
    if (form && once(form, 'samBoundSubmit')) form.addEventListener('submit', refresh);
    refresh();
}

/* ============================================================
 * Chart.js
 * ============================================================ */

function initCharts(root = document) {
    const canvases = (root instanceof Element ? root : document).querySelectorAll('canvas[data-sam-chart]');
    if (!canvases.length) return;

    canvases.forEach((canvas) => {
        if (canvas.__samChart) return; /* sudah digambar (region sama tidak digambar ulang) */
        let payload;
        try {
            payload = JSON.parse(canvas.dataset.samChart);
        } catch {
            return;
        }

        const { labels, series = [], type = 'line', yLeft = {}, yRight = {}, stacked = false } = payload;

        Chart.defaults.font.family = "'JetBrains Mono', monospace";
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#8aa098';

        const rightUsed = series.some((s) => s.axis === 'right');

        const chart = new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: series.map((s) => ({
                    label: s.label,
                    data: s.data,
                    borderColor: s.color,
                    backgroundColor: s.fill
                        ? (ctx) => {
                              const gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, ctx.chart.height ?? 300);
                              gradient.addColorStop(0, s.color + '38');
                              gradient.addColorStop(1, s.color + '05');
                              return gradient;
                          }
                        : s.color,
                    fill: !!s.fill,
                    tension: 0.35,
                    borderWidth: 2.2,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: s.color,
                    pointBorderWidth: 2,
                    yAxisID: s.axis === 'right' ? 'yRight' : 'yLeft',
                    spanGaps: true,
                    stepped: !!s.stepped,
                    borderDash: s.dash === 'dash' ? [5, 4] : undefined,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                stacked,
                animation: {
                    duration: 850,
                    easing: 'easeOutQuart',
                    y: { from: (ctx) => (ctx.type === 'data' && ctx.mode === 'default' ? Math.min(...ctx.dataset.data) * 0.7 : 0) },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#102e29',
                        borderColor: '#1b4740',
                        borderWidth: 1,
                        titleColor: '#d3e5da',
                        bodyColor: '#eef5f1',
                        titleFont: { family: "'JetBrains Mono', monospace", weight: '600' },
                        bodyFont: { family: "'JetBrains Mono', monospace" },
                        padding: 12,
                        cornerRadius: 10,
                        displayColors: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        boxPadding: 4,
                        callbacks: {
                            label: (ctx) => ` ${ctx.dataset.label}: ${fmtNumber(ctx.parsed.y ?? ctx.parsed, payload.decimals ?? 0)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: '#d0e2d8' },
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 8,
                        },
                    },
                    yLeft: {
                        position: 'left',
                        grid: { color: 'rgba(169, 205, 184, 0.25)' },
                        border: { display: false },
                        beginAtZero: yLeft.beginAtZero ?? true,
                        max: yLeft.max,
                        min: yLeft.min,
                        title: yLeft.title ? { display: true, text: yLeft.title, font: { size: 10 } } : undefined,
                        ticks: {
                            callback: (value) => fmtNumber(value, yLeft.decimals ?? 0),
                            maxTicksLimit: 6,
                        },
                    },
                    ...(rightUsed
                        ? {
                              yRight: {
                                  position: 'right',
                                  grid: { display: false },
                                  border: { display: false },
                                  beginAtZero: yRight.beginAtZero ?? true,
                                  max: yRight.max,
                                  min: yRight.min,
                                  title: yRight.title ? { display: true, text: yRight.title, font: { size: 10 } } : undefined,
                                  ticks: {
                                      callback: (value) => fmtNumber(value, yRight.decimals ?? 0),
                                      maxTicksLimit: 6,
                                  },
                              },
                          }
                        : {}),
                },
            },
        });

        /* Registrasi instance pada kanvas — tombol seri me-resolve chart
         * secara dinamis sehingga tetap berfungsi setelah region live
         * menukar kanvas dengan instance Chart.js yang baru. */
        canvas.__samChart = chart;

        /* Tombol toggle seri (di luar kanvas) */
        const scope = canvas.closest('[data-sam-chart-scope]') ?? document;
        scope.querySelectorAll('[data-sam-chart-series]').forEach((btn) => {
            if (!once(btn)) return;
            const idx = Number(btn.dataset.samChartSeries);
            const sync = () => {
                const live = scope.querySelector('canvas[data-sam-chart]')?.__samChart;
                if (!live) return;
                const on = live.isDatasetVisible(idx);
                btn.setAttribute('aria-pressed', String(on));
                btn.classList.toggle('opacity-40', !on);
                btn.style.textDecoration = on ? '' : 'line-through';
            };
            btn.addEventListener('click', () => {
                const live = scope.querySelector('canvas[data-sam-chart]')?.__samChart;
                if (!live) return;
                live.setDatasetVisibility(idx, !live.isDatasetVisible(idx));
                live.update();
                sync();
            });
            sync();
        });
    });
}

/* ============================================================
 * Live region: pembaruan tampilan tanpa muat ulang
 *
 * Halaman menandai diri dengan [data-sam-live="url"] dan kawasan
 * yang dapat diperbarui dengan [data-sam-live-region="id"].
 * Engine ini mem polling endpoint (bawaan 5 detik; sesuaikan lewat
 * data-sam-live-interval dalam milidetik) dengan header versi
 * X-Samira-Version — server menjawab "unchanged" saat tidak ada
 * perubahan, dan mengirim HTML region + hash md5 saat ada.
 * Region yang hash-nya berubah ditukar isinya, chart di dalamnya
 * digambar ulang, interaksi dipasang kembali (bindDynamicRegion).
 * ============================================================ */

function bindDynamicRegion(root) {
    initCounters(root, { silent: true });
    initReadingDetails(root);
    initConfirmForms(root);
    initAutosubmit(root);
    initSubmittingForms(root);
    initSelectAll();
    initCharts(root);

    /* Waktu relatif elemen baru langsung diisi (ticker 30 detik menyusul). */
    root.querySelectorAll('[data-rel-time]').forEach((n) => (n.textContent = relativeTime(n.dataset.relTime)));
}

function initLive() {
    const wrap = document.querySelector('[data-sam-live]');
    if (!wrap) return;

    const base = wrap.dataset.samLive;
    const interval = Math.max(1000, Number(wrap.dataset.samLiveInterval) || 3000);
    /* Versi awal dari render halaman — poll pertama langsung efisien
     * (server cukup menjawab "unchanged") dan perubahan data yang terjadi
     * SEBELUM halaman terbuka pun tetap terdeteksi pada poll berikutnya. */
    let version = wrap.dataset.samLiveVersion || null;
    let busy = false;
    let failures = 0;

    const indicator = document.querySelector('[data-sam-live-indicator]');
    const indicatorText = indicator?.querySelector('[data-sam-live-indicator-text]');
    const stamp = document.querySelector('[data-metric-updated]');

    const setIndicator = (state, text) => {
        if (!indicator) return;
        indicator.classList.remove('hidden');
        indicator.dataset.state = state;
        if (indicatorText && text !== undefined) indicatorText.textContent = text;
    };

    const url = () => {
        if (!location.search) return base;
        return base + (base.includes('?') ? '&' : '?') + location.search.slice(1);
    };

    const restart = (el, cls) => {
        el.classList.remove(cls);
        void el.offsetWidth;
        el.classList.add(cls);
    };

    /* Perbarui chart yang sudah ada di tempat: titik naik/turun dianimasikan
     * singkat, kanvas tidak dibuat ulang. Return true bila berhasil. */
    const patchChart = (el, html) => {
        const cur = el.querySelector('canvas[data-sam-chart]');
        const chart = cur?.__samChart;
        if (!chart) return false;
        const tpl = document.createElement('template');
        tpl.innerHTML = html;
        const next = tpl.content.querySelector('canvas[data-sam-chart]');
        if (!next) return false;
        let p;
        try {
            p = JSON.parse(next.dataset.samChart);
        } catch {
            return false;
        }
        if ((p.series?.length ?? -1) !== chart.data.datasets.length) return false;
        chart.data.labels = p.labels;
        p.series.forEach((sr, i) => (chart.data.datasets[i].data = sr.data));
        chart.options.animation = { duration: 500, easing: 'easeOutCubic' };
        chart.update();
        cur.dataset.samChart = next.dataset.samChart;
        return true;
    };

    /* ---- Morph DOM: hanya bagian yang berbeda yang disentuh ---- */
    const keyOf = (n) => (n.nodeType === 1 ? n.getAttribute('data-key') : null);
    const sameKind = (a, b) => a.nodeType === b.nodeType && (a.nodeType !== 1 || a.tagName === b.tagName);

    /* "1.234,5 °C" → { pre:'', num:1234.5, dec:1, suf:' °C' } */
    const parseNum = (t) => {
        const m = /^(\s*[^\d-]*?)(-?\d{1,3}(?:\.\d{3})*(?:,\d+)?|-?\d+(?:,\d+)?)([^\d]*)$/.exec(t);
        if (!m) return null;
        const raw = m[2].replace(/\./g, '').replace(',', '.');
        return { pre: m[1], num: Number(raw), dec: (m[2].split(',')[1] || '').length, suf: m[3] };
    };

    const tween = (el, from, to, dec, pre, suf) => {
        cancelAnimationFrame(el.__samTw);
        const t0 = performance.now();
        const step = (now) => {
            const t = Math.min((now - t0) / 600, 1);
            const v = from + (to - from) * (1 - Math.pow(1 - t, 3));
            el.textContent = pre + fmtNumber(v, dec) + suf;
            if (t < 1) el.__samTw = requestAnimationFrame(step);
        };
        el.__samTw = requestAnimationFrame(step);
    };

    const isWs = (n) => n.nodeType === 3 && !n.nodeValue.trim();

    const morphAttrs = (a, b) => {
        /* data-sam-bound* = penanda listener yang dipasang JS — jangan dihapus. */
        [...a.attributes].forEach(
            (at) => !at.name.startsWith('data-sam-bound') && !b.hasAttribute(at.name) && a.removeAttribute(at.name)
        );
        [...b.attributes].forEach((at) => a.getAttribute(at.name) !== at.value && a.setAttribute(at.name, at.value));
    };

    const morphNode = (a, b) => {
        if (a.nodeType === 3) {
            if (a.nodeValue.trim() !== b.nodeValue.trim()) {
                a.nodeValue = b.nodeValue;
                if (a.parentElement && a.nodeValue.trim()) restart(a.parentElement, 'value-tick');
            }
            return;
        }
        if (a.nodeType !== 1) return;

        /* Waktu relatif dihitung klien (ticker) — jangan ditimpa teks server. */
        if (a.hasAttribute('data-rel-time')) {
            morphAttrs(a, b);
            a.textContent = relativeTime(a.dataset.relTime);
            return;
        }

        /* Angka: berhitung dari nilai lama ke nilai baru (bukan dari nol). */
        const isNum = a.children.length === 0 && b.children.length === 0
            && (a.hasAttribute('data-count') || a.matches('.kpi-value, .num'));
        const oldText = a.textContent.trim();
        const newText = b.textContent.trim();

        if (isNum && oldText !== newText) {
            const o = parseNum(oldText);
            const n = parseNum(newText);
            morphAttrs(a, b);
            if (o && n && o.dec === n.dec && o.pre === n.pre && o.suf === n.suf) {
                tween(a, o.num, n.num, n.dec, n.pre, n.suf);
                restart(a, 'value-tick');
            } else {
                a.textContent = b.textContent;
                restart(a, 'value-tick');
            }
            return;
        }

        morphAttrs(a, b);
        if (a.tagName === 'CANVAS') return;
        morphChildren(a, b);
    };

    const morphChildren = (a, b) => {
        const keyed = new Map();
        [...a.childNodes].forEach((n) => keyOf(n) !== null && keyed.set(keyOf(n), n));
        const olds = [...a.childNodes];
        const used = new Set();
        let cursor = a.firstChild;

        [...b.childNodes].forEach((nb) => {
            /* Spasi/baris baru antar elemen diabaikan — tanpa ini render pertama
             * menganggap semua elemen berbeda lalu membuatnya ulang (animasi masuk ulang). */
            if (isWs(nb)) return;
            while (cursor && isWs(cursor)) cursor = cursor.nextSibling;
            const k = keyOf(nb);
            let match = k !== null ? keyed.get(k) ?? null : cursor && keyOf(cursor) === null && sameKind(cursor, nb) ? cursor : null;

            if (match && !sameKind(match, nb)) match = null;

            if (match) {
                if (match !== cursor) a.insertBefore(match, cursor);
                morphNode(match, nb);
                used.add(match);
                cursor = match.nextSibling;
            } else {
                const fresh = document.importNode(nb, true);
                a.insertBefore(fresh, cursor);
                used.add(fresh);
                if (fresh.nodeType === 1 && k !== null) restart(fresh, 'row-new');
            }
        });

        olds.forEach((n) => !used.has(n) && !isWs(n) && n.parentNode === a && a.removeChild(n));
    };

    const applyRegions = (regions, hashes) => {
        Object.entries(regions).forEach(([id, html]) => {
            const el = document.querySelector(`[data-sam-live-region="${id}"]`);
            if (!el) return;

            const hash = hashes?.[id];
            if (hash !== undefined && el.dataset.samRegionHash === hash) return; /* isi tidak berubah */
            el.dataset.samRegionHash = hash ?? 'swapped';

            if (patchChart(el, html)) return;

            /* Chart yang hilang/berganti bentuk: bebaskan instance lama. */
            const tpl = document.createElement('template');
            tpl.innerHTML = html;
            if (!tpl.content.querySelector('canvas[data-sam-chart]')) {
                el.querySelectorAll('canvas').forEach((c) => window.Chart?.getChart(c)?.destroy());
            }

            morphChildren(el, tpl.content);

            initReadingDetails(el);
            initConfirmForms(el);
            initSelectAll();
            initCharts(el);
            el.querySelectorAll('[data-rel-time]').forEach((n) => (n.textContent = relativeTime(n.dataset.relTime)));
        });

        /* Stempel waktu "tersinkron HH.MM.SS" pada kartu pipeline dasbor. */
        if (stamp) stamp.textContent = 'baru saja';
    };

    const tick = async () => {
        if (document.hidden || busy) return;
        busy = true;
        try {
            const headers = { Accept: 'application/json' };
            if (version) headers['X-Samira-Version'] = version;
            const ctrl = new AbortController();
            const timer = setTimeout(() => ctrl.abort(), 8000);
            const res = await fetch(url(), { headers, cache: 'no-store', signal: ctrl.signal }).finally(() => clearTimeout(timer));
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();

            failures = 0;
            if (data.unchanged) {
                setIndicator('idle');
                return;
            }

            version = data.v ?? version;
            applyRegions(data.regions ?? {}, data.hashes ?? {});
            if (data.ts) setIndicator('live', `tersinkron ${data.ts}`);
            else setIndicator('live');
        } catch {
            failures += 1;
            if (failures >= 2) setIndicator('error', 'menunggu server…');
        } finally {
            busy = false;
        }
    };

    /* Jadwal berantai: saat server gagal, jeda melebar (maks 15 detik) lalu pulih sendiri. */
    const loop = async () => {
        await tick();
        setTimeout(loop, Math.min(interval * 2 ** Math.min(failures, 3), 15000));
    };
    setTimeout(loop, interval);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) tick();
    });
    window.addEventListener('online', tick);

    tick();
}

/* ============================================================
 * Login: prefill akun demo
 * ============================================================ */

function initDemoFill() {
    const btn = document.querySelector('[data-sam-demo-fill]');
    if (!btn) return;
    btn.addEventListener('click', () => {
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        if (email) email.value = btn.dataset.email || '';
        if (password) password.value = btn.dataset.password || '';
        toast('Kredensial demo terisi — silakan masuk.', 'info', 3200);
    });
}

/* ============================================================
 * Detail baris data pengukuran (modal dari atribut baris)
 * ============================================================ */

function initReadingDetails(root = document) {
    (root instanceof Element ? root : document).querySelectorAll('[data-sam-reading-detail]').forEach((btn) => {
        if (!once(btn)) return;
        btn.addEventListener('click', () => {
            const modal = document.getElementById('sam-reading-modal');
            if (!modal) return;
            const d = btn.dataset;

            modal.querySelector('[data-rd-device]').textContent = d.deviceName || '-';
            modal.querySelector('[data-rd-code]').textContent = d.deviceCode || '-';
            modal.querySelector('[data-rd-location]').textContent = d.location || '-';
            modal.querySelector('[data-rd-gas]').textContent = d.gasValue ?? '-';
            modal.querySelector('[data-rd-temp]').textContent = d.temperature ?? '-';
            modal.querySelector('[data-rd-humidity]').textContent = d.humidity ?? '-';
            modal.querySelector('[data-rd-time]').textContent = d.recordedAt || '-';
            modal.querySelector('[data-rd-age]').textContent = d.recordedAt ? relativeTime(d.recordedAt) : '-';

            const badge = modal.querySelector('[data-rd-category]');
            if (badge) {
                badge.textContent = d.categoryLabel || '-';
                badge.className = `badge ${d.categoryTone || 'badge-neutral'}`;
            }
            openModal('sam-reading-modal');
        });
    });
}

/* ============================================================
 * Formulir kirim-otomatis (pilihan rentang/perangkat grafik)
 * ============================================================ */

function initAutosubmit(root = document) {
    (root instanceof Element ? root : document).querySelectorAll('form[data-sam-autosubmit]').forEach((form) => {
        if (!once(form)) return;
        form.querySelectorAll('select, input[type="date"]').forEach((field) => {
            field.addEventListener('change', () => form.requestSubmit ? form.requestSubmit() : form.submit());
        });
    });
}

/* ============================================================
 * Pratinjau ambang kategori gas (halaman pengaturan)
 * ============================================================ */

function initThresholdPreview() {
    const preview = document.querySelector('[data-sam-gauge-preview]');
    if (!preview) return;

    const inputs = {
        moderate: document.getElementById('gas_moderate'),
        unhealthy: document.getElementById('gas_unhealthy'),
        dangerous: document.getElementById('gas_dangerous'),
    };
    if (!inputs.moderate || !inputs.unhealthy || !inputs.dangerous) return;

    const segs = {
        moderate: preview.querySelector('[data-sam-seg="moderate"]'),
        unhealthy: preview.querySelector('[data-sam-seg="unhealthy"]'),
        dangerous: preview.querySelector('[data-sam-seg="dangerous"]'),
    };
    const scales = preview.querySelectorAll('[data-sam-scale]');
    const warnBox = preview.querySelector('[data-sam-order-warn]');

    const valid = (m, u, d) => m > 0 && u > m && d > u;

    const render = () => {
        const m = Number(inputs.moderate.value) || 0;
        const u = Number(inputs.unhealthy.value) || 0;
        const d = Number(inputs.dangerous.value) || 0;
        const ok = valid(m, u, d);
        const scaleMax = Math.max(Math.ceil((d || 500) * 1.25 / 50) * 50, 100);

        const widths = {
            moderate: Math.min(100, (m / scaleMax) * 100),
            unhealthy: Math.min(100 - Math.min(100, (m / scaleMax) * 100), ((u - m) / scaleMax) * 100),
            dangerous: Math.max(0, ((d - u) / scaleMax) * 100),
        };
        Object.entries(segs).forEach(([key, el]) => {
            el.style.width = Math.max(0, widths[key]) + '%';
        });

        scales.forEach((el) => {
            const key = el.dataset.samScale;
            el.textContent = { moderate: m, unhealthy: u, dangerous: d }[key] ?? '';
        });

        if (warnBox) warnBox.classList.toggle('hidden', ok);
    };

    Object.values(inputs).forEach((input) => input.addEventListener('input', render));
    render();
}

/* ============================================================
 * Pemilih titik peta (form lokasi)
 * Google Maps bila tersedia kunci API (data-gmaps-key),
 * otomatis beralih ke Leaflet + OpenStreetMap bila kosong.
 * Klik/drag penanda pada peta → koordinat terisi ke formulir,
 * alamat terisi otomatis lewat reverse geocoding.
 * ============================================================ */

function initMapPicker() {
    const wrap = document.querySelector('[data-sam-map-picker]');
    if (!wrap) return;

    const canvas = wrap.querySelector('[data-map-canvas]');
    const hint = wrap.querySelector('[data-map-hint]');
    const addrFillBtn = wrap.querySelector('[data-map-fill-address]');
    const gmapsKey = (wrap.dataset.gmapsKey || '').trim();

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const addrInput = document.getElementById('address');

    const SAMARINDA = { lat: -0.5015, lng: 117.1472 };
    const initial = {
        lat: Number.parseFloat(latInput?.value) || SAMARINDA.lat,
        lng: Number.parseFloat(lngInput?.value) || SAMARINDA.lng,
    };
    const hasInitialPoint = !!(latInput?.value && lngInput?.value);

    let lastPoint = { ...initial };
    let revTimer;
    let lastAddress = '';

    const setHint = (text) => {
        if (hint) hint.textContent = text;
    };

    const writeInputs = (lat, lng) => {
        lastPoint = { lat, lng };
        if (latInput) latInput.value = lat.toFixed(7);
        if (lngInput) lngInput.value = lng.toFixed(7);
        setHint(`Titik terpilih: ${lat.toFixed(5)}, ${lng.toFixed(5)} — koordinat di samping sudah terisi.`);
    };

    const fillAddress = () => {
        if (addrInput && lastAddress && !addrInput.value.trim()) {
            addrInput.value = lastAddress;
            setHint('Alamat terisi otomatis dari titik peta — silakan sesuaikan bila perlu.');
        } else if (addrInput && lastAddress) {
            addrInput.value = lastAddress;
            setHint('Alamat diperbarui dari titik peta.');
        }
        addrInput?.focus();
    };

    addrFillBtn?.addEventListener('click', fillAddress);

    const showAddressFound = (address) => {
        lastAddress = address || '';
        if (addrFillBtn) addrFillBtn.classList.toggle('hidden', !lastAddress);
        if (addrInput && lastAddress && !addrInput.value.trim()) {
            addrInput.value = lastAddress;
            setHint('Koordinat & alamat terisi otomatis dari titik peta.');
        }
    };

    /* Reverse geocoding Google (bila ada kunci) atau Nominatim/OSM. */
    const reverseGeocode = (lat, lng) => {
        clearTimeout(revTimer);
        revTimer = setTimeout(async () => {
            if (gmapsKey && window.google?.maps?.Geocoder) {
                try {
                    const geocoder = new window.google.maps.Geocoder();
                    const res = await geocoder.geocode({ location: { lat, lng } });
                    showAddressFound(res.results?.[0]?.formatted_address ?? '');
                } catch {}
                return;
            }
            try {
                const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&accept-language=id&zoom=17`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const json = await res.json();
                const parts = json?.display_name?.split(',').slice(0, 4).map((s) => s.trim());
                showAddressFound(parts?.join(', ') ?? '');
            } catch {}
        }, 550);
    };

    const handlePoint = (lat, lng) => {
        writeInputs(lat, lng);
        reverseGeocode(lat, lng);
    };

    const mapFailed = () => {
        canvas.innerHTML = `
            <div class="map-error">
                Peta tidak dapat dimuat (periksa koneksi internet).
                Anda tetap dapat mengisi koordinat secara manual pada formulir di bawah.
            </div>`;
    };

    /* ---------- Google Maps ---------- */
    const initGoogle = () => {
        if (!window.google?.maps) return mapFailed();
        try {
            const map = new window.google.maps.Map(canvas, {
                center: initial,
                zoom: hasInitialPoint ? 15 : 12,
                mapTypeControl: false,
                streetViewControl: false,
                clickableIcons: false,
            });
            const marker = new window.google.maps.Marker({
                position: initial,
                map,
                draggable: true,
                title: 'Titik lokasi pengujian',
            });
            map.addListener('click', (e) => {
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();
                marker.setPosition(e.latLng);
                handlePoint(lat, lng);
            });
            marker.addListener('dragend', (e) => handlePoint(e.latLng.lat(), e.latLng.lng()));
            setHint(hasInitialPoint
                ? 'Penanda mengikuti koordinat tersimpan — geser atau klik peta untuk memindahkan.'
                : 'Klik pada peta untuk menentukan titik lokasi pengujian.');
        } catch {
            mapFailed();
        }
    };

    /* ---------- Leaflet + OpenStreetMap (tanpa kunci) ---------- */
    const initLeaflet = () => {
        if (!window.L) return mapFailed();
        try {
            const map = window.L.map(canvas, { center: [initial.lat, initial.lng], zoom: hasInitialPoint ? 15 : 12 });
            window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap contributors',
            }).addTo(map);
            const marker = window.L.marker([initial.lat, initial.lng], { draggable: true }).addTo(map);
            map.on('click', (e) => {
                marker.setLatLng(e.latlng);
                handlePoint(e.latlng.lat, e.latlng.lng);
            });
            marker.on('dragend', () => {
                const p = marker.getLatLng();
                handlePoint(p.lat, p.lng);
            });
            setHint(hasInitialPoint
                ? 'Penanda mengikuti koordinat tersimpan — geser atau klik peta untuk memindahkan.'
                : 'Klik pada peta untuk menentukan titik lokasi pengujian.');
        } catch {
            mapFailed();
        }
    };

    const loadScript = (src, onload, onerror) => {
        const s = document.createElement('script');
        s.src = src;
        s.async = true;
        s.onload = onload;
        s.onerror = onerror ?? mapFailed;
        document.head.appendChild(s);
    };

    if (gmapsKey) {
        const boot = () => initGoogle();
        window.__samGmapsReady = boot;
        loadScript(
            `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(gmapsKey)}&loading=async&callback=__samGmapsReady&language=id`,
            null,
            mapFailed
        );
    } else {
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(css);
        loadScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', initLeaflet, mapFailed);
    }

    /* Sinkron dua arah: koordinat diketik manual → penanda ikut pindah. */
    const syncFromInputs = () => {
        const lat = Number.parseFloat(latInput?.value);
        const lng = Number.parseFloat(lngInput?.value);
        if (Number.isNaN(lat) || Number.isNaN(lng)) return;
        lastPoint = { lat, lng };
    };
    latInput?.addEventListener('change', syncFromInputs);
    lngInput?.addEventListener('change', syncFromInputs);
}

/* ============================================================
 * Bootstrap
 * ============================================================ */

document.addEventListener('DOMContentLoaded', () => {
    initTokenModal();
    initFlashToasts();
    initClocks();
    initRelativeTimes();
    initCounters();
    initDropdowns();
    initModals();
    initConfirmForms();
    initCopyButtons();
    initPasswordToggles();
    initSidebar();
    initSubmittingForms();
    initSelectAll();
    initCharts();
    initLive();
    initDemoFill();
    initReadingDetails();
    initAutosubmit();
    initThresholdPreview();
    initMapPicker();
});
