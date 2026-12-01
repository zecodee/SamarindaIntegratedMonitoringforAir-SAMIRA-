{{-- Detail perangkat: kartu riwayat pengukuran terbaru.
    Partial bersama untuk region "device-recent" (pembaruan tanpa muat ulang). --}}
<div class="card mt-5 overflow-hidden animate-in">
    <div class="flex items-center justify-between border-b border-sage-100 px-5 py-4">
        <p class="label-mono !mb-0">Riwayat Terbaru</p>
        <a href="{{ route('admin.readings.index', ['device_code' => $device->device_code]) }}" class="btn btn-ghost btn-sm">
            Semua data perangkat
            <x-admin.icon name="arrow-right" class="w-3.5 h-3.5"/>
        </a>
    </div>
    @if ($recentReadings->isEmpty())
        <x-admin.empty title="Belum ada pengukuran" description="Riwayat akan muncul ketika perangkat mulai mengirim data." icon="history"/>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Gas</th>
                        <th>Suhu</th>
                        <th>Lembap</th>
                        <th>Kategori</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentReadings as $reading)
                        <tr data-key="r{{ $reading->id }}">
                            <td class="whitespace-nowrap num">{{ $reading->recorded_at->format('d M · H.i.s') }}</td>
                            <td class="num">{{ $reading->gas_value }}</td>
                            <td class="num">{{ number_format((float) $reading->temperature, 1, ',', '.') }} °C</td>
                            <td class="num">{{ number_format((float) $reading->humidity, 1, ',', '.') }} %</td>
                            <td><x-admin.gas-badge :value="$reading->gas_value"/></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
