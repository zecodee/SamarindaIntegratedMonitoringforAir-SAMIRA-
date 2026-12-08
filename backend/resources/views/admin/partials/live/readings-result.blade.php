{{-- Data pengukuran: hasil filter (ringkasan + tabel + aksi) TANPA form filter.
    Partial bersama: dirender saat muat halaman DAN oleh LiveController sebagai
    region "readings-result" — baris baru muncul otomatis saat perangkat
    mengirim data, tanpa muat ulang halaman, dengan filter tetap dipertahankan. --}}

{{-- Mandiri: variabel ini didefinisikan di sini agar partial dapat dirender
     baik oleh view induk maupun langsung oleh LiveController. --}}
@inject('airQuality', 'App\Services\AirQualityService')
@php $canManage = auth()->user()?->canManageAdmin() ?? false; @endphp

{{-- Ringkasan hasil halaman --}}
@if (!empty($summary))
    <div class="mb-5 grid grid-cols-2 gap-3 stagger-children sm:grid-cols-5">
        <div class="card px-4 py-3">
            <p class="label-mono">Data Halaman Ini</p>
            <p class="num mt-1 text-lg font-semibold text-forest">{{ $summary['count'] }}</p>
        </div>
        <div class="card px-4 py-3">
            <p class="label-mono">Rata-rata Gas</p>
            <p class="num mt-1 text-lg font-semibold text-forest">{{ number_format($summary['gas_avg'], 1, ',', '.') }}</p>
        </div>
        <div class="card px-4 py-3">
            <p class="label-mono">Ekstrem Gas</p>
            <p class="num mt-1 text-lg font-semibold text-forest">{{ $summary['gas_min'] }} – {{ $summary['gas_max'] }}</p>
        </div>
        <div class="card px-4 py-3">
            <p class="label-mono">Rata-rata Suhu</p>
            <p class="num mt-1 text-lg font-semibold text-forest">{{ number_format($summary['temp_avg'], 1, ',', '.') }} °C</p>
        </div>
        <div class="card px-4 py-3">
            <p class="label-mono">Rata-rata Lembap</p>
            <p class="num mt-1 text-lg font-semibold text-forest">{{ number_format($summary['humidity_avg'], 1, ',', '.') }} %</p>
        </div>
    </div>
@endif

@if ($readings->isEmpty())
    <div class="card animate-in">
        <x-admin.empty
            title="Tidak ada data pengukuran"
            description="{{ empty(array_filter($filters)) ? 'Data akan muncul otomatis ketika perangkat mulai mengirim hasil pengukuran.' : 'Tidak ada hasil untuk kombinasi filter ini — coba longgarkan rentang atau kata kunci.' }}"
            icon="database"/>
    </div>
