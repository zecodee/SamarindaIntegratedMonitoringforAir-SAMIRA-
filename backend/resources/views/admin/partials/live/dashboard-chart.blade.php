{{-- Data KPI dasbor: kanvas grafik tren (atau keadaan kosong).
    Partial bersama untuk region "dashboard-chart" — grafik digambar ulang
    oleh app.js hanya bila data agregatnya berubah (hash region berubah). --}}
<div class="relative h-[300px] sm:h-[340px]">
    @if (count($chart['labels']) > 0)
        <canvas data-sam-chart='{{ json_encode($chart) }}' aria-label="Grafik tren pengukuran" role="img"></canvas>
    @else
        <x-admin.empty title="Belum ada data" description="Grafik muncul otomatis begitu perangkat mengirim pengukuran." icon="layers"/>
    @endif
</div>
