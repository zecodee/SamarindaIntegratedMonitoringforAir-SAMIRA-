{{-- Detail perangkat: kanvas grafik tren 24 jam (atau keadaan kosong).
    Partial bersama untuk region "device-chart" — grafik digambar ulang
    oleh app.js hanya bila data agregatnya berubah (hash region berubah). --}}
<div class="relative h-[280px]">
    @if (count($chart['labels']) > 0)
        <canvas data-sam-chart='{{ json_encode($chart) }}' role="img" aria-label="Grafik tren 24 jam perangkat {{ $device->device_code }}"></canvas>
    @else
        <x-admin.empty title="Belum ada data 24 jam" description="Grafik muncul otomatis begitu perangkat mengirim pengukuran." icon="layers"/>
    @endif
</div>
