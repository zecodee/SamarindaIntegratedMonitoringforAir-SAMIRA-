<x-admin.layout title="Dasbor" subtitle="Ringkasan kondisi udara, status jaringan sensor, dan kesehatan pipeline data SAMIRA.">

    {{-- Mode data langsung: engine app.js memanggil /admin/live/dashboard
         (membawa parameter rentang/perangkat dari URL) dan menukar isi
         tiap region saat data berubah — tanpa muat ulang halaman. --}}
    <div data-sam-live="{{ route('admin.live.page', 'dashboard') }}" data-sam-live-version="{{ $liveVersion }}" data-sam-live-interval="2000">

        {{-- Sapaan --}}
        <div class="mb-6 flex flex-col gap-1 animate-in">
            <p class="label-mono">{{ now()->translatedFormat('l, d F Y') }} · WITA</p>
            <h2 class="font-display text-2xl font-bold tracking-tight sm:text-[28px] flex items-center gap-2.5 flex-wrap">
                {{ $greeting[0] }}, {{ $user->name }}
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-leaf-50 text-leaf">
                    <x-admin.icon name="leaf" class="w-4.5 h-4.5 w-[18px] h-[18px]"/>
                </span>
            </h2>
            <p class="text-sm text-muted text-balance-pretty">{{ $greeting[1] }}</p>
        </div>

        {{-- KPI utama --}}
        <div data-sam-live-region="dashboard-kpis">
            @include('admin.partials.live.dashboard-kpis')
        </div>

        <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">

            {{-- ================= GRAFIK TREN ================= --}}
            <div class="card p-5 sm:p-6 xl:col-span-2 animate-in">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="label-mono">Tren Pengukuran</p>
                        <p class="mt-1 text-sm text-muted">{{ $range === 'live' ? 'Rata-rata per menit · 60 menit terakhir, bergerak setiap data masuk' : 'Agregat per jam · jam berjalan ikut diperbarui saat data masuk' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        {{-- Pemilih rentang --}}
                        <div class="flex rounded-xl border border-sage-200 bg-sage-50 p-0.5">
                            @foreach (['live' => 'Langsung', '24h' => '24 Jam', '7d' => '7 Hari', '30d' => '30 Hari'] as $key => $label)
                                <a href="{{ route('admin.dashboard', ['range' => $key, 'device' => $deviceCode]) }}"
                                   class="rounded-[10px] px-3 py-1.5 text-xs font-semibold transition-all {{ $range === $key ? 'bg-forest text-white shadow-sm' : 'text-muted hover:text-forest' }}"
                                   aria-current="{{ $range === $key ? 'true' : 'false' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.dashboard') }}" data-sam-autosubmit class="mt-3 flex flex-wrap items-center gap-2">
                    <input type="hidden" name="range" value="{{ $range }}">
                    <select name="device" class="input !w-full sm:!w-auto !py-1.5 text-sm max-w-full" aria-label="Pilih perangkat">
                        <option value="">Semua perangkat (rata-rata kota)</option>
                        @foreach ($devices as $device)
                            <option value="{{ $device->device_code }}" {{ $deviceCode === $device->device_code ? 'selected' : '' }}>
                                {{ $device->device_code }} — {{ $device->device_name }}
                            </option>
                        @endforeach
                    </select>
                    <span class="hint-text !mt-0">{{ $range === 'live' ? 'grafik dari data mentah terbaru' : 'grafik mengikuti agregat per jam' }}</span>
                </form>

                <div data-sam-chart-scope class="mt-4">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <button type="button" data-sam-chart-series="0" class="badge badge-sage cursor-pointer border-sage-300" aria-pressed="true">
                            <span class="badge-dot !bg-[#3e8e7e]"></span>Gas
                        </button>
                        <button type="button" data-sam-chart-series="1" class="badge badge-sage cursor-pointer border-sage-300" aria-pressed="true">
                            <span class="badge-dot !bg-[#c4a68a]"></span>Suhu
                        </button>
                        <button type="button" data-sam-chart-series="2" class="badge badge-sage cursor-pointer border-sage-300" aria-pressed="true">
                            <span class="badge-dot !bg-[#71a78c]"></span>Kelembapan
                        </button>
                    </div>
                    <div data-sam-live-region="dashboard-chart">
                        @include('admin.partials.live.dashboard-chart')
                    </div>
                </div>
            </div>

            {{-- ================= GAUGE KUALITAS ================= --}}
            <div data-sam-live-region="dashboard-gauge">
                @include('admin.partials.live.dashboard-gauge')
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">

            {{-- ================= PENGUKURAN TERBARU ================= --}}
            <div class="card overflow-hidden xl:col-span-2 animate-in">
                <div class="flex items-center justify-between border-b border-sage-100 px-5 py-4">
                    <div>
                        <p class="label-mono !mb-0">Pengukuran Terbaru</p>
                    </div>
                    <a href="{{ route('admin.readings.index') }}" class="btn btn-ghost btn-sm">
                        Semua data
                        <x-admin.icon name="arrow-right" class="w-3.5 h-3.5"/>
                    </a>
                </div>

                <div data-sam-live-region="dashboard-recent">
                    @include('admin.partials.live.dashboard-recent')
                </div>
            </div>

            {{-- ================= STATUS PERANGKAT + PIPELINE ================= --}}
            <div class="space-y-5 animate-in">

                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <p class="label-mono !mb-0">Status Perangkat</p>
                        <a href="{{ route('admin.devices.index') }}" class="text-xs font-semibold text-leaf-700 hover:text-leaf-600">Kelola →</a>
                    </div>

                    <div data-sam-live-region="dashboard-devices">
                        @include('admin.partials.live.dashboard-devices')
                    </div>
                </div>

                <div data-sam-live-region="dashboard-pipeline">
                    @include('admin.partials.live.dashboard-pipeline')
                </div>
            </div>
        </div>
    </div>

</x-admin.layout>
