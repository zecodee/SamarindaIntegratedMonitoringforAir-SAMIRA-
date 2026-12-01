<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SAMIRA — Samarinda Integrated Monitoring for Air</title>
    <meta name="description" content="Sistem pemantauan kualitas udara berbasis IoT untuk mendukung Green City Kota Samarinda.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    {{-- Font brand: Space Grotesk (display) · Instrument Sans (body) · JetBrains Mono (data) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SAMIRA — Gerbang Publik
           Palet brand: Warm White #F4F4EF · Sage #A9CDB8 · Tan #C4A68A
           Teal Leaf #3E8E7E · Deep Forest #123B36
           ============================================================ */
        :root {
            --warmwhite: #f4f4ef;
            --sage: #a9cdb8;
            --sage-soft: rgba(169, 205, 184, 0.85);
            --tan: #c4a68a;
            --leaf: #3e8e7e;
            --forest: #123b36;
            --forest-deep: #0a2421;
            --font-display: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
            --font-body: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
            --font-mono: 'JetBrains Mono', ui-monospace, monospace;
            --px: 0;
            --py: 0;
        }

        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: var(--font-body);
            background: var(--forest-deep);
            color: var(--warmwhite);
            overflow: hidden;
        }

        /* ---------- Latar: citra Samarinda + lapisan brand ---------- */
        .scene { position: fixed; inset: 0; overflow: hidden; }

        .scene-photo {
            position: absolute;
            inset: -4%;
            background: url('{{ asset('images/samarinda.jpg') }}') center / cover no-repeat;
            animation: ken-burns 26s ease-in-out infinite alternate;
            transform: translate(calc(var(--px) * -10px), calc(var(--py) * -6px)) scale(1.04);
            will-change: transform;
        }
        /* dua lapisan gradasi: kedalaman hutan + keterbacaan teks */
        .scene-photo::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                linear-gradient(180deg,
                    rgba(10, 36, 33, 0.82) 0%,
                    rgba(18, 59, 54, 0.55) 42%,
                    rgba(8, 26, 23, 0.88) 100%),
                radial-gradient(120% 90% at 50% 38%, rgba(18, 59, 54, 0) 30%, rgba(8, 26, 23, 0.55) 100%);
        }
        /* garis horizon lembut (aksen sage) */
        .scene-glow {
            position: absolute;
            left: 50%; top: 46%;
            width: 130vmin; height: 130vmin;
            transform: translate(-50%, -50%);
            background: radial-gradient(circle, rgba(62, 142, 126, 0.20) 0%, rgba(169, 205, 184, 0.07) 40%, transparent 68%);
            pointer-events: none;
            animation: breathe 7s ease-in-out infinite;
        }

        @keyframes ken-burns {
            from { scale: 1.04; }
            to   { scale: 1.14; translate: 0 -1.5%; }
        }
        @keyframes breathe {
            0%, 100% { opacity: 0.75; scale: 1; }
            50%      { opacity: 1;    scale: 1.06; }
        }

        /* partikel "udara bersih" yang naik perlahan */
        .particles { position: absolute; inset: 0; pointer-events: none; }
        .particle {
            position: absolute;
            bottom: -12px;
            border-radius: 999px;
            background: radial-gradient(circle, var(--sage-soft) 0%, transparent 70%);
            animation: rise linear infinite;
            opacity: 0;
        }
        @keyframes rise {
            0%   { transform: translateY(0) translateX(0);      opacity: 0; }
            8%   { opacity: var(--o, 0.5); }
            85%  { opacity: var(--o, 0.5); }
            100% { transform: translateY(-108vh) translateX(var(--drift, 20px)); opacity: 0; }
        }

        /* ---------- Panggung utama ---------- */
        .stage {
            position: relative;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 0 1.5rem;
            transform: translate(calc(var(--px) * 14px), calc(var(--py) * 9px));
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .brand-mark {
            width: clamp(88px, 13vmin, 132px);
            height: auto;
            filter: drop-shadow(0 18px 34px rgba(8, 26, 23, 0.55));
            animation: mark-float 6.5s ease-in-out infinite, fade-up 0.9s cubic-bezier(0.16, 1, 0.3, 1) both 0.15s;
        }
        @keyframes mark-float {
            0%, 100% { translate: 0 0; }
            50%      { translate: 0 -9px; }
        }

        .brand-name {
            font-family: var(--font-display);
            font-weight: 700;
            font-size: clamp(3.4rem, 15vmin, 9.5rem);
            line-height: 0.95;
            letter-spacing: clamp(0.02em, 0.6vmin, 0.08em);
            margin: clamp(1.1rem, 3vmin, 2rem) 0 0;
            color: var(--warmwhite);
            text-shadow: 0 2px 14px rgba(8, 26, 23, 0.55), 0 14px 48px rgba(8, 26, 23, 0.65);
            user-select: none;
        }
        .brand-name span {
            display: inline-block;
            opacity: 0;
            transform: translateY(0.35em) rotate(2deg);
            animation: letter-in 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            transition: color 0.25s ease, text-shadow 0.25s ease;
        }
        .brand-name span:hover { color: var(--sage); text-shadow: 0 0 34px rgba(169, 205, 184, 0.8); }
        @keyframes letter-in {
            to { opacity: 1; transform: translateY(0) rotate(0deg); }
        }

        /* garis aksen tan → sage */
        .brand-rule {
            width: min(340px, 52vw);
            height: 2px;
            margin: clamp(1rem, 2.6vmin, 1.6rem) auto 0;
            border: 0;
            background: linear-gradient(90deg, transparent, var(--tan) 22%, var(--sage) 50%, var(--tan) 78%, transparent);
            transform: scaleX(0);
            animation: rule-in 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards 0.75s;
        }
        @keyframes rule-in { to { transform: scaleX(1); } }

        .brand-abbr {
            margin-top: clamp(0.9rem, 2.4vmin, 1.4rem);
            font-family: var(--font-mono);
            font-size: clamp(0.72rem, 2.1vmin, 1.05rem);
            font-weight: 500;
            letter-spacing: 0.34em;
            text-transform: uppercase;
            color: var(--sage);
            opacity: 0;
            animation: fade-up 0.9s cubic-bezier(0.16, 1, 0.3, 1) both 0.95s;
            /* ruang antar-kata memungkinkan bungkus baris di layar sempit */
            word-spacing: 0.5em;
        }
        .brand-abbr .tick { animation: ticker 1.1s steps(2, jump-none) infinite; color: var(--tan); }
        @keyframes ticker { 50% { opacity: 0; } }

        .brand-tag {
            margin-top: clamp(0.55rem, 1.8vmin, 1rem);
            font-size: clamp(0.8rem, 2.2vmin, 1rem);
            color: rgba(244, 244, 239, 0.78);
            letter-spacing: 0.02em;
            opacity: 0;
            animation: fade-up 0.9s cubic-bezier(0.16, 1, 0.3, 1) both 1.15s;
        }

        .brand-cta {
            margin-top: clamp(1.6rem, 4.5vmin, 2.6rem);
            opacity: 0;
            animation: fade-up 0.9s cubic-bezier(0.16, 1, 0.3, 1) both 1.35s;
            position: relative;
            isolation: isolate;
        }

        @keyframes fade-up {
            from { opacity: 0; transform: translateY(0.8em); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ---------- Tombol masuk admin ---------- */
        .btn-enter {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.9rem 1.9rem;
            border-radius: 999px;
            background: rgba(10, 36, 33, 0.45);
            border: 1px solid rgba(169, 205, 184, 0.45);
            color: var(--warmwhite);
            font-family: var(--font-body);
            font-size: 0.95rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-decoration: none;
            backdrop-filter: blur(8px);
            transition: border-color 0.25s ease, background 0.25s ease, box-shadow 0.3s ease, transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
            position: relative;
        }
        .btn-enter::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(120deg, var(--leaf), var(--sage));
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .btn-enter:hover {
            border-color: var(--sage);
            box-shadow: 0 14px 40px -12px rgba(62, 142, 126, 0.75);
            transform: translateY(-2px);
        }
        .btn-enter:hover::before { opacity: 1; }
        .btn-enter:active { transform: translateY(0) scale(0.98); }
        .btn-enter svg { width: 1.05em; height: 1.05em; transition: translate 0.25s cubic-bezier(0.16, 1, 0.3, 1); }
        .btn-enter:hover svg { translate: 3px 0; }

        /* ---------- Bilah atas & bawah ---------- */
        .topbar, .bottombar {
            position: fixed;
            left: 0; right: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.1rem clamp(1.1rem, 4vw, 2.4rem);
            z-index: 20;
        }
        .topbar { top: 0; animation: fade-in 1s ease both 1.6s; }
        .bottombar {
            bottom: 0;
            font-family: var(--font-mono);
            font-size: 0.68rem;
            letter-spacing: 0.12em;
            color: rgba(244, 244, 239, 0.72);
            animation: fade-in 1s ease both 1.6s;
        }
        @keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }

        .topbar-left { display: flex; align-items: center; gap: 0.7rem; min-width: 0; }
        .topbar-left img { width: 34px; height: 34px; }
        .topbar-left .mini-name {
            font-family: var(--font-display);
            font-weight: 700;
            letter-spacing: 0.18em;
            font-size: 0.85rem;
            color: rgba(244, 244, 239, 0.9);
        }

        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            font-family: var(--font-mono);
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            color: rgba(244, 244, 239, 0.85);
            padding: 0.5rem 0.9rem;
            border-radius: 999px;
            border: 1px solid rgba(169, 205, 184, 0.3);
            background: rgba(10, 36, 33, 0.45);
            backdrop-filter: blur(6px);
            text-decoration: none;
            white-space: nowrap;
        }
        .live-pill .dot {
            width: 7px; height: 7px;
            border-radius: 999px;
            background: var(--sage);
            box-shadow: 0 0 0 0 rgba(169, 205, 184, 0.7);
            animation: pulse 2.2s ease-out infinite;
        }
        .live-pill .dot.off { background: var(--tan); animation: none; }
        @keyframes pulse {
            70% { box-shadow: 0 0 0 9px rgba(169, 205, 184, 0); }
            100% { box-shadow: 0 0 0 0 rgba(169, 205, 184, 0); }
        }

        .clock {
            font-variant-numeric: tabular-nums;
            color: var(--sage);
        }
        .bottombar .credit { opacity: 0.7; }

        .hidden { display: none !important; }

        /* ---------- Aksesibilitas: hormati preferensi gerak minimal ---------- */
        @media (prefers-reduced-motion: reduce) {
            .scene-photo, .scene-glow, .brand-mark, .particle { animation: none !important; }
            .brand-name span { animation-duration: 0.01s; }
            .brand-rule, .brand-abbr, .brand-tag, .brand-cta, .topbar, .bottombar { animation-duration: 0.01s !important; }
        }

        @media (max-width: 640px) {
            .brand-name {
                letter-spacing: 0.05em;
            }
            .brand-abbr {
                letter-spacing: 0.14em;
                font-size: 0.64rem;
                line-height: 1.9;
            }
            /* kursor ketik menyatu dengan kata terakhir di layar sempit */
            .brand-abbr .tick { display: none; }
            .brand-tag {
                font-size: 0.8rem;
                line-height: 1.6;
                max-width: 30ch;
            }
            .topbar-left .mini-name { display: none; }
            .live-pill span.label { display: none; }
            .live-pill { max-width: 62vw; }
            .live-pill #status-text {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                max-width: 100%;
            }
            .bottombar { justify-content: center; }
            .bottombar .credit { display: none; }
        }
    </style>
