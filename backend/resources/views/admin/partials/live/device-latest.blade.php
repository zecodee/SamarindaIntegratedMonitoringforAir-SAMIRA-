{{-- Detail perangkat: kartu pengukuran terkini.
    Partial bersama untuk region "device-latest" (pembaruan tanpa muat ulang). --}}
<div class="card p-5">
    <p class="label-mono">Pengukuran Terkini</p>
    @if ($latest)
        <div class="mt-4 space-y-3.5">
            <div class="flex items-center justify-between rounded-xl bg-sage-50 px-4 py-3">
                <span class="flex items-center gap-2 text-sm text-muted">
                    <x-admin.icon name="wind" class="w-4 h-4 text-leaf"/>
                    Gas
                </span>
                <span class="flex items-center gap-2">
                    <span class="kpi-value text-xl" data-count="{{ $latest->gas_value }}">{{ $latest->gas_value }}</span>
                </span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-tan-50 px-4 py-3">
                <span class="flex items-center gap-2 text-sm text-muted">
                    <x-admin.icon name="thermo" class="w-4 h-4 text-tan-700"/>
                    Suhu
                </span>
                <span class="num font-semibold text-lg">{{ number_format((float) $latest->temperature, 1, ',', '.') }} °C</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-sage-50 px-4 py-3">
                <span class="flex items-center gap-2 text-sm text-muted">
                    <x-admin.icon name="droplet" class="w-4 h-4 text-sage-600"/>
                    Kelembapan
                </span>
                <span class="num font-semibold text-lg">{{ number_format((float) $latest->humidity, 1, ',', '.') }} %</span>
            </div>
            <div class="flex items-center justify-between px-1 pt-1">
                <span class="text-sm text-muted">Kategori</span>
                <x-admin.gas-badge :value="$latest->gas_value"/>
            </div>
            <p class="text-xs leading-relaxed text-faint">{{ $latestCategory['description'] }}</p>
        </div>
    @else
        <x-admin.empty title="Belum ada data" description="Perangkat ini belum mengirim pengukuran apa pun." icon="database"/>
    @endif
</div>
