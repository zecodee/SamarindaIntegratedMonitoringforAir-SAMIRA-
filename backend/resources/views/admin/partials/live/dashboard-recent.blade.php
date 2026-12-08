{{-- Data dasbor: isi tabel pengukuran terbaru (tanpa kepala kartu).
    Partial bersama untuk region "dashboard-recent" (pembaruan tanpa muat ulang). --}}
@if ($recentReadings->isEmpty())
    <x-admin.empty title="Belum ada pengukuran" description="Data akan muncul otomatis ketika perangkat IoT mulai mengirim hasil pengukuran." icon="database"/>
@else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Perangkat</th>
                    <th>Gas</th>
                    <th>Suhu</th>
                    <th>Lembap</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentReadings as $reading)
                    <tr data-key="r{{ $reading->id }}">
                        <td class="whitespace-nowrap">
                            <span class="num">{{ $reading->recorded_at->timezone(config('app.timezone'))->format('H.i') }}</span>
                            <span class="ml-1.5 text-xs text-faint" data-rel-time="{{ $reading->recorded_at->format('Y-m-d H:i:s') }}"></span>
                        </td>
                        <td class="min-w-0">
                            <p class="truncate font-medium">{{ $reading->device->device_name }}</p>
                            <p class="text-xs text-faint font-mono">{{ $reading->device->device_code }} · {{ $reading->device->location->location_name }}</p>
                        </td>
                        <td>
                            <x-admin.gas-badge :value="$reading->gas_value"/>
                        </td>
                        <td class="num">{{ number_format((float) $reading->temperature, 1, ',', '.') }} °C</td>
                        <td class="num">{{ number_format((float) $reading->humidity, 1, ',', '.') }} %</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
