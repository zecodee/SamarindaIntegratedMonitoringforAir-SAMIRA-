{{-- Agregat per jam: 3 kartu status pipeline.
    Partial bersama untuk region "aggregates-pipeline" — kartu "Sampel Jam
    Berjalan" bertambah otomatis saat data mentah baru masuk. --}}
<div class="mb-5 grid grid-cols-1 gap-4 stagger-children sm:grid-cols-3">
    <div class="card p-4 flex items-center gap-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-leaf-50 text-leaf-600">
            <x-admin.icon name="layers" class="w-5 h-5"/>
        </span>
        <div class="min-w-0">
            <p class="label-mono">Total Ringkasan</p>
            <p class="kpi-value text-xl mt-0.5" data-count="{{ $pipeline['total'] }}">{{ number_format($pipeline['total'], 0, ',', '.') }}</p>
        </div>
    </div>
    <div class="card p-4 flex items-center gap-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sage-100 text-forest">
            <x-admin.icon name="clock" class="w-5 h-5"/>
        </span>
        <div class="min-w-0">
            <p class="label-mono">Periode Terakhir</p>
            <p class="num mt-1.5 font-semibold text-lg text-forest">
                {{ $pipeline['last'] ? \Illuminate\Support\Carbon::parse($pipeline['last'])->format('d M · H.i') : '—' }}
            </p>
        </div>
    </div>
    <div class="card p-4 flex items-center gap-4">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-tan-100 text-tan-700">
            <x-admin.icon name="history" class="w-5 h-5"/>
        </span>
        <div class="min-w-0">
            <p class="label-mono">Sampel Jam Berjalan</p>
            <p class="num mt-1.5 font-semibold text-lg text-forest">{{ number_format($pipeline['raw_pending'], 0, ',', '.') }}</p>
        </div>
    </div>
</div>