@else

    <form id="sam-readings-bulk" action="{{ route('admin.readings.bulk-destroy') }}" method="POST"
          data-sam-confirm data-sam-title="Hapus Data Terpilih"
          data-sam-message="Hapus seluruh baris data yang dipilih? Tindakan ini permanen dan tidak dapat dibatalkan."
          data-sam-confirm-text="Ya, hapus seluruhnya"
          class="card overflow-hidden animate-in">
        @csrf
        @method('DELETE')

        {{-- Bar aksi massal --}}
        <div class="flex flex-col gap-3 border-b border-sage-100 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-muted select-none">
                <input type="checkbox" data-sam-select-all class="checkbox" aria-label="Pilih semua baris halaman ini">
                <span>Pilih semua</span>
                <span data-sam-selected-count class="badge badge-sage hidden">0 dipilih</span>
            </label>

            <div class="flex items-center gap-2">
                <span class="text-xs text-faint hidden sm:inline">tampilkan</span>
                <form method="GET" action="{{ route('admin.readings.index') }}" data-sam-autosubmit class="flex items-center gap-2">
                    @foreach ($filters as $key => $value)
                        @if ($key !== 'per_page')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <select name="per_page" class="input !w-auto !py-1.5 text-xs" aria-label="Baris per halaman">
                        @foreach ([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}" {{ (int) ($filters['per_page'] ?? 25) === $size ? 'selected' : '' }}>{{ $size }}</option>
                        @endforeach
                    </select>
                </form>
                <span class="text-xs text-faint hidden sm:inline">baris</span>
                @if ($canManage)
                    <button type="submit" class="btn btn-danger btn-sm" data-sam-bulk-actions hidden>
                        <x-admin.icon name="trash" class="w-3.5 h-3.5"/>
                        Hapus Terpilih
                    </button>
                @endif
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        @if ($canManage)
                            <th class="w-10"></th>
                        @endif
                        <th>Waktu Pengukuran</th>
                        <th>Perangkat &amp; Lokasi</th>
                        <th>Gas</th>
                        <th>Suhu</th>
                        <th>Lembap</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($readings as $reading)
                        @php
                            $category = $airQuality->categorize($reading->gas_value);
                        @endphp
                        <tr data-key="r{{ $reading->id }}">
                            @if ($canManage)
                                <td>
                                    <input type="checkbox" name="ids[]" value="{{ $reading->id }}" class="checkbox" data-sam-row-check aria-label="Pilih data {{ $reading->recorded_at->format('d M H.i') }}">
                                </td>
                            @endif
                            <td class="whitespace-nowrap">
                                <span class="num">{{ $reading->recorded_at->format('d M · H.i.s') }}</span>
                                <span class="block text-[11px] text-faint" data-rel-time="{{ $reading->recorded_at->format('Y-m-d H:i:s') }}">{{ $reading->recorded_at->diffForHumans() }}</span>
                            </td>
                            <td class="min-w-[210px]">
                                <p class="truncate text-sm font-medium">{{ $reading->device->device_name }}</p>
                                <p class="truncate text-xs text-faint">{{ $reading->device->location->location_name }}</p>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="num font-semibold">{{ $reading->gas_value }}</span>
                                <span class="ml-2 badge {{ $category['tone'] }}">{{ $category['label'] }}</span>
                            </td>
                            <td class="num">{{ number_format((float) $reading->temperature, 1, ',', '.') }} °C</td>
                            <td class="num">{{ number_format((float) $reading->humidity, 1, ',', '.') }} %</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-sam-reading-detail
                                            data-device-name="{{ $reading->device->device_name }}"
                                            data-device-code="{{ $reading->device->device_code }}"
                                            data-location="{{ $reading->device->location->location_name }}"
                                            data-gas-value="{{ $reading->gas_value }}"
                                            data-temperature="{{ number_format((float) $reading->temperature, 1, ',', '.') }} °C"
                                            data-humidity="{{ number_format((float) $reading->humidity, 1, ',', '.') }} %"
                                            data-recorded-at="{{ $reading->recorded_at->format('d F Y · H.i.s') }}"
                                            data-category-label="{{ $category['label'] }}"
                                            data-category-tone="{{ $category['tone'] }}"
                                            class="btn btn-ghost btn-icon" title="Detail data" aria-label="Detail data {{ $reading->id }}">
                                        <x-admin.icon name="eye" class="w-4 h-4"/>
                                    </button>
                                    @if ($canManage)
                                        <button type="submit"
                                                form="sam-single-{{ $reading->id }}"
                                                class="btn btn-ghost btn-icon !text-severe" title="Hapus data" aria-label="Hapus data {{ $reading->id }}">
                                            <x-admin.icon name="trash" class="w-4 h-4"/>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-sage-100 px-5 py-4">
            {{ $readings->links() }}
        </div>
    </form>

    {{-- Form hapus tunggal (terpisah agar tak tercampur bulk) --}}
    @if ($canManage)
        @foreach ($readings as $reading)
            <form id="sam-single-{{ $reading->id }}" action="{{ route('admin.readings.destroy', $reading) }}" method="POST"
                  data-sam-confirm data-sam-title="Hapus Satu Data"
                  data-sam-message="Hapus pengukuran {{ $reading->recorded_at->format('d M Y H.i.s') }}? Tindakan ini permanen."
                  data-sam-confirm-text="Ya, hapus" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif
@endif
