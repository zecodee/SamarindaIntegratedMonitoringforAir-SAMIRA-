{{-- Data perangkat: hasil filter (keadaan kosong ATAU tabel) TANPA form filter.
    Partial bersama: dirender saat muat halaman DAN oleh LiveController sebagai
    region "devices-result" — status online/offline, kirim terakhir, dan jumlah
    data diperbarui otomatis tanpa muat ulang halaman. --}}

@if ($devices->isEmpty())
    <div class="card animate-in">
        <x-admin.empty
            title="{{ $filters['q'] || $filters['location'] || $filters['status'] ? 'Tidak ada perangkat yang cocok' : 'Belum ada perangkat terdaftar' }}"
            description="{{ $filters['q'] || $filters['location'] || $filters['status'] ? 'Coba ubah kata kunci atau kosongkan filter.' : 'Daftarkan perangkat IoT pertama untuk mulai menerima data pengukuran kualitas udara.' }}"
            icon="sensor">
            <x-slot:actions>
                @if (auth()->user()->canManageAdmin() && !($filters['q'] || $filters['location'] || $filters['status']))
                    <a href="{{ route('admin.devices.create') }}" class="btn btn-primary">
                        <x-admin.icon name="plus" class="w-4 h-4"/>
                        Daftarkan Perangkat
                    </a>
                @endif
            </x-slot:actions>
        </x-admin.empty>
    </div>
@else
    <div class="card overflow-hidden animate-in">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Perangkat</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Terakhir Kirim</th>
                        <th class="text-right">Total Data</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($devices as $device)
                        @php
                            $last = $device->sensorReadings->first();
                            $online = $last && $last->recorded_at->greaterThanOrEqualTo(now()->subMinutes($offlineMinutes));
                        @endphp
                        <tr data-key="d{{ $device->id }}">
                            <td class="min-w-[200px]">
                                <a href="{{ route('admin.devices.show', $device) }}" class="group flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $online ? 'bg-leaf-50 text-leaf-600' : 'bg-tan-100 text-tan-700' }}">
                                        <x-admin.icon name="sensor" class="w-4.5 h-4.5 w-[18px] h-[18px]"/>
                                    </span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block truncate font-medium group-hover:text-leaf-700 transition-colors">{{ $device->device_name }}</span>
                                        <span class="block font-mono text-xs text-faint">{{ $device->device_code }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="max-w-[220px]">
                                <p class="truncate text-sm">{{ $device->location->location_name }}</p>
                            </td>
                            <td>
                                <span class="inline-flex items-center gap-1.5 align-middle text-xs font-semibold {{ $online ? 'text-leaf-700' : 'text-faint' }}">
                                    <span class="dot {{ $online ? 'dot-online' : 'dot-offline' }}"></span>
                                    {{ $online ? 'Online' : 'Offline' }}
                                </span>
                                <span class="block text-[11px] text-faint">otomatis dari kiriman data</span>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($last)
                                    <span class="text-sm">{{ $last->recorded_at->format('d M H.i') }}</span>
                                    <span class="block text-xs text-faint" data-rel-time="{{ $last->recorded_at->format('Y-m-d H:i:s') }}">{{ $last->recorded_at->diffForHumans() }}</span>
                                @else
                                    <span class="text-faint text-sm">belum ada data</span>
                                @endif
                            </td>
                            <td class="num text-right">{{ number_format($device->sensor_readings_count, 0, ',', '.') }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.devices.show', $device) }}" class="btn btn-ghost btn-icon" title="Detail perangkat" aria-label="Detail {{ $device->device_code }}">
                                        <x-admin.icon name="eye" class="w-4 h-4"/>
                                    </a>
                                    @if (auth()->user()->canManageAdmin())
                                        <a href="{{ route('admin.devices.edit', $device) }}" class="btn btn-ghost btn-icon" title="Ubah perangkat" aria-label="Ubah {{ $device->device_code }}">
                                            <x-admin.icon name="pen" class="w-4 h-4"/>
                                        </a>
                                        <form action="{{ route('admin.devices.token', $device) }}" method="POST"
                                              data-sam-confirm data-sam-title="Terbitkan Ulang Token"
                                              data-sam-message="Token lama perangkat {{ $device->device_code }} akan langsung hangus dan perangkat harus memuat token baru. Lanjutkan?"
                                              data-sam-confirm-text="Terbitkan token baru">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-icon !text-tan-700" title="Terbitkan ulang token" aria-label="Token {{ $device->device_code }}">
                                                <x-admin.icon name="key" class="w-4 h-4"/>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.devices.destroy', $device) }}" method="POST"
                                              data-sam-confirm data-sam-title="Hapus Perangkat"
                                              data-sam-message="Hapus perangkat {{ $device->device_code }}? Perangkat dengan data pengukuran tidak dapat dihapus."
                                              data-sam-confirm-text="Ya, hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-icon !text-severe" title="Hapus perangkat" aria-label="Hapus {{ $device->device_code }}">
                                                <x-admin.icon name="trash" class="w-4 h-4"/>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-sage-100 px-5 py-4">
            {{ $devices->links() }}
        </div>
    </div>
@endif
