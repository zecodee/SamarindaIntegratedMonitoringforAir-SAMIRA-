{{-- Detail perangkat: 4 kartu statistik.
    Partial bersama untuk region "device-stats" (pembaruan tanpa muat ulang). --}}
@php
    $online = $latest && $latest->recorded_at->greaterThanOrEqualTo(now()->subMinutes(3));
@endphp

<div class="mb-5 grid grid-cols-1 gap-4 stagger-children sm:grid-cols-2 lg:grid-cols-4">

    <div class="card p-5">
        <div class="flex items-center justify-between">
            <p class="label-mono">Status</p>
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $online ? 'text-leaf-700' : 'text-faint' }}">
                <span class="dot {{ $online ? 'dot-online' : 'dot-offline' }}"></span>
                {{ $online ? 'Online' : 'Offline' }}
            </span>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-muted">
            Ditentukan otomatis: perangkat yang menyala dan mengirim data
            dalam batas waktu tampil <span class="font-semibold text-leaf-700">online</span>.
        </p>
        <p class="mt-2.5 font-mono text-xs text-faint">{{ $device->device_code }}</p>
    </div>

    <div class="card p-5">
        <p class="label-mono">Total Pengukuran</p>
        <p class="kpi-value mt-2.5" data-count="{{ $stats['total'] }}">{{ number_format($stats['total'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-muted">{{ $stats['today'] }} data hari ini</p>
    </div>

    <div class="card p-5">
        <p class="label-mono">Terakhir Mengirim</p>
        <p class="mt-2.5 font-display text-lg font-bold leading-tight">
            {{ $latest?->recorded_at?->format('d M Y · H.i') ?? '—' }}
        </p>
        @if ($latest)
            <p class="mt-1 text-xs text-faint" data-rel-time="{{ $latest->recorded_at->format('Y-m-d H:i:s') }}">{{ $latest->recorded_at->diffForHumans() }}</p>
        @endif
    </div>

    <div class="card p-5">
        <p class="label-mono">Pengukuran Pertama</p>
        <p class="mt-2.5 font-display text-lg font-bold leading-tight">
            {{ $stats['first']?->format('d M Y · H.i') ?? '—' }}
        </p>
        <p class="mt-1 text-xs text-muted">{{ $device->location->location_name }}</p>
    </div>
</div>
