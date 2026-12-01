<x-admin.layout title="Pengaturan Sistem" subtitle="Kalibrasi ambang kategori gas, batas waktu offline, dan identitas instansi.">

    <x-admin.page-head title="Pengaturan Sistem" subtitle="Nilai di sini langsung dipakai panel admin dan pengaturan berlaku seketika setelah disimpan."/>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <form action="{{ route('admin.settings.update') }}" method="POST" data-sam-submitting class="lg:col-span-2 space-y-5 animate-in">
            @csrf
            @method('PUT')

            {{-- Ambang kategori gas --}}
            <div class="card p-6 sm:p-7">
                <p class="label-mono">Ambang Kategori Kualitas Udara</p>
                <p class="mt-1.5 text-xs leading-relaxed text-muted">
                    Nilai gas mentah (raw) dibandingkan tiga ambang ini untuk menentukan kategori.
                    Kalibrasi sesuai karakter sensor Anda — mis. MQ-135 hasil kalibrasi berbeda tiap unit.
                </p>

                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="gas_moderate" class="label !text-leaf-700">Batas Sedang</label>
                        <input id="gas_moderate" type="number" name="gas_moderate" min="0" max="65534" step="1" required
                               value="{{ old('gas_moderate', $settings['gas_moderate']) }}"
                               class="input num {{ $errors->has('gas_moderate') ? 'input-error' : '' }}">
                        @error('gas_moderate')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">≤ ambang ini = kategori <span class="font-semibold text-leaf-700">Baik</span></p>
                        @enderror
                    </div>
                    <div>
                        <label for="gas_unhealthy" class="label !text-[#8a5f1d]">Batas Tidak Sehat</label>
                        <input id="gas_unhealthy" type="number" name="gas_unhealthy" min="1" max="65535" step="1" required
                               value="{{ old('gas_unhealthy', $settings['gas_unhealthy']) }}"
                               class="input num {{ $errors->has('gas_unhealthy') ? 'input-error' : '' }}">
                        @error('gas_unhealthy')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">≤ ambang ini = kategori <span class="font-semibold text-[#8a5f1d]">Sedang</span></p>
                        @enderror
                    </div>
                    <div>
                        <label for="gas_dangerous" class="label !text-severe">Batas Berbahaya</label>
                        <input id="gas_dangerous" type="number" name="gas_dangerous" min="2" max="65535" step="1" required
                               value="{{ old('gas_dangerous', $settings['gas_dangerous']) }}"
                               class="input num {{ $errors->has('gas_dangerous') ? 'input-error' : '' }}">
                        @error('gas_dangerous')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">≤ ambang ini = <span class="font-semibold text-[#93431f]">Tidak Sehat</span>, di atasnya <span class="font-semibold text-severe">Berbahaya</span></p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Batas offline + instansi --}}
            <div class="card p-6 sm:p-7">
                <p class="label-mono">Operasional Panel</p>

                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="offline_minutes" class="label">Batas Waktu Offline (menit)</label>
                        <input id="offline_minutes" type="number" name="offline_minutes" min="1" max="1440" step="1" required
                               value="{{ old('offline_minutes', $settings['offline_minutes']) }}"
                               class="input num {{ $errors->has('offline_minutes') ? 'input-error' : '' }}">
                        @error('offline_minutes')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">Perangkat dianggap offline setelah tidak mengirim data selama nilai ini. Dipakai oleh indikator status di panel admin.</p>
                        @enderror
                    </div>
                    <div>
                        <label for="institute" class="label">Nama Instansi / Tim</label>
                        <input id="institute" type="text" name="institute" maxlength="150" required
                               value="{{ old('institute', $settings['institute']) }}"
                               placeholder="Tim Riset SAMIRA"
                               class="input {{ $errors->has('institute') ? 'input-error' : '' }}">
                        @error('institute')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">Ditampilkan pada sidebar dan halaman masuk.</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Peta pemilih titik lokasi --}}
            <div class="card p-6 sm:p-7">
                <p class="label-mono">Peta Pemilih Titik Lokasi</p>
                <p class="mt-1.5 text-xs leading-relaxed text-muted">
                    Formulir lokasi memakai peta interaktif untuk menentukan titik pengujian.
                    Bila kunci Google Maps diisi, peta memakai Google Maps; bila kosong,
                    otomatis memakai OpenStreetMap (tanpa kunci).
                </p>

                <div class="mt-5 max-w-xl">
                    <label for="google_maps_api_key" class="label">Kunci Google Maps API (opsional)</label>
                    <div class="relative">
                        <x-admin.icon name="pin" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-faint"/>
                        <input id="google_maps_api_key" type="password" name="google_maps_api_key" maxlength="255" autocomplete="off"
                               value="{{ old('google_maps_api_key', $settings['google_maps_api_key']) }}"
                               placeholder="AIza…"
                               class="input pl-11 pr-11 font-mono !text-xs {{ $errors->has('google_maps_api_key') ? 'input-error' : '' }}">
                        <button type="button" data-sam-toggle-password="#google_maps_api_key" class="absolute right-2 top-1/2 -translate-y-1/2 btn btn-ghost btn-icon" aria-label="Lihat kunci">
                            <x-admin.icon name="eye" data-icon-eye class="w-[18px] h-[18px]"/>
                            <x-admin.icon name="eye-off" data-icon-eye-off class="hidden w-[18px] h-[18px]"/>
                        </button>
                    </div>
                    @error('google_maps_api_key')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @else
                        <p class="hint-text">
                            Aktifkan "Maps JavaScript API" + "Geocoding API" di Google Cloud Console, lalu tempel kuncinya di sini.
                            Kosong = OpenStreetMap.
                        </p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <x-admin.icon name="check" class="w-4 h-4"/>
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        {{-- Pratinjau + penjelasan --}}
        <div class="space-y-5 animate-in">

            <div class="card p-5">
                <p class="label-mono !mb-0">Pratinjau Skala Kategori</p>
                <p class="mt-1 text-xs text-faint">Berubah langsung saat nilai diubah.</p>

                <div data-sam-gauge-preview class="mt-4">
                    <div class="flex h-3.5 w-full overflow-hidden rounded-full bg-sage-100">
                        <div data-sam-seg="moderate" style="width: 20%; background-color: #3e8e7e; transition: width .3s ease"></div>
                        <div data-sam-seg="unhealthy" style="width: 40%; background-color: #c28b3c; transition: width .3s ease"></div>
                        <div data-sam-seg="dangerous" style="width: 20%; background-color: #c05b2e; transition: width .3s ease"></div>
                        <div style="flex: 1; background-color: #a93524"></div>
                    </div>
                    <div class="mt-2.5 flex justify-between font-mono text-[10px] text-faint">
                        <span>0</span>
                        <span data-sam-scale="moderate">{{ $settings['gas_moderate'] }}</span>
                        <span data-sam-scale="unhealthy">{{ $settings['gas_unhealthy'] }}</span>
                        <span data-sam-scale="dangerous">{{ $settings['gas_dangerous'] }}</span>
                    </div>

                    <div data-sam-order-warn class="hidden mt-4 flex items-start gap-2 rounded-xl bg-warn-soft px-3.5 py-2.5">
                        <x-admin.icon name="alert" class="w-4 h-4 mt-0.5 text-warn shrink-0"/>
                        <p class="text-xs leading-relaxed text-[#8a5f1d]">
                            Ambang harus urut naik: Batas Sedang &lt; Batas Tidak Sehat &lt; Batas Berbahaya.
                        </p>
                    </div>

                    <div class="mt-4 space-y-2 text-xs">
                        <p class="flex items-center gap-2"><span class="badge-dot !bg-[#3e8e7e]"></span>Baik · 0 hingga batas Sedang</p>
                        <p class="flex items-center gap-2"><span class="badge-dot !bg-[#c28b3c]"></span>Sedang · antara batas Sedang dan Tidak Sehat</p>
                        <p class="flex items-center gap-2"><span class="badge-dot !bg-[#c05b2e]"></span>Tidak Sehat · antara batas Tidak Sehat dan Berbahaya</p>
                        <p class="flex items-center gap-2"><span class="badge-dot !bg-[#a93524]"></span>Berbahaya · di atas batas Berbahaya</p>
                    </div>
                </div>
            </div>

            <div class="card p-5">
                <p class="label-mono">Tentang Nilai Gas Mentah</p>
                <p class="mt-2.5 text-xs leading-relaxed text-muted">
                    Sensor gas umum (mis. MQ-135) mengirimkan nilai ADC mentah 0–65535,
                    bukan satuan polutan standar. Karena itu klasifikasi SAMIRA
                    sengaja <span class="font-semibold text-ink">dikalibrasi manual</span>:
                    lakukan pengukuran acuan di lokasi bersih, catat nilainya, lalu
                    tetapkan ambang proporsional terhadap rentang sensor Anda.
                </p>
            </div>

            <div class="card-dark p-5">
                <div class="flex items-center gap-2.5">
                    <x-admin.icon name="info" class="w-4 h-4 text-sage-300"/>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-sage-300">Catatan Endpoint</p>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-sage-200/80">
                    Endpoint publik <span class="font-mono">/api/system/status</span> memakai
                    batas offline tetas 3 menit (tidak membaca pengaturan ini) — panel admin
                    memakai nilai yang Anda atur di sini.
                </p>
            </div>
        </div>
    </div>

</x-admin.layout>
