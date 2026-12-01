@props(['title' => 'Panel Admin', 'subtitle' => null])

@php
    $nav = [
        [
            'group' => 'Utama',
            'items' => [
                ['label' => 'Dasbor', 'route' => 'admin.dashboard', 'icon' => 'dashboard', 'active' => 'admin.dashboard'],
            ],
        ],
        [
            'group' => 'Sumber Daya',
            'items' => [
                ['label' => 'Perangkat IoT', 'route' => 'admin.devices.index', 'icon' => 'sensor', 'active' => 'admin.devices.*'],
                ['label' => 'Lokasi Pengujian', 'route' => 'admin.locations.index', 'icon' => 'pin', 'active' => 'admin.locations.*'],
            ],
        ],
        [
            'group' => 'Data',
            'items' => [
                ['label' => 'Data Pengukuran', 'route' => 'admin.readings.index', 'icon' => 'database', 'active' => 'admin.readings.*'],
                ['label' => 'Agregat per Jam', 'route' => 'admin.aggregates.index', 'icon' => 'layers', 'active' => 'admin.aggregates.*'],
            ],
        ],
        [
            'group' => 'Sistem',
            'items' => [
                ['label' => 'Dokumentasi API', 'route' => 'admin.api-docs', 'icon' => 'code', 'active' => 'admin.api-docs'],
                ['label' => 'Pengguna', 'route' => 'admin.users.index', 'icon' => 'users', 'active' => 'admin.users.*', 'can' => 'manage'],
                ['label' => 'Pengaturan', 'route' => 'admin.settings.edit', 'icon' => 'sliders', 'active' => 'admin.settings.*', 'can' => 'manage'],
            ],
        ],
    ];

    $authUser = auth()->user();
    $canManage = $authUser?->canManageAdmin();
    $initials = collect(explode(' ', trim((string) $authUser?->name)))
        ->filter()
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — SAMIRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        try {
            if (localStorage.getItem('samira.sidebar') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
</head>
<body class="font-sans">

    {{-- Pengumuman flash → diproses menjadi toast --}}
    @foreach (['success' => 'flash_success', 'error' => 'flash_error', 'warning' => 'flash_warning', 'info' => 'flash_info'] as $type => $key)
        @if (session($key))
            <div data-sam-flash="{{ $type }}" class="hidden">{{ session($key) }}</div>
        @endif
    @endforeach

    <div class="admin-shell">

        {{-- ================= SIDEBAR ================= --}}
        <aside id="sam-sidebar" class="sidebar fixed inset-y-0 left-0 z-40 flex w-[17.5rem] flex-col lg:translate-x-0">

            {{-- Brand --}}
            <div class="sidebar-brand flex items-center gap-3 px-4 py-5">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-logo flex items-center gap-3" aria-label="Beranda panel admin SAMIRA">
                    <img src="{{ asset('images/mark.svg') }}" alt="Logo SAMIRA" class="w-10 h-10 shrink-0 rounded-xl">
                    <span class="sidebar-brand-text leading-tight">
                        <span class="block font-display font-bold text-lg text-white tracking-tight">SAMIRA</span>
                        <span class="block text-[10px] font-mono text-sage-400 tracking-[0.14em] uppercase">Air Monitoring</span>
                    </span>
                </a>
            </div>

            {{-- Navigasi --}}
            <nav class="flex-1 overflow-y-auto px-3 pb-4 space-y-0.5" aria-label="Navigasi utama">
                @foreach ($nav as $section)
                    @php
                        $items = collect($section['items'])
                            ->filter(fn ($item) => empty($item['can']) || ($item['can'] === 'manage' && $canManage))
                            ->values();
                    @endphp
                    @if ($items->isNotEmpty())
                        <p class="sidebar-group">{{ $section['group'] }}</p>
                        @foreach ($items as $item)
                            <a href="{{ route($item['route']) }}" class="sidebar-link" data-active="{{ request()->routeIs($item['active']) ? 'true' : 'false' }}">
                                <x-admin.icon :name="$item['icon']" class="w-[18px] h-[18px] shrink-0"/>
                                <span class="sidebar-label">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    @endif
                @endforeach
            </nav>

            {{-- Pengguna + keluar --}}
            <div class="sidebar-foot border-t border-sage-300/15 px-3 py-4 space-y-1">
                <div class="flex items-center gap-3 px-2 py-2">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-leaf/25 text-sage-200 font-display font-bold text-sm">
                        {{ $initials ?: '?' }}
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span class="block truncate text-sm font-medium text-white">{{ $authUser?->name }}</span>
                        <span class="block text-[10px] font-mono uppercase tracking-wider text-sage-300">
                            Admin
                        </span>
                    </span>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST"
                      data-sam-confirm
                      data-sam-title="Keluar"
                      data-sam-message="Anda yakin ingin keluar dari panel admin SAMIRA?"
                      data-sam-confirm-text="Ya, keluar"
                      data-sam-danger="false">
                    @csrf
                    <button type="submit" class="sidebar-link w-full">
                        <x-admin.icon name="logout" class="w-[18px] h-[18px] shrink-0"/>
                        <span class="sidebar-label">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div id="sam-sidebar-overlay" class="fixed inset-0 z-30 hidden bg-forest-900/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

        {{-- ================= TOPBAR ================= --}}
        <header class="sticky top-0 z-20 border-b border-sage-200/70 bg-warmwhite/85 backdrop-blur-md">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">

                <button type="button" data-sam-sidebar-toggle class="btn btn-ghost btn-icon -ml-1.5" aria-label="Buka/tutup menu samping">
                    <x-admin.icon name="menu" class="w-5 h-5"/>
                </button>

                <img src="{{ asset('images/mark.svg') }}" alt="" class="w-8 h-8 rounded-lg lg:hidden shrink-0">

                <div class="min-w-0 flex-1">
                    <h1 class="truncate font-display text-[15px] font-semibold leading-tight sm:text-base">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="hidden sm:block truncate text-xs text-muted">{{ $subtitle }}</p>
                    @endif
                </div>

                {{-- Jam WITA --}}
                <span class="hidden md:inline-flex items-center gap-2 rounded-xl border border-sage-200 bg-white px-3 py-1.5 text-xs font-mono text-muted" title="Waktu Indonesia Tengah (WITA)">
                    <x-admin.icon name="clock" class="w-3.5 h-3.5 text-leaf"/>
                    <span data-sam-clock>--:--:-- WITA</span>
                </span>

                {{-- Indikator data langsung (tampil di halaman ber-live-region) --}}
                <span data-sam-live-indicator class="hidden" title="Tampilan diperbarui otomatis saat data masuk — tanpa muat ulang halaman">
                    <span class="live-dot" aria-hidden="true"></span>
                    <span data-sam-live-indicator-text>langsung</span>
                </span>

                {{-- Notifikasi perangkat offline --}}
                <div class="relative" data-sam-dropdown>
                    <button type="button" data-sam-dropdown-btn class="btn btn-ghost btn-icon relative" aria-label="Notifikasi perangkat">
                        <x-admin.icon name="bell" class="w-5 h-5"/>
                        <span data-sam-live-region="topbar-badge" class="contents">@include('admin.partials.live.topbar-badge')</span>
                    </button>
                    <div data-sam-dropdown-menu class="hidden absolute right-0 mt-2 w-80 rounded-xl border border-sage-200 bg-white p-2 shadow-lift">
                        <p class="label-mono px-2 py-1.5">Status Perangkat</p>
                        <div data-sam-live-region="topbar-list">@include('admin.partials.live.topbar-list')</div>
                        <a href="{{ route('admin.devices.index') }}" class="mt-1 block rounded-lg border-t border-sage-100 px-2 pt-2.5 pb-1 text-xs font-medium text-leaf-700 hover:text-leaf-600">
                            Lihat semua perangkat →
                        </a>
                    </div>
                </div>

                {{-- Menu pengguna --}}
                <div class="relative" data-sam-dropdown>
                    <button type="button" data-sam-dropdown-btn class="flex items-center gap-2 rounded-xl p-1 transition-colors hover:bg-sage-100" aria-label="Menu akun">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-forest font-display text-sm font-bold text-sage-200">{{ $initials ?: '?' }}</span>
                        <x-admin.icon name="chevron-down" class="w-4 h-4 text-muted hidden sm:block"/>
                    </button>
                    <div data-sam-dropdown-menu class="hidden absolute right-0 mt-2 w-56 rounded-xl border border-sage-200 bg-white p-2 shadow-lift">
                        <div class="px-2 py-2 border-b border-sage-100 mb-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ $authUser?->name }}</p>
                            <p class="truncate text-xs text-faint">{{ $authUser?->email }}</p>
                        </div>
                        <a href="{{ route('admin.profile.edit') }}" class="sidebar-link !text-ink hover:!bg-sage-100 hover:!text-forest rounded-lg">
                            <x-admin.icon name="user" class="w-4 h-4"/>
                            Profil Saya
                        </a>
                        <a href="{{ route('admin.api-docs') }}" class="sidebar-link !text-ink hover:!bg-sage-100 hover:!text-forest rounded-lg">
                            <x-admin.icon name="code" class="w-4 h-4"/>
                            Dokumentasi API
                        </a>
                        <form action="{{ route('admin.logout') }}" method="POST" class="mt-1 border-t border-sage-100 pt-1">
                            @csrf
                            <button type="submit" class="sidebar-link !text-severe hover:!bg-severe-soft rounded-lg w-full">
                                <x-admin.icon name="logout" class="w-4 h-4"/>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- ================= KONTEN ================= --}}
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 pb-16">
            {{ $slot }}
        </main>

        <footer class="border-t border-sage-200/60 px-4 sm:px-6 lg:px-8 py-4">
            <p class="text-center text-xs text-faint">
                SAMIRA Admin · {{ $institute }} · © {{ now()->year }} — Green City Kota Samarinda
            </p>
        </footer>
    </div>

    {{-- ================= MODAL KONFIRMASI GLOBAL ================= --}}
    <div id="sam-confirm-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="sam-confirm-title">
        <div class="modal-card max-w-md">
            <div class="flex items-start gap-4 p-6 pb-2">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-severe-soft text-severe">
                    <x-admin.icon name="alert" class="w-5 h-5"/>
                </span>
                <div class="min-w-0">
                    <h2 id="sam-confirm-title" data-confirm-title class="font-display text-lg font-semibold">Konfirmasi</h2>
                    <p data-confirm-body class="mt-1 text-sm text-muted leading-relaxed">Lanjutkan aksi ini?</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 p-6 pt-4">
                <button type="button" class="btn btn-secondary" data-sam-modal-close>Batal</button>
                <button type="button" class="btn btn-danger" data-confirm-yes>Ya, lanjutkan</button>
            </div>
        </div>
    </div>

</body>
</html>
