{{-- Data dasbor: kartu pipeline data (keadaan pipeline agregasi).
    Partial bersama untuk region "dashboard-pipeline" (pembaruan tanpa muat ulang). --}}
<div class="card-dark p-5">
    <div class="flex items-center justify-between">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-sage-300">Pipeline Data</p>
        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2 py-1 font-mono text-[10px] text-sage-200">
            <span class="h-1.5 w-1.5 rounded-full bg-leaf animate-blink"></span> LIVE
        </span>
    </div>

    <div class="mt-4 space-y-3 text-sm">
        <div class="flex items-center justify-between border-b border-white/10 pb-2.5">
            <span class="text-sage-200/75">Total pengukuran</span>
            <span class="font-mono font-semibold" data-count="{{ $pipeline['total_readings'] }}">{{ number_format($pipeline['total_readings'], 0, ',', '.') }}</span>
        </div>
        <div class="flex items-center justify-between border-b border-white/10 pb-2.5">
            <span class="text-sage-200/75">Agregat tersimpan</span>
            <span class="font-mono font-semibold" data-count="{{ $pipeline['total_aggregates'] }}">{{ number_format($pipeline['total_aggregates'], 0, ',', '.') }}</span>
        </div>
        <div class="flex items-center justify-between border-b border-white/10 pb-2.5">
            <span class="text-sage-200/75">Agregat terakhir</span>
            <span class="font-mono text-xs">{{ $pipeline['last_aggregate'] ? \Illuminate\Support\Carbon::parse($pipeline['last_aggregate'])->format('d M H.i') : '—' }}</span>
        </div>
        <div class="flex items-center justify-between">
            <span class="text-sage-200/75">Jadwal berikutnya</span>
            <span class="font-mono text-xs text-sage-200">realtime tiap data masuk</span>
        </div>
    </div>

    <p class="mt-4 border-t border-white/10 pt-3 text-[11px] leading-relaxed text-sage-200/60">
        Pembaruan langsung saat data masuk · tersinkron <span data-metric-updated>baru saja</span>
    </p>
</div>
