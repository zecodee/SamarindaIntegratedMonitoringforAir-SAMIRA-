{{-- Data dasbor: daftar status perangkat (tanpa kepala kartu).
    Partial bersama untuk region "dashboard-devices" (pembaruan tanpa muat ulang). --}}
<div class="mt-4 space-y-2.5">
    @forelse ($devices as $device)
        @php
            $last = $device->sensorReadings->first();
            $online = $last && $last->recorded_at->greaterThanOrEqualTo(now()->subMinutes($offlineMinutes));
        @endphp
        <a href="{{ route('admin.devices.show', $device) }}"
           class="flex items-center gap-3 rounded-xl border p-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-card
                  {{ $online ? 'border-sage-200 bg-white' : 'border-tan-200 bg-tan-50' }}">
            <span class="dot {{ $online ? 'dot-online' : 'dot-offline' }}"></span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium">{{ $device->device_name }}</p>
                <p class="truncate text-xs text-faint">{{ $device->location->location_name }}</p>
            </div>
            <span class="shrink-0 text-right">
                <span class="block font-mono text-[10px] {{ $online ? 'text-leaf-700' : 'text-tan-700' }}">{{ $online ? 'ONLINE' : 'OFFLINE' }}</span>
                <span class="block text-[10px] text-faint" data-rel-time="{{ $last?->recorded_at?->format('Y-m-d H:i:s') }}">{{ $last?->recorded_at?->diffForHumans() ?? 'belum ada' }}</span>
            </span>
        </a>
    @empty
        <x-admin.empty title="Belum ada perangkat" description="Daftarkan perangkat IoT untuk mulai memantau." icon="sensor"/>
    @endforelse
</div>