</head>
<body>

    {{-- Lapisan latar: foto Samarinda, gradasi hutan, partikel --}}
    <div class="scene" aria-hidden="true">
        <div class="scene-photo"></div>
        <div class="scene-glow"></div>
        <div class="particles" id="particles"></div>
    </div>

    {{-- Bilah atas --}}
    <header class="topbar">
        <div class="topbar-left">
            <img src="{{ asset('images/mark.svg') }}" alt="Logo SAMIRA">
            <span class="mini-name">SAMIRA</span>
        </div>
        <a class="live-pill" id="status-pill" href="{{ route('admin.login') }}">
            <span class="dot" id="status-dot"></span>
            <span id="status-text">Memeriksa jaringan sensor…</span>
        </a>
    </header>

    {{-- Panggung utama --}}
    <main class="stage" id="stage">
        <img class="brand-mark" src="{{ asset('images/mark.svg') }}" alt="Logo SAMIRA — daun dan gelombang udara">

        <h1 class="brand-name" aria-label="SAMIRA">
            @foreach (str_split('SAMIRA') as $i => $letter)
                <span style="animation-delay: {{ 0.25 + $i * 0.07 }}s" aria-hidden="true">{{ $letter }}</span>
            @endforeach
        </h1>

        <hr class="brand-rule">

        <p class="brand-abbr">
            Samarinda Integrated Monitoring for Air<span class="tick">_</span>
        </p>

        <p class="brand-tag">
            Pemantauan kualitas udara berbasis IoT dengan inovasi Smart Environment
            untuk Green City Samarinda.
        </p>

        <div class="brand-cta">
            <a class="btn-enter" href="{{ route('admin.login') }}">
                Masuk Panel Admin
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>
                </svg>
            </a>
        </div>
    </main>

    {{-- Bilah bawah --}}
    <footer class="bottombar">
        <span class="credit">Islamic Center &amp; Sungai Mahakam · Samarinda, Kalimantan Timur</span>
        <span class="clock" id="wita-clock">--:--:-- WITA</span>
        <span>© {{ date('Y') }} SAMIRA</span>
    </footer>

    <script>
        /* ---------- Jam WITA (Asia/Makassar) ---------- */
        (function () {
            const el = document.getElementById('wita-clock');
            const fmt = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
            });
            const tick = () => (el.textContent = fmt.format(new Date()) + ' WITA');
            tick();
            setInterval(tick, 1000);
        })();

        /* ---------- Parallax halus mengikuti kursor ---------- */
        (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const root = document.documentElement;
            let tx = 0, ty = 0, cx = 0, cy = 0;
            window.addEventListener('pointermove', (e) => {
                tx = (e.clientX / window.innerWidth - 0.5) * 2;
                ty = (e.clientY / window.innerHeight - 0.5) * 2;
            }, { passive: true });
            (function loop() {
                cx += (tx - cx) * 0.06;
                cy += (ty - cy) * 0.06;
                root.style.setProperty('--px', cx.toFixed(3));
                root.style.setProperty('--py', cy.toFixed(3));
                requestAnimationFrame(loop);
            })();
        })();

        /* ---------- Partikel udara bersih ---------- */
        (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const host = document.getElementById('particles');
            for (let i = 0; i < 16; i++) {
                const p = document.createElement('span');
                const size = 2 + Math.random() * 5;
                p.className = 'particle';
                p.style.left = (Math.random() * 100).toFixed(2) + '%';
                p.style.width = p.style.height = size.toFixed(1) + 'px';
                p.style.setProperty('--drift', (Math.random() * 90 - 45).toFixed(0) + 'px');
                p.style.setProperty('--o', (0.25 + Math.random() * 0.45).toFixed(2));
                p.style.animationDuration = (11 + Math.random() * 16).toFixed(1) + 's';
                p.style.animationDelay = (-Math.random() * 20).toFixed(1) + 's';
                host.appendChild(p);
            }
        })();

        /* ---------- Status jaringan sensor langsung (interaktif) ---------- */
        (function () {
            const dot = document.getElementById('status-dot');
            const text = document.getElementById('status-text');
            fetch('{{ url('/api/system/status') }}', { headers: { Accept: 'application/json' } })
                .then((r) => (r.ok ? r.json() : Promise.reject()))
                .then((json) => {
                    const devices = Array.isArray(json?.data) ? json.data : [];
                    const online = devices.filter((d) => d.status === 'ONLINE').length;
                    text.textContent = devices.length
                        ? online + '/' + devices.length + ' perangkat online'
                        : 'Belum ada perangkat terdaftar';
                    dot.classList.toggle('off', online === 0);
                })
                .catch(() => {
                    dot.classList.add('off');
                    text.textContent = 'Layanan backend aktif';
                });
        })();
    </script>
</body>
</html>
