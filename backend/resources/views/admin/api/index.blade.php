<x-admin.layout title="Dokumentasi API" subtitle="Rujukan seluruh endpoint SAMIRA bagi pengembang perangkat IoT dan aplikasi frontend.">

    @php
        $methodTone = [
            'GET' => 'badge-ok',
            'POST' => 'badge-warn',
            'PUT' => 'badge-bad',
            'DELETE' => 'badge-severe',
        ];
    @endphp

    <x-admin.page-head title="Dokumentasi API" subtitle="{{ $docs['base_note'] }}">
        <x-slot:actions>
            <button type="button" data-sam-copy="{{ $baseUrl . '/api' }}" class="btn btn-secondary">
                <x-admin.icon name="copy" class="w-4 h-4"/>
                Salin Basis URL
            </button>
        </x-slot:actions>
    </x-admin.page-head>

    {{-- ================= ALUR DATA ================= --}}
    <div class="card mb-5 p-5 sm:p-6 animate-in">
        <div class="flex items-center justify-between">
            <div>
                <p class="label-mono !mb-0">Alur Data SAMIRA</p>
                <p class="mt-1 text-sm text-muted">Perjalanan satu pengukuran dari sensor lapangan hingga tampilan publik.</p>
            </div>
            <span class="badge badge-sage hidden sm:inline-flex">5 tahap</span>
        </div>

        <div class="mt-6 flex flex-col items-stretch gap-2 lg:flex-row lg:items-center">

            @php
                $stages = [
                    ['icon' => 'sensor', 'title' => 'Sensor Lapangan', 'desc' => 'Perangkat IoT mengukur gas, suhu, dan kelembapan secara berkala.'],
                    ['icon' => 'shield-check', 'title' => 'API Gateway', 'desc' => 'Autentikasi Bearer token + validasi payload tiap pengiriman.'],
                    ['icon' => 'database', 'title' => 'Basis Data', 'desc' => 'Pengukuran mentah tersimpan permanen pada tabel sensor_readings.'],
                    ['icon' => 'layers', 'title' => 'Agregat per Jam', 'desc' => 'Tugas terjadwal meringkas data (rata-rata berbobot, min, maks).'],
                    ['icon' => 'code', 'title' => 'Aplikasi Frontend', 'desc' => 'Website publik membaca endpoint GET dan menyajikan visualisasi.'],
                ];
            @endphp

            @foreach ($stages as $index => $stage)
                <div class="flex items-center gap-3 rounded-xl border border-sage-200 bg-white px-4 py-3.5 lg:flex-1
                            {{ $index === 4 ? 'border-leaf-200 bg-leaf-50' : '' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $index === 4 ? 'bg-leaf text-white' : 'bg-sage-100 text-forest' }}">
                        <x-admin.icon :name="$stage['icon']" class="w-5 h-5"/>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink leading-tight">{{ $stage['title'] }}</p>
                        <p class="mt-0.5 hidden text-[11px] leading-snug text-muted lg:block">{{ $stage['desc'] }}</p>
                    </div>
                </div>
                @if ($index < 4)
                    <div class="flex items-center justify-center text-sage-500 rotate-90 lg:rotate-0" aria-hidden="true">
                        <svg class="w-6 h-4" viewBox="0 0 24 16" fill="none">
                            <path d="M0 8h17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-dasharray="5 4" class="animate-flow"/>
                            <path d="m15 3 6 5-6 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-4">

        {{-- ================= DAFTAR ISI + AUTENTIKASI ================= --}}
        <aside class="space-y-5 xl:col-span-1">

            <div class="card p-5 animate-in xl:sticky xl:top-24">
                <p class="label-mono">Daftar Endpoint</p>
                <nav class="mt-3 space-y-1" aria-label="Daftar endpoint">
                    <a href="#autentikasi" class="sidebar-link !text-ink hover:!bg-sage-100 hover:!text-forest rounded-lg !px-2.5 !py-2 block">
                        <x-admin.icon name="key" class="w-4 h-4 shrink-0"/>
                        <span class="text-sm">Autentikasi</span>
                    </a>
                    @foreach ($docs['groups'] as $group)
                        <a href="#{{ $group['anchor'] }}" class="sidebar-link !text-ink hover:!bg-sage-100 hover:!text-forest rounded-lg !px-2.5 !py-2 block">
                            <x-admin.icon name="arrow-right" class="w-4 h-4 shrink-0"/>
                            s<span class="text-sm">{{ $group['title'] }}</span>
                        </a>
                    @endforeach
                </nav>
                <p class="mt-4 border-t border-sage-100 pt-3 text-[11px] leading-relaxed text-faint">
                    {{ collect($docs['groups'])->sum(fn ($g) => count($g['endpoints'])) }} endpoint dokumentasi ·
                    {{ collect($docs['groups'])->flatMap(fn ($g) => $g['endpoints'])->where('method', 'GET')->count() }} publik (GET)
                </p>
            </div>
        </aside>

        {{-- ================= ENDPOINT PER GRUP ================= --}}
        <div class="xl:col-span-3 space-y-8">

            @foreach ($docs['groups'] as $group)
                <section id="{{ $group['anchor'] }}" class="scroll-mt-24">
                    <div class="mb-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <h3 class="font-display text-lg font-bold">{{ $group['title'] }}</h3>
                        <span class="text-xs text-faint">{{ $group['description'] }}</span>
                    </div>

                    <div class="space-y-4">
                        @foreach ($group['endpoints'] as $endpoint)
                            <div class="card overflow-hidden animate-in">

                                {{-- Baris metode + path --}}
                                <div class="flex flex-col gap-2.5 border-b border-sage-100 px-5 py-4 sm:flex-row sm:items-center">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="badge {{ $methodTone[$endpoint['method']] ?? 'badge-neutral' }} font-mono !text-xs w-[64px] justify-center">
                                            {{ $endpoint['method'] }}
                                        </span>
                                        <code class="num text-sm font-semibold text-forest truncate">{{ $endpoint['path'] }}{{ $endpoint['query'] ?? '' }}</code>
                                    </div>
                                    <span class="flex-1"></span>
                                    <div class="flex items-center gap-2">
                                        <span class="badge badge-neutral font-mono !text-[10px]" title="Kode respons sukses">{{ $endpoint['status'] }}</span>
                                        <button type="button" data-sam-copy="{{ $baseUrl . $endpoint['path'] . ($endpoint['query'] ?? '') }}"
                                                class="btn btn-ghost btn-icon" title="Salin path lengkap" aria-label="Salin path">
                                            <x-admin.icon name="copy" class="w-4 h-4"/>
                                        </button>
                                    </div>
                                </div>

                                <div class="px-5 py-4 space-y-4">
                                    <p class="text-sm font-medium text-ink leading-relaxed">{{ $endpoint['summary'] }}</p>

                                    @if ($endpoint['note'] ?? null)
                                        <p class="inline-flex items-start gap-2 rounded-xl bg-sage-50 px-3.5 py-2.5 text-xs leading-relaxed text-muted">
                                            <x-admin.icon name="info" class="w-3.5 h-3.5 mt-0.5 shrink-0 text-leaf"/>
                                            {{ $endpoint['note'] }}
                                        </p>
                                    @endif

                                    @if (!empty($endpoint['params']))
                                        <div>
                                            <p class="label-mono">Parameter Permintaan</p>
                                            <div class="mt-2 overflow-hidden rounded-xl border border-sage-200">
                                                <table class="table !text-xs">
                                                    <thead>
                                                        <tr>
                                                            <th>Parameter</th>
                                                            <th>Tipe &amp; Aturan</th>
                                                            <th>Keterangan</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($endpoint['params'] as $param)
                                                            <tr>
                                                                <td class="num text-leaf-700 !py-2.5 whitespace-nowrap">{{ $param[0] }}</td>
                                                                <td class="!py-2.5 text-muted whitespace-nowrap">{{ $param[1] }}</td>
                                                                <td class="!py-2.5">{{ $param[2] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif

                                    @if (!empty($endpoint['returns']))
                                        <div>
                                            <p class="label-mono">Isi Respons (JSON)</p>
                                            <div class="mt-2 overflow-hidden rounded-xl border border-sage-200">
                                                <table class="table !text-xs">
                                                    <thead>
                                                        <tr>
                                                            <th>Field</th>
                                                            <th>Tipe</th>
                                                            <th>Keterangan</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($endpoint['returns'] as $field)
                                                            <tr>
                                                                <td class="num text-leaf-700 !py-2.5">{{ $field[0] }}</td>
                                                                <td class="!py-2.5 text-muted whitespace-nowrap">{{ $field[1] }}</td>
                                                                <td class="!py-2.5">{{ $field[2] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- Pengantar penutup ringkas --}}
            <div class="card p-5 animate-in">
                <div class="flex items-start gap-3">
                    <x-admin.icon name="check-circle" class="w-5 h-5 shrink-0 text-leaf mt-0.5"/>
                    <p class="text-xs leading-relaxed text-muted">
                        Seluruh respons memakai JSON dengan bentuk dasar <span class="font-mono">{ success, message?, data }</span>.
                        Kesalahan validasi mengembalikan status 422 beserta daftar field bermasalah;
                        perangkat cukup memeriksa kode status untuk mengetahui hasil pengiriman.
                    </p>
                </div>
            </div>
        </div>
    </div>

</x-admin.layout>
