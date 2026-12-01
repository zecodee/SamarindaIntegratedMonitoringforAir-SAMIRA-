<x-admin.layout title="Data Pengukuran" subtitle="Riwayat telemetri mentah dari seluruh perangkat jaringan SAMIRA.">

    @inject('airQuality', 'App\Services\AirQualityService')
    @php $canManage = auth()->user()->canManageAdmin(); @endphp

    {{-- Mode data langsung: engine app.js memanggil /admin/live/readings
         membawa parameter filter halaman ini (perangkat, tanggal, kategori,
         per halaman, halaman) sehingga pembaruan menghormati filter aktif. --}}
    <div data-sam-live="{{ route('admin.live.page', 'readings') }}" data-sam-live-version="{{ $liveVersion }}" data-sam-live-interval="2000">

        <x-admin.page-head title="Data Pengukuran" subtitle="Data mentah per pengukuran — sumber tunggal seluruh analisis dan agregasi SAMIRA.">
            <x-slot:actions>
                <a href="{{ route('admin.aggregates.index') }}" class="btn btn-secondary">
                    <x-admin.icon name="layers" class="w-4 h-4"/>
                    Lihat Agregat
                </a>
            </x-slot:actions>
        </x-admin.page-head>

        {{-- Filter (statis — dikirim ulang sebagai query saat memuat halaman) --}}
        <form method="GET" action="{{ route('admin.readings.index') }}" class="card mb-5 animate-in">
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <div class="lg:col-span-2">
                    <label for="f-device" class="label">Perangkat</label>
                    <select id="f-device" name="device_code" class="input !py-2 text-sm">
                        <option value="">Semua perangkat</option>
                        @foreach ($deviceOptions as $device)
                            <option value="{{ $device->device_code }}" {{ ($filters['device_code'] ?? '') === $device->device_code ? 'selected' : '' }}>
                                {{ $device->device_code }} — {{ $device->device_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-start" class="label">Dari Tanggal</label>
                    <input id="f-start" type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="input num !py-2 text-sm">
                </div>
                <div>
                    <label for="f-end" class="label">Sampai Tanggal</label>
                    <input id="f-end" type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="input num !py-2 text-sm">
                </div>
                <div>
                    <label for="f-category" class="label">Kategori</label>
                    <select id="f-category" name="category" class="input !py-2 text-sm">
                        <option value="">Semua kategori</option>
                        @foreach (['good' => 'Baik', 'moderate' => 'Sedang', 'unhealthy' => 'Tidak Sehat', 'dangerous' => 'Berbahaya'] as $key => $label)
                            <option value="{{ $key }}" {{ ($filters['category'] ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary flex-1">
                        <x-admin.icon name="filter" class="w-4 h-4"/>
                        Saring
                    </button>
                    <a href="{{ route('admin.readings.index') }}" class="btn btn-ghost btn-icon" title="Reset filter" aria-label="Reset filter">
                        <x-admin.icon name="refresh" class="w-4 h-4"/>
                    </a>
                </div>
            </div>
        </form>

        {{-- Hasil filter: region diperbarui otomatis saat data baru masuk --}}
        <div data-sam-live-region="readings-result">
            @include('admin.partials.live.readings-result')
        </div>
    </div>

    {{-- ================= MODAL DETAIL DATA ================= --}}
    <div id="sam-reading-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="sam-reading-title">
        <div class="modal-card max-w-md">
            <div class="flex items-start justify-between gap-4 border-b border-sage-100 px-6 py-5">
                <div>
                    <p class="label-mono">Detail Pengukuran</p>
                    <h2 id="sam-reading-title" data-rd-time class="mt-1 font-display text-lg font-bold">—</h2>
                    <p class="mt-0.5 text-xs text-faint" data-rd-age>—</p>
                </div>
                <button type="button" class="btn btn-ghost btn-icon" data-sam-modal-close aria-label="Tutup">
                    <x-admin.icon name="x" class="w-4 h-4"/>
                </button>
            </div>

            <div class="space-y-4 px-6 py-5">
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-sage-50 p-3">
                        <p class="label-mono">Gas</p>
                        <p class="num mt-1.5 text-lg font-semibold text-forest" data-rd-gas>—</p>
                    </div>
                    <div class="rounded-xl bg-tan-50 p-3">
                        <p class="label-mono">Suhu</p>
                        <p class="num mt-1.5 text-lg font-semibold text-forest" data-rd-temp>—</p>
                    </div>
                    <div class="rounded-xl bg-sage-50 p-3">
                        <p class="label-mono">Lembap</p>
                        <p class="num mt-1.5 text-lg font-semibold text-forest" data-rd-humidity>—</p>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-sage-200 px-4 py-3">
                    <span class="text-sm text-muted">Kategori</span>
                    <span data-rd-category class="badge badge-neutral">—</span>
                </div>

                <div class="space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Perangkat</span>
                        <span class="text-right font-medium" data-rd-device>—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Kode</span>
                        <span class="font-mono text-xs text-right" data-rd-code>—</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-muted shrink-0">Lokasi</span>
                        <span class="text-right text-xs text-faint" data-rd-location>—</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-admin.layout>
