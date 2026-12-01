<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk — SAMIRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">

    @foreach (['success' => 'flash_success', 'info' => 'flash_info'] as $type => $key)
        @if (session($key))
            <div data-sam-flash="{{ $type }}" class="hidden">{{ session($key) }}</div>
        @endif
    @endforeach

    <div class="min-h-screen lg:grid lg:grid-cols-[1.08fr_1fr]">

        {{-- ================= PANEL BRAND (kiri) ================= --}}
        <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-forest p-12 xl:p-16 text-white">

            {{-- Dekorasi: garis kontur topografis --}}
            <svg class="absolute inset-0 w-[130%] max-w-none h-full text-sage-300/10 animate-drift" viewBox="0 0 800 600" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <path d="M-40 120 C 120 80, 260 160, 420 120 S 700 60, 860 130" stroke="currentColor" stroke-width="1.5"/>
                <path d="M-40 200 C 140 160, 300 240, 460 195 S 720 140, 880 210" stroke="currentColor" stroke-width="1.5"/>
                <path d="M-40 300 C 120 260, 280 340, 440 295 S 700 240, 860 310" stroke="currentColor" stroke-width="1.5"/>
                <path d="M-40 420 C 160 380, 300 460, 480 415 S 720 360, 880 430" stroke="currentColor" stroke-width="1.5"/>
            </svg>
            <svg class="absolute inset-0 w-[130%] max-w-none h-full text-sage-300/[0.07] animate-drift-rev" viewBox="0 0 800 600" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <path d="M-40 170 C 160 130, 320 210, 480 165 S 740 110, 900 180" stroke="currentColor" stroke-width="1.5"/>
                <path d="M-40 350 C 140 310, 300 390, 460 345 S 720 290, 880 360" stroke="currentColor" stroke-width="1.5"/>
                <path d="M-40 500 C 160 460, 300 540, 480 495 S 740 440, 900 510" stroke="currentColor" stroke-width="1.5"/>
            </svg>

            {{-- Dekorasi: orb napas --}}
            <div class="absolute -top-24 -right-16 h-72 w-72 rounded-full bg-leaf/25 blur-3xl animate-breathe" aria-hidden="true"></div>
            <div class="absolute bottom-40 -left-20 h-56 w-56 rounded-full bg-tan-300/10 blur-3xl animate-breathe" style="animation-delay:-3s" aria-hidden="true"></div>

            {{-- Dekorasi: partikel udara --}}
            <span class="absolute left-[18%] top-[22%] h-1.5 w-1.5 rounded-full bg-sage-300/50 animate-float" aria-hidden="true"></span>
            <span class="absolute left-[64%] top-[16%] h-1 w-1 rounded-full bg-sage-300/40 animate-float" style="animation-delay:-2.4s; animation-duration:9s" aria-hidden="true"></span>
            <span class="absolute left-[80%] top-[46%] h-1.5 w-1.5 rounded-full bg-tan-300/40 animate-float-slow" style="animation-delay:-5s" aria-hidden="true"></span>
            <span class="absolute left-[30%] top-[58%] h-1 w-1 rounded-full bg-sage-300/35 animate-float" style="animation-delay:-4.2s; animation-duration:8s" aria-hidden="true"></span>
            <span class="absolute left-[52%] top-[72%] h-1.5 w-1.5 rounded-full bg-sage-300/30 animate-float-slow" style="animation-delay:-1.8s" aria-hidden="true"></span>

            {{-- Atas: logo --}}
            <div class="relative z-10 animate-in">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3.5 group" aria-label="SAMIRA — beranda">
                    <img src="{{ asset('images/mark.svg') }}" alt="Logo SAMIRA" class="h-12 w-12 rounded-2xl shadow-leaf transition-transform duration-300 group-hover:scale-105">
                    <span class="leading-tight">
                        <span class="block font-display text-2xl font-bold tracking-tight">SAMIRA</span>
                        <span class="block font-mono text-[10px] tracking-[0.22em] uppercase text-sage-300">Samarinda Integrated Monitoring</span>
                    </span>
                </a>
            </div>

            {{-- Tengah: pernyataan --}}
            <div class="relative z-10 max-w-lg animate-in" style="animation-delay:.15s">
                <p class="inline-flex items-center gap-2 rounded-full border border-sage-300/25 bg-sage-300/10 px-3.5 py-1.5 font-mono text-[11px] uppercase tracking-[0.14em] text-sage-200">
                    <x-admin.icon name="leaf" class="w-3.5 h-3.5"/>
                    Smart Environment · Green City
                </p>

                <h1 class="mt-6 font-display text-[2.6rem] xl:text-5xl font-bold leading-[1.08] tracking-tight">
                    Menghirup data,<br>
                    menjaga udara<br>
                    <span class="relative inline-block text-sage-300">
                        Samarinda.
                        <svg class="absolute -bottom-2 left-0 w-full" viewBox="0 0 200 12" fill="none" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M2 8 C 60 2, 140 12, 198 5" stroke="#c4a68a" stroke-width="3" stroke-linecap="round" class="animate-fade-in" style="animation-delay:.9s"/>
                        </svg>
                    </span>
                </h1>

                <p class="mt-7 max-w-md text-[15px] leading-relaxed text-sage-200/85 text-balance-pretty">
                    Panel kendali sistem pemantauan kualitas udara berbasis Internet of Things.
                    Kelola perangkat sensor, pantau telemetri, dan layangkan data menuju
                    dasbor publik Kota Samarinda.
                </p>

                {{-- Statistik ringan (data nyata) --}}
                <div class="mt-9 flex flex-wrap gap-2.5 font-mono text-xs">
                    <span class="inline-flex items-center gap-2 rounded-xl border border-sage-300/20 bg-forest-800/70 px-3.5 py-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-leaf animate-pulse-dot"></span>
                        <span class="text-sage-200/80">{{ $stats['devices'] }} perangkat terdaftar</span>
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-xl border border-sage-300/20 bg-forest-800/70 px-3.5 py-2">
                        <span class="text-sage-200/80">{{ number_format($stats['locations'], 0, ',', '.') }} lokasi pantau</span>
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-xl border border-sage-300/20 bg-forest-800/70 px-3.5 py-2">
                        <span class="text-sage-200/80">{{ number_format($stats['readings'], 0, ',', '.') }} data terkumpul</span>
                    </span>
                </div>
            </div>

            {{-- Bawah: skyline Samarinda --}}
            <div class="relative z-10">
                <svg class="w-full h-auto text-sage-300/25" viewBox="0 0 600 150" fill="none" aria-hidden="true">
                    <g stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        {{-- menara pemantau kiri --}}
                        <line x1="42" y1="148" x2="42" y2="52"/>
                        <circle cx="42" cy="46" r="4"/>
                        <path d="M32 60 c6-5 14-5 20 0" />
                        <path d="M28 70 c8-7 20-7 28 0" />
                        <path d="M24 80 c10-9 26-9 36 0" />
                        {{-- gedung kiri --}}
                        <path d="M80 148V96h30v52" />
                        <path d="M86 108h18M86 122h18M86 136h18" stroke-width="1.4"/>
                        <path d="M120 148V76h36v72" />
                        <path d="M128 90h20M128 104h20M128 118h20M128 132h20" stroke-width="1.4"/>
                        {{-- jembatan Mahakam --}}
                        <path d="M180 112h240" stroke-width="2.4"/>
                        <path d="M204 112V58M396 112V58" stroke-width="3"/>
                        <path d="M204 62 C 250 96, 350 96, 396 62" stroke-width="1.6"/>
                        <path d="M232 148v-36M268 148v-44M300 148v-50M332 148v-44M368 148v-36" stroke-width="1.2" opacity="0.7"/>
                        {{-- gedung kanan --}}
                        <path d="M448 148V84h34v64" />
                        <path d="M456 98h18M456 112h18M456 126h18" stroke-width="1.4"/>
                        <path d="M496 148V64h44v84" />
                        <path d="M506 80h24M506 96h24M506 112h24M506 128h24" stroke-width="1.4"/>
                        {{-- pohon --}}
                        <path d="M156 148v-18" /><circle cx="156" cy="122" r="7" /><circle cx="150" cy="128" r="5" /><circle cx="162" cy="127" r="5"/>
                        <path d="M548 148v-20" /><circle cx="548" cy="118" r="8" /><circle cx="541" cy="124" r="5" /><circle cx="555" cy="123" r="5"/>
                    </g>
                    {{-- air Sungai Mahakam --}}
                    <g stroke="#a9cdb8" stroke-opacity="0.35" stroke-width="1.6" stroke-linecap="round">
                        <path d="M0 116 q 15 5 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0"/>
                        <path d="M0 132 q 15 5 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0 t 30 0" opacity="0.6"/>
                    </g>
                    <line x1="0" y1="148.5" x2="600" y2="148.5" stroke="#a9cdb8" stroke-opacity="0.45" stroke-width="1.5"/>
                </svg>

                <div class="mt-5 flex items-center justify-between font-mono text-[11px] tracking-[0.14em] uppercase text-sage-300/60">
                    <span>{{ $institute }}</span>
                    <span>Waktu Indonesia Tengah · <span data-sam-clock>--:--:--</span></span>
                </div>
            </div>
        </aside>

        {{-- ================= PANEL FORM (kanan) ================= --}}
        <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-5 py-10 sm:px-10">

            {{-- dekorasi lembut --}}
            <div class="absolute -top-28 -right-24 h-64 w-64 rounded-full bg-sage-200/50 blur-3xl" aria-hidden="true"></div>
            <div class="absolute -bottom-24 -left-20 h-56 w-56 rounded-full bg-tan-100/60 blur-3xl" aria-hidden="true"></div>

            <div class="w-full max-w-[400px]">

                {{-- Brand ringkas (mobile) --}}
                <div class="mb-8 flex items-center justify-center gap-3 lg:hidden animate-in">
                    <img src="{{ asset('images/mark.svg') }}" alt="Logo SAMIRA" class="h-11 w-11 rounded-2xl shadow-leaf">
                    <span class="leading-tight">
                        <span class="block font-display text-xl font-bold tracking-tight text-forest">SAMIRA</span>
                        <span class="block font-mono text-[9px] tracking-[0.18em] uppercase text-faint">Air Monitoring</span>
                    </span>
                </div>

                <div class="animate-in" style="animation-delay:.1s">
                    <p class="label-mono text-center lg:text-left">Panel Admin</p>
                    <h2 class="mt-2 font-display text-[28px] font-bold leading-tight tracking-tight text-center lg:text-left">
                        Selamat datang kembali
                    </h2>
                    <p class="mt-2 text-sm text-muted text-center lg:text-left text-balance-pretty">
                        Masuk untuk mengelola jaringan pemantauan kualitas udara SAMIRA.
                    </p>
                </div>

                {{-- Kartu formulir --}}
                <div class="mt-7 card p-6 sm:p-7 {{ $errors->any() || session('flash_error') ? 'animate-shake' : '' }} animate-in" style="animation-delay:.2s">

                    @if (session('flash_error'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-severe/25 bg-severe-soft px-3.5 py-3" role="alert">
                            <x-admin.icon name="alert" class="mt-0.5 w-4 h-4 text-severe shrink-0"/>
                            <p class="text-sm leading-snug text-severe">{{ session('flash_error') }}</p>
                        </div>
                    @endif

                    <form action="{{ route('admin.login.attempt') }}" method="POST" data-sam-submitting novalidate>
                        @csrf

                        <div class="mb-4">
                            <label for="email" class="label">Alamat Email</label>
                            <div class="relative">
                                <x-admin.icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-faint"/>
                                <input id="email" type="email" name="email" value="{{ old('email') }}"
                                       required autocomplete="email" placeholder="nama@instansi.ac.id"
                                       class="input pl-11 {{ $errors->has('email') ? 'input-error' : '' }}"
                                       aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                            </div>
                            @error('email')
                                <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <div class="flex items-center justify-between">
                                <label for="password" class="label">Kata Sandi</label>
                            </div>
                            <div class="relative">
                                <x-admin.icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-faint"/>
                                <input id="password" type="password" name="password" required
                                       autocomplete="current-password" placeholder="••••••••"
                                       class="input pl-11 pr-11 {{ $errors->has('password') ? 'input-error' : '' }}"
                                       aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                                <button type="button" data-sam-toggle-password="#password"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 btn btn-ghost btn-icon"
                                        aria-label="Lihat kata sandi">
                                    <x-admin.icon name="eye" data-icon-eye class="w-[18px] h-[18px]"/>
                                    <x-admin.icon name="eye-off" data-icon-eye-off class="hidden w-[18px] h-[18px]"/>
                                </button>
                            </div>
                            @error('password')
                                <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="mb-5 flex cursor-pointer items-center gap-2.5 text-sm text-muted select-none">
                            <input type="checkbox" name="remember" value="1" class="checkbox" {{ old('remember') ? 'checked' : '' }}>
                            Biarkan saya tetap masuk di perangkat ini
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg w-full">
                            <span>Masuk ke Dasbor</span>
                            <x-admin.icon name="arrow-right" class="w-4 h-4"/>
                        </button>
                    </form>

                    {{-- Kredensial demo (hanya lingkungan lokal) --}}
                    @if (app()->environment('local'))
                        <div class="mt-5 rounded-xl border border-dashed border-sage-300 bg-sage-50 p-3.5">
                            <div class="flex items-start gap-2.5">
                                <x-admin.icon name="key" class="mt-0.5 w-4 h-4 text-tan-700 shrink-0"/>
                                <div class="min-w-0 text-xs leading-relaxed">
                                    <p class="font-semibold text-forest">Akun demo tersedia</p>
                                    <p class="mt-0.5 font-mono text-muted">admin@samira.test · samira123</p>
                                    <button type="button" data-sam-demo-fill data-email="admin@samira.test" data-password="samira123"
                                            class="mt-2 text-xs font-semibold text-leaf-700 hover:text-leaf-600">
                                        Isi otomatis →
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <p class="mt-6 text-center text-xs text-faint animate-fade-in" style="animation-delay:.5s">
                    SAMIRA · Sistem Pemantauan Kualitas Udara IoT<br>
                    Mendukung Green City Kota Samarinda
                </p>
            </div>
        </main>
    </div>

</body>
</html>
