{{-- Agregat per jam: hasil filter (keadaan kosong ATAU tabel) TANPA form filter.
    Partial bersama untuk region "aggregates-result" — baris ringkasan baru
    muncul otomatis setelah agregasi berjalan (terjadwal tiap jam :00 atau
    lewat tombol "Jalankan Sekarang"), tanpa muat ulang halaman. --}}

@if ($aggregates->isEmpty())
    <div class="card animate-in">
        <x-admin.empty
            title="Belum ada data agregat"
            description="{{ empty(array_filter($filters)) ? 'Agregat terbentuk otomatis setiap jam setelah perangkat mengirim data.' : 'Tidak ada agregat untuk filter ini — coba longgarkan rentang tanggal.' }}"
            icon="layers"/>
    </div>
@else
    <div class="card overflow-hidden animate-in">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Perangkat</th>
                        <th>Gas (min / rata / maks)</th>
                        <th>Suhu (rata)</th>
                        <th>Lembap (rata)</th>
                        <th class="text-right">Sampel</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($aggregates as $row)
                        <tr data-key="a{{ $row->id ?? $loop->index }}">
                            <td class="whitespace-nowrap">
                                <span class="num">{{ \Illuminate\Support\Carbon::parse($row->period_start)->format('d M Y') }}</span>
                                <span class="num block text-xs text-leaf-700">{{ \Illuminate\Support\Carbon::parse($row->period_start)->format('H.00') }}</span>
                            </td>
                            <td class="min-w-[200px]">
                                <p class="truncate text-sm font-medium">{{ $row->device_name }}</p>
                                <p class="truncate text-xs text-faint font-mono">{{ $row->device_code }} · {{ $row->location_name }}</p>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="num">{{ $row->gas_min }}</span>
                                <span class="text-faint"> / </span>
                                <span class="num font-semibold text-leaf-700">{{ number_format((float) $row->gas_avg, 1, ',', '.') }}</span>
                                <span class="text-faint"> / </span>
                                <span class="num">{{ $row->gas_max }}</span>
                            </td>
                            <td class="num">{{ number_format((float) $row->temperature_avg, 1, ',', '.') }} °C</td>
                            <td class="num">{{ number_format((float) $row->humidity_avg, 1, ',', '.') }} %</td>
                            <td class="num text-right">{{ $row->total_readings }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-sage-100 px-5 py-4">
            {{ $aggregates->links() }}
        </div>
    </div>
@endif
