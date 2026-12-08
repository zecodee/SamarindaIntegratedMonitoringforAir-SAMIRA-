{{-- Data KPI dasbor: gauge skala kategori gas.
    Partial bersama untuk region "dashboard-gauge" (pembaruan tanpa muat ulang). --}}
@php
    $maxScale = max(ceil(($thresholds['dangerous'] * 1.25) / 50) * 50, ceil((($latest?->gas_value ?? 0) * 1.15) / 50) * 50, 100);
    $segs = [
        ['width' => min(100, $thresholds['moderate'] / $maxScale * 100), 'color' => '#3e8e7e', 'range' => '0–' . $thresholds['moderate'], 'label' => 'Baik'],
        ['width' => min(100, ($thresholds['unhealthy'] - $thresholds['moderate']) / $maxScale * 100), 'color' => '#c28b3c', 'range' => $thresholds['moderate'] . '–' . $thresholds['unhealthy'], 'label' => 'Sedang'],
        ['width' => min(100, ($thresholds['dangerous'] - $thresholds['unhealthy']) / $maxScale * 100), 'color' => '#c05b2e', 'range' => $thresholds['unhealthy'] . '–' . $thresholds['dangerous'], 'label' => 'Tidak Sehat'],
        ['width' => max(0, 100 - $thresholds['dangerous'] / $maxScale * 100), 'color' => '#a93524', 'range' => '>' . $thresholds['dangerous'], 'label' => 'Berbahaya'],
    ];
    $markerPos = min(100, (($latest?->gas_value ?? 0) / $maxScale) * 100);
@endphp
<div class="card p-5 sm:p-6 animate-in">
    <p class="label-mono">Skala Kategori Gas</p>

    <div class="mt-4 flex items-end justify-between">
        <p class="leading-none">
            <span class="kpi-value text-[40px]" style="color: {{ $latestCategory['color'] }}">{{ $latest?->gas_value ?? '—' }}</span>
            <span class="kpi-unit">/ {{ $maxScale }}</span>
        </p>
    </div>

    <div class="relative mt-5">
        <div class="flex h-3.5 w-full overflow-hidden rounded-full">
            @foreach ($segs as $seg)
                <div style="width: {{ $seg['width'] }}%; background-color: {{ $seg['color'] }}" title="{{ $seg['label'] }}: {{ $seg['range'] }}"></div>
            @endforeach
        </div>
        @if ($latest)
            <div class="absolute -top-1.5 h-[26px] w-[3px] rounded-full bg-forest shadow-lift transition-all duration-700" style="left: {{ $markerPos }}%">
                <span class="absolute -top-7 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-forest px-1.5 py-0.5 font-mono text-[10px] font-semibold text-white">
                    {{ $latest->gas_value }}
                </span>
            </div>
        @endif
    </div>
    <div class="mt-2.5 flex justify-between font-mono text-[10px] text-faint">
        <span>0</span><span>{{ $thresholds['moderate'] }}</span><span>{{ $thresholds['unhealthy'] }}</span><span>{{ $thresholds['dangerous'] }}</span>
    </div>

    <p class="mt-5 rounded-xl bg-sage-50 px-3.5 py-3 text-xs leading-relaxed text-muted">
        <span class="font-semibold text-forest">{{ $latestCategory['label'] }}.</span>
        {{ $latestCategory['description'] }}
    </p>
    <p class="mt-3 text-xs text-faint">
        Rentang mengikuti ambang pada
        <a href="{{ route(auth()->user()->canManageAdmin() ? 'admin.settings.edit' : 'admin.api-docs') }}" class="link">Pengaturan</a>.
    </p>
</div>
