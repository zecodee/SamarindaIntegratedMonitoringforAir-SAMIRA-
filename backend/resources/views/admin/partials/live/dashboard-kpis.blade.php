{{-- Data KPI dasbor: kartu ringkasan terkini.
    Partial bersama: dirender saat muat halaman DAN oleh LiveController
    sebagai region "dashboard-kpis" untuk pembaruan tanpa muat ulang. --}}
@php
    $onlineCount = $devices->filter(fn ($d) => $d->sensorReadings->first()
        && $d->sensorReadings->first()->recorded_at->greaterThanOrEqualTo(now()->subMinutes($offlineMinutes)))->count();
    $onlineLabel = $onlineCount . '/' . $devices->count();
@endphp

<div class="grid grid-cols-1 gap-4 stagger-children sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">

    {{-- Kualitas udara (span 2) --}}
    <div class="card card-hover relative overflow-hidden p-5 sm:col-span-2">
        <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-sage-100 blur-2xl" aria-hidden="true"></div>
        <div class="relative">
            <p class="label-mono">Kualitas Udara Terkini</p>
            <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-2">
                <span class="kpi-value text-[34px]" data-count="{{ $latest?->gas_value ?? 0 }}">{{ number_format($latest?->gas_value ?? 0, 0, ',', '.') }}</span>
                <span class="kpi-unit">raw sensor</span>
                <span class="badge {{ $latestCategory['tone'] }}">
                    <span class="badge-dot"></span>{{ $latestCategory['label'] }}
                </span>
            </div>
            @if ($latest)
                <p class="mt-2 text-xs text-muted leading-relaxed">
                    {{ $latest->device->device_name }} · {{ $latest->device->location->location_name }} ·
                    <span data-rel-time="{{ $latest->recorded_at->format('Y-m-d H:i:s') }}">{{ $latest->recorded_at->diffForHumans() }}</span>
                </p>
                @if ($gasTrend !== null)
                    <p class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium
                        {{ $gasTrend <= 0 ? 'bg-ok-soft text-leaf-700' : 'bg-warn-soft text-[#8a5f1d]' }}">
                        <x-admin.icon :name="$gasTrend <= 0 ? 'trend-down' : 'trend-up'" class="w-3.5 h-3.5"/>
                        {{ $gasTrend <= 0 ? 'Turun' : 'Naik' }} {{ abs($gasTrend) }}% vs rata-rata kemarin
                    </p>
                @endif
            @else
                <p class="mt-2 text-xs text-faint">Belum ada pengukuran yang masuk.</p>
            @endif
        </div>
    </div>

    <x-admin.stat label="Suhu Terkini" :value="number_format((float) ($latest?->temperature ?? 0), 1, ',', '.')" unit="°C" icon="thermo" tone="tan"/>
    <x-admin.stat label="Kelembapan Terkini" :value="number_format((float) ($latest?->humidity ?? 0), 1, ',', '.')" unit="%" icon="droplet" tone="sage"/>
    <x-admin.stat label="Perangkat Online" :value="$onlineLabel" icon="radio" tone="forest"
                  :footer="'Batas offline: ' . $offlineMinutes . ' menit tanpa data'"/>
    <x-admin.stat label="Data Hari Ini" :value="number_format($pipeline['readings_today'], 0, ',', '.')" icon="database" tone="leaf"
                  :footer="'Total seluruh riwayat: ' . number_format($pipeline['total_readings'], 0, ',', '.') . ' data'"/>
</div>
