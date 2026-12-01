{{-- Lencana jumlah perangkat offline pada lonceng bilah atas (region live "topbar-badge"). --}}
@if ($offlineDevices->isNotEmpty())
    <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-severe px-1 text-[10px] font-mono font-semibold text-white">
        {{ $offlineDevices->count() }}
    </span>
@endif
