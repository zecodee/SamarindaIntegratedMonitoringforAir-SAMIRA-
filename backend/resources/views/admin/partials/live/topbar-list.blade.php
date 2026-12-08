{{-- Daftar perangkat offline pada menu lonceng (region live "topbar-list"). --}}
@forelse ($offlineDevices as $device)
    <div class="flex items-center gap-2.5 rounded-lg px-2 py-2 hover:bg-sage-50">
        <span class="dot dot-offline"></span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-ink">{{ $device->device_name }}</p>
            <p class="truncate text-xs text-faint">
                {{ $device->sensorReadings->first()?->recorded_at?->diffForHumans() ?? 'belum pernah mengirim' }}
            </p>
        </div>
    </div>
@empty
    <div class="flex items-center gap-2.5 rounded-lg px-2 py-3 text-sm text-leaf-700">
        <x-admin.icon name="check-circle" class="w-4 h-4"/>
        Semua perangkat online.
    </div>
@endforelse
