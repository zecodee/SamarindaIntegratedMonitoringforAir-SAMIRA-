<x-admin.layout :title="$device->device_name" :subtitle="'Detail perangkat ' . $device->device_code . ' — telemetri terkini, tren 24 jam, dan pengaturan token.'">

    @php
        $canManage = auth()->user()->canManageAdmin();
    @endphp

    {{-- Mode data langsung: engine app.js memanggil /admin/live/device/{kode}
         — statistik, pengukuran terkini, dan riwayat perangkat ini ikut
         terbarui otomatis saat perangkat mengirim data baru. --}}
    <div data-sam-live="{{ route('admin.live.device', $device) }}" data-sam-live-version="{{ $liveVersion }}" data-sam-live-interval="2000">

        <x-admin.page-head :title="$device->device_name" :subtitle="$device->location->location_name">
            <x-slot:actions>
                @if ($canManage)
                    <form action="{{ route('admin.devices.token', $device) }}" method="POST"
                          data-sam-confirm data-sam-title="Terbitkan Ulang Token"
                          data-sam-message="Token lama {{ $device->device_code }} langsung hangus dan perangkat harus memuat token baru. Lanjutkan?"
                          data-sam-confirm-text="Terbitkan token baru">
                        @csrf
                        <button type="submit" class="btn btn-tan">
                            <x-admin.icon name="key" class="w-4 h-4"/>
                            Token Baru
                        </button>
                    </form>
                    <a href="{{ route('admin.devices.edit', $device) }}" class="btn btn-secondary">
                        <x-admin.icon name="pen" class="w-4 h-4"/>
                        Ubah
                    </a>
                    <form action="{{ route('admin.devices.destroy', $device) }}" method="POST"
                          data-sam-confirm data-sam-title="Hapus Perangkat"
                          data-sam-message="Hapus {{ $device->device_code }}? Perangkat dengan data pengukuran tidak dapat dihapus."
                          data-sam-confirm-text="Ya, hapus">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost !text-severe">
                            <x-admin.icon name="trash" class="w-4 h-4"/>
                            Hapus
                        </button>
                    </form>
                @endif
            </x-slot:actions>
        </x-admin.page-head>

        {{-- Info perangkat: region statistik --}}
        <div data-sam-live-region="device-stats">
            @include('admin.partials.live.device-stats')
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">

            {{-- Tren 24 jam --}}
            <div class="card p-5 sm:p-6 xl:col-span-2 animate-in">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="label-mono !mb-0">Tren 24 Jam</p>
                        <p class="mt-1 text-sm text-muted">Agregat per jam · jam berjalan ikut bergerak saat data masuk</p>
                    </div>
                </div>
                <div data-sam-chart-scope class="mt-4">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <button type="button" data-sam-chart-series="0" class="badge badge-sage cursor-pointer" aria-pressed="true">
                            <span class="badge-dot !bg-[#3e8e7e]"></span>Gas
                        </button>
                        <button type="button" data-sam-chart-series="1" class="badge badge-sage cursor-pointer" aria-pressed="true">
                            <span class="badge-dot !bg-[#c4a68a]"></span>Suhu
                        </button>
                        <button type="button" data-sam-chart-series="2" class="badge badge-sage cursor-pointer" aria-pressed="true">
                            <span class="badge-dot !bg-[#71a78c]"></span>Kelembapan
                        </button>
                    </div>
                    <div data-sam-live-region="device-chart">
                        @include('admin.partials.live.device-chart')
                    </div>
                </div>
            </div>

            {{-- Kondisi terkini + lokasi --}}
            <div class="space-y-5 animate-in">
                <div data-sam-live-region="device-latest">
                    @include('admin.partials.live.device-latest')
                </div>

                <div class="card p-5">
                    <p class="label-mono">Penempatan</p>
                    <div class="mt-3 space-y-2.5 text-sm">
                        <p class="font-medium leading-snug">{{ $device->location->location_name }}</p>
                        @if ($device->location->address)
                            <p class="text-xs leading-relaxed text-muted">{{ $device->location->address }}</p>
                        @endif
                        @if ($device->location->latitude && $device->location->longitude)
                            <a href="https://www.google.com/maps?q={{ $device->location->latitude }},{{ $device->location->longitude }}"
                               target="_blank" rel="noopener noreferrer" class="map-link">
                                <x-admin.icon name="external" class="w-3.5 h-3.5"/>
                                Lihat di peta
                                <span class="font-mono text-faint">({{ $device->location->latitude }}, {{ $device->location->longitude }})</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Riwayat terbaru perangkat: region --}}
        <div data-sam-live-region="device-recent">
            @include('admin.partials.live.device-recent')
        </div>
    </div>

    {{-- ================= MODAL TOKEN (sekali tampil) ================= --}}
    @if (session('device_token'))
        <div id="sam-token-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="sam-token-title">
            <div class="modal-card max-w-lg">
                <div class="p-6 sm:p-7">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-leaf-50 text-leaf-600">
                            <x-admin.icon name="key" class="w-5 h-5"/>
                        </span>
                        <div class="min-w-0">
                            <h2 id="sam-token-title" class="font-display text-lg font-bold">Token Perangkat {{ session('device_token_code') }}</h2>
                            <p class="mt-1 text-sm leading-relaxed text-muted">
                                Salin dan simpan token ini di perangkat sekarang —
                                <span class="font-semibold text-severe">tidak akan pernah ditampilkan lagi</span>.
                            </p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <p class="label-mono">Token (60 karakter)</p>
                        <div class="token-box mt-2" data-sam-token-box>
                            <span id="sam-token-value">{{ session('device_token') }}</span>
                        </div>
                    </div>

                    <div class="mt-4 flex items-start gap-2.5 rounded-xl bg-warn-soft px-4 py-3">
                        <x-admin.icon name="alert" class="mt-0.5 w-4 h-4 text-warn shrink-0"/>
                        <p class="text-xs leading-relaxed text-[#8a5f1d]">
                            Kirim token sebagai header <span class="font-mono">Authorization: Bearer</span>
                            bersama <span class="font-mono">device_code</span> pada body. Penjelasan lengkap ada di
                            <a href="{{ route('admin.api-docs') }}" class="link">Dokumentasi API</a>.
                        </p>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 border-t border-sage-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" class="btn btn-secondary" data-sam-modal-close>
                            <x-admin.icon name="check" class="w-4 h-4"/>
                            Sudah Tersimpan
                        </button>
                        <button type="button" class="btn btn-primary" data-sam-token-copy="#sam-token-value">
                            <x-admin.icon name="copy" class="w-4 h-4"/>
                            <span>Salin Token</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</x-admin.layout>
