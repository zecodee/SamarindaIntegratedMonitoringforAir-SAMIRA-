<x-admin.layout title="Agregat per Jam" subtitle="Ringkasan pengukuran per jam — sumber data grafik jangka menengah dan panjang.">

    @php $canManage = auth()->user()->canManageAdmin(); @endphp

    {{-- Mode data langsung: engine app.js memanggil /admin/live/aggregates
         membawa parameter filter halaman ini — kartu "Data Menunggu Agregasi"
         bertambah saat data mentah masuk dan tabel bertambah setelah
         agregasi berjalan (terjadwal / tombol "Jalankan Sekarang"). --}}
    <div data-sam-live="{{ route('admin.live.page', 'aggregates') }}" data-sam-live-version="{{ $liveVersion }}" data-sam-live-interval="4000">

        <x-admin.page-head title="Agregat per Jam" subtitle="Data mentah diringkas per jam (rata-rata, minimum, maksimum) dan diperbarui otomatis setiap data masuk; tugas terjadwal jam :00 menjadi pengaman.">
            <x-slot:actions>
                @if ($canManage)
                    <form action="{{ route('admin.aggregates.run') }}" method="POST" data-sam-submitting
                          data-sam-confirm data-sam-title="Jalankan Agregasi"
                          data-sam-message="Proses seluruh jam yang belum teragregasi sekarang juga? Pada data besar proses ini dapat memakan waktu beberapa saat."
                          data-sam-danger="false" data-sam-confirm-text="Ya, jalankan">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <x-admin.icon name="zap" class="w-4 h-4"/>
                            Jalankan Sekarang
                        </button>
                    </form>
                @endif
            </x-slot:actions>
        </x-admin.page-head>

        {{-- Status pipeline: region diperbarui saat data mentah masuk --}}
        <div data-sam-live-region="aggregates-pipeline">
            @include('admin.partials.live.aggregates-pipeline')
        </div>

        {{-- Filter (statis — dikirim ulang sebagai query saat memuat halaman) --}}
        <form method="GET" action="{{ route('admin.aggregates.index') }}" class="card mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-end animate-in">
            <div class="flex-1">
                <label for="ag-device" class="label">Perangkat</label>
                <select id="ag-device" name="device_code" class="input !py-2 text-sm">
                    <option value="">Semua perangkat</option>
                    @foreach ($deviceOptions as $device)
                        <option value="{{ $device->device_code }}" {{ ($filters['device_code'] ?? '') === $device->device_code ? 'selected' : '' }}>
                            {{ $device->device_code }} — {{ $device->device_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ag-start" class="label">Dari Tanggal</label>
                <input id="ag-start" type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="input num !py-2 text-sm">
            </div>
            <div>
                <label for="ag-end" class="label">Sampai Tanggal</label>
                <input id="ag-end" type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="input num !py-2 text-sm">
            </div>
            <button type="submit" class="btn btn-secondary !py-2">
                <x-admin.icon name="filter" class="w-4 h-4"/>
                Terapkan
            </button>
        </form>

        {{-- Hasil filter: region diperbarui saat agregasi berjalan --}}
        <div data-sam-live-region="aggregates-result">
            @include('admin.partials.live.aggregates-result')
        </div>
    </div>

</x-admin.layout>
