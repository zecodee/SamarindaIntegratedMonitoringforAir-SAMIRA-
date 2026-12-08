<x-admin.layout title="Perangkat IoT" subtitle="Kelola sensor lapangan: pendaftaran, token autentikasi, dan status pengiriman.">

    {{-- Mode data langsung: engine app.js memanggil /admin/live/devices
         membawa parameter filter halaman ini (kata kunci, lokasi, status,
         halaman) — status online/offline dan kirim terakhir ikut terbarui
         otomatis tanpa muat ulang halaman. --}}
    <div data-sam-live="{{ route('admin.live.page', 'devices') }}" data-sam-live-version="{{ $liveVersion }}" data-sam-live-interval="3000">

        <x-admin.page-head title="Perangkat IoT" subtitle="Setiap perangkat mengirim data melalui API menggunakan kode unik dan token rahasia yang diterbitkan dari halaman ini.">
            <x-slot:actions>
                @if (auth()->user()->canManageAdmin())
                    <a href="{{ route('admin.devices.create') }}" class="btn btn-primary">
                        <x-admin.icon name="plus" class="w-4 h-4"/>
                        Perangkat Baru
                    </a>
                @endif
            </x-slot:actions>
        </x-admin.page-head>

        {{-- Filter (statis — dikirim ulang sebagai query saat memuat halaman) --}}
        <form method="GET" action="{{ route('admin.devices.index') }}" class="card mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-center animate-in">
            <div class="relative flex-1">
                <x-admin.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-faint"/>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari kode atau nama perangkat…"
                       class="input !pl-10 !py-2 text-sm" aria-label="Cari perangkat">
            </div>
            <select name="location" class="input !w-full sm:!w-52 !py-2 text-sm" aria-label="Filter lokasi">
                <option value="">Semua lokasi</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" {{ (string) $filters['location'] === (string) $location->id ? 'selected' : '' }}>
                        {{ $location->location_name }}
                    </option>
                @endforeach
            </select>
            <select name="status" class="input !w-full sm:!w-40 !py-2 text-sm" aria-label="Filter status">
                <option value="">Semua status</option>
                <option value="online" {{ $filters['status'] === 'online' ? 'selected' : '' }}>Online</option>
                <option value="offline" {{ $filters['status'] === 'offline' ? 'selected' : '' }}>Offline</option>
            </select>
            <button type="submit" class="btn btn-secondary !py-2">
                <x-admin.icon name="filter" class="w-4 h-4"/>
                Terapkan
            </button>
        </form>

        {{-- Hasil filter: region diperbarui otomatis saat status perangkat berubah --}}
        <div data-sam-live-region="devices-result">
            @include('admin.partials.live.devices-result')
        </div>
    </div>

</x-admin.layout>
