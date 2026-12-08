<x-admin.layout title="Lokasi Pengujian" subtitle="Titik-titik pemantauan kualitas udara di wilayah Kota Samarinda.">

    @php $canManage = auth()->user()->canManageAdmin(); @endphp

    <x-admin.page-head title="Lokasi Pengujian" subtitle="Setiap lokasi menampung satu atau lebih perangkat sensor. Koordinat dipakai pemetaan titik pantau pada sisi publik.">
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('admin.locations.create') }}" class="btn btn-primary">
                    <x-admin.icon name="plus" class="w-4 h-4"/>
                    Lokasi Baru
                </a>
            @endif
        </x-slot:actions>
    </x-admin.page-head>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.locations.index') }}" class="card mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-center animate-in">
        <div class="relative flex-1">
            <x-admin.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-faint"/>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama lokasi atau alamat…"
                   class="input !pl-10 !py-2 text-sm" aria-label="Cari lokasi">
        </div>
        <button type="submit" class="btn btn-secondary !py-2">
            <x-admin.icon name="filter" class="w-4 h-4"/>
            Terapkan
        </button>
    </form>

    @if ($locations->isEmpty())
        <div class="card animate-in">
            <x-admin.empty
                title="{{ $filters['q'] ? 'Tidak ada lokasi yang cocok' : 'Belum ada lokasi terdaftar' }}"
                description="{{ $filters['q'] ? 'Coba kata kunci lain atau kosongkan filter.' : 'Tambahkan lokasi pengujian terlebih dahulu sebelum mendaftarkan perangkat IoT.' }}"
                icon="pin">
                <x-slot:actions>
                    @if ($canManage && !$filters['q'])
                        <a href="{{ route('admin.locations.create') }}" class="btn btn-primary">
                            <x-admin.icon name="plus" class="w-4 h-4"/>
                            Tambahkan Lokasi
                        </a>
                    @endif
                </x-slot:actions>
            </x-admin.empty>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 stagger-children md:grid-cols-2 xl:grid-cols-3">

            @foreach ($locations as $location)
                @php
                    $deviceCount = $location->devices_count;
                    $hasDevices = $deviceCount > 0;
                @endphp
                <div class="card card-hover flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $hasDevices ? 'bg-leaf-50 text-leaf-600' : 'bg-sage-100 text-sage-600' }}">
                            <x-admin.icon name="pin" class="w-5 h-5"/>
                        </span>
                        <span class="badge {{ $hasDevices ? 'badge-ok' : 'badge-neutral' }}">
                            {{ $deviceCount }} {{ Str::plural('perangkat', $deviceCount) }}
                        </span>
                    </div>

                    <h3 class="mt-4 font-display text-[15px] font-semibold leading-snug">{{ $location->location_name }}</h3>

                    @if ($location->address)
                        <p class="mt-1.5 text-xs leading-relaxed text-muted line-clamp-2">{{ $location->address }}</p>
                    @endif

                    @if ($location->description)
                        <p class="mt-2.5 text-xs leading-relaxed text-faint line-clamp-2">{{ $location->description }}</p>
                    @endif

                    <div class="mt-3.5 flex items-center gap-3 text-[11px] font-mono text-faint">
                        @if ($location->latitude && $location->longitude)
                            <a href="https://www.google.com/maps?q={{ $location->latitude }},{{ $location->longitude }}"
                               target="_blank" rel="noopener noreferrer" class="map-link">
                                <x-admin.icon name="external" class="w-3 h-3"/>
                                {{ $location->latitude }}, {{ $location->longitude }}
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1">
                                <x-admin.icon name="info" class="w-3 h-3"/>
                                tanpa koordinat
                            </span>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-1 border-t border-sage-100 pt-3.5">
                        <a href="{{ route('admin.devices.index', ['location' => $location->id]) }}" class="btn btn-ghost btn-sm">
                            <x-admin.icon name="sensor" class="w-3.5 h-3.5"/>
                            Perangkat
                        </a>
                        @if ($canManage)
                            <span class="flex-1"></span>
                            <a href="{{ route('admin.locations.edit', $location) }}" class="btn btn-ghost btn-icon" title="Ubah lokasi" aria-label="Ubah {{ $location->location_name }}">
                                <x-admin.icon name="pen" class="w-4 h-4"/>
                            </a>
                            @if (!$hasDevices)
                                <form action="{{ route('admin.locations.destroy', $location) }}" method="POST"
                                      data-sam-confirm data-sam-title="Hapus Lokasi"
                                      data-sam-message="Hapus lokasi &quot;{{ $location->location_name }}&quot;? Lokasi tanpa perangkat dapat dihapus dengan aman."
                                      data-sam-confirm-text="Ya, hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-icon !text-severe" title="Hapus lokasi" aria-label="Hapus {{ $location->location_name }}">
                                        <x-admin.icon name="trash" class="w-4 h-4"/>
                                    </button>
                                </form>
                            @else
                                <button type="button" class="btn btn-ghost btn-icon !text-faint cursor-not-allowed" disabled
                                        title="Lokasi masih menampung {{ $deviceCount }} perangkat — tidak dapat dihapus"
                                        aria-label="Lokasi terproteksi">
                                    <x-admin.icon name="lock" class="w-4 h-4"/>
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5">
            {{ $locations->links() }}
        </div>
    @endif

</x-admin.layout>
