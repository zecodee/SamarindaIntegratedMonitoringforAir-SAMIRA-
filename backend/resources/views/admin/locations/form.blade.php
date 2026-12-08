<x-admin.layout :title="($location ? 'Ubah Lokasi' : 'Lokasi Baru')" subtitle="Data titik pantau kualitas udara di Kota Samarinda.">

    <x-admin.page-head :title="($location ? 'Ubah Lokasi' : 'Tambahkan Lokasi Baru')" :subtitle="($location ? 'Perbarui informasi titik pantau ' . $location->location_name . '.' : 'Lengkapi identitas titik pantau — perangkat akan ditempatkan pada lokasi ini.')">
        <x-slot:actions>
            <a href="{{ route('admin.locations.index') }}" class="btn btn-secondary">
                <x-admin.icon name="arrow-left" class="w-4 h-4"/>
                Kembali
            </a>
        </x-slot:actions>
    </x-admin.page-head>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <form action="{{ $location ? route('admin.locations.update', $location) : route('admin.locations.store') }}"
              method="POST" data-sam-submitting class="lg:col-span-2 card p-6 sm:p-7 animate-in">
            @csrf
            @if ($location)
                @method('PUT')
            @endif

            <div class="space-y-5">

                <div>
                    <label for="location_name" class="label">Nama Lokasi</label>
                    <input id="location_name" type="text" name="location_name" required
                           value="{{ old('location_name', $location?->location_name) }}"
                           placeholder="Tepian Pandan, Waterfront Kota Samarinda" maxlength="150"
                           class="input {{ $errors->has('location_name') ? 'input-error' : '' }}">
                    @error('location_name')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="address" class="label">Alamat Lengkap</label>
                    <textarea id="address" name="address" rows="2" maxlength="500"
                              placeholder="Jalan, kecamatan, dan penanda kawasan…"
                              class="input resize-none {{ $errors->has('address') ? 'input-error' : '' }}">{{ old('address', $location?->address) }}</textarea>
                    @error('address')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-baseline justify-between gap-3">
                        <label class="label !mb-0">Tentukan Titik di Peta</label>
                        <span class="text-[10px] font-mono uppercase tracking-wider text-faint">
                            {{ $gmapsKey ? 'Google Maps' : 'OpenStreetMap' }}
                        </span>
                    </div>
                    <div class="mt-2" data-sam-map-picker data-gmaps-key="{{ $gmapsKey }}">
                        <div class="map-canvas" data-map-canvas aria-label="Peta pemilih titik lokasi" role="application"></div>
                        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                            <p class="map-hint" data-map-hint>Memuat peta…</p>
                            <button type="button" data-map-fill-address class="btn btn-ghost btn-sm hidden">
                                <x-admin.icon name="pin" class="w-3.5 h-3.5"/>
                                Isi alamat dari titik ini
                            </button>
                        </div>
                    </div>
                    <p class="hint-text mt-2">
                        Klik pada peta (atau geser penanda) — koordinat dan alamat akan terisi otomatis di formulir.
                        Bisa juga diketik manual di bawah.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="latitude" class="label">Garis Lintang (lat)</label>
                        <input id="latitude" type="number" step="any" name="latitude"
                               value="{{ old('latitude', $location?->latitude) }}"
                               placeholder="-0.5015" min="-90" max="90"
                               class="input num {{ $errors->has('latitude') ? 'input-error' : '' }}">
                        @error('latitude')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">Rentang -90 sampai 90. Samarinda ≈ -0.5</p>
                        @enderror
                    </div>
                    <div>
                        <label for="longitude" class="label">Garis Bujur (lng)</label>
                        <input id="longitude" type="number" step="any" name="longitude"
                               value="{{ old('longitude', $location?->longitude) }}"
                               placeholder="117.1472" min="-180" max="180"
                               class="input num {{ $errors->has('longitude') ? 'input-error' : '' }}">
                        @error('longitude')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @else
                            <p class="hint-text">Rentang -180 sampai 180. Samarinda ≈ 117.15</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="label">Deskripsi (opsional)</label>
                    <textarea id="description" name="description" rows="3" maxlength="1000"
                              placeholder="Karakter kawasan — kepadatan lalu lintas, tutupan hijau, fungsi kawasan…"
                              class="input resize-none {{ $errors->has('description') ? 'input-error' : '' }}">{{ old('description', $location?->description) }}</textarea>
                    @error('description')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @else
                        <p class="hint-text">Membantu tim menafsirkan perbedaan bacaan antar lokasi.</p>
                    @enderror
                </div>
            </div>

            <div class="mt-7 flex items-center justify-end gap-2 border-t border-sage-100 pt-5">
                <a href="{{ route('admin.locations.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <x-admin.icon name="check" class="w-4 h-4"/>
                    {{ $location ? 'Simpan Perubahan' : 'Simpan Lokasi' }}
                </button>
            </div>
        </form>

        {{-- Panduan samping --}}
        <div class="space-y-5">
            <div class="card p-5 animate-in">
                <p class="label-mono">Alur Menentukan Titik</p>
                <ol class="mt-4 space-y-3.5 text-xs leading-relaxed text-muted">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-sage-100 font-mono text-[11px] font-bold text-forest">1</span>
                        Telusuri peta hingga menemukan titik pengujian di Kota Samarinda.
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-sage-100 font-mono text-[11px] font-bold text-forest">2</span>
                        Klik titiknya (atau geser penanda) — koordinat dan alamat terisi otomatis ke formulir.
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-sage-100 font-mono text-[11px] font-bold text-forest">3</span>
                        Sesuaikan nama dan deskripsi lokasi, lalu simpan.
                    </li>
                </ol>
                @if (!$gmapsKey)
                    <p class="mt-4 rounded-xl bg-sage-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-muted">
                        Peta memakai OpenStreetMap. Ingin tampilan Google Maps?
                        Isi kunci <span class="font-mono">Google Maps API</span> pada
                        <a href="{{ route('admin.settings.edit') }}" class="link">Pengaturan</a>.
                    </p>
                @endif
            </div>

            <div class="card-dark p-5 animate-in">
                <div class="flex items-center gap-2.5">
                    <x-admin.icon name="pin" class="w-4 h-4 text-sage-300"/>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-sage-300">Titik Pantau Strategis</p>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-sage-200/80">
                    Pilih lokasi yang mewakili variasi kota: kawasan padat lalu lintas,
                    zona hijau, kawasan permukiman, dan tepi Sungai Mahakam —
                    agar perbandingan data antar lokasi bermakna untuk riset.
                </p>
            </div>
        </div>
    </div>

</x-admin.layout>
