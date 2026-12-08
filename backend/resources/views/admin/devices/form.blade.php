<x-admin.layout :title="($device ? 'Ubah Perangkat' : 'Perangkat Baru')" subtitle="Pendaftaran sensor lapangan pada jaringan pemantauan SAMIRA.">

    <x-admin.page-head :title="($device ? 'Ubah Perangkat' : 'Daftarkan Perangkat Baru')" :subtitle="($device ? 'Perbarui identitas dan penempatan perangkat ' . $device->device_code . '.' : 'Isi identitas perangkat — token autentikasi akan diterbitkan otomatis setelah disimpan.')">
        <x-slot:actions>
            <a href="{{ route('admin.devices.index') }}" class="btn btn-secondary">
                <x-admin.icon name="arrow-left" class="w-4 h-4"/>
                Kembali
            </a>
        </x-slot:actions>
    </x-admin.page-head>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- Formulir --}}
        <form action="{{ $device ? route('admin.devices.update', $device) : route('admin.devices.store') }}"
              method="POST" data-sam-submitting class="lg:col-span-2 card p-6 sm:p-7 animate-in">
            @csrf
            @if ($device)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div class="sm:col-span-1">
                    <label for="device_code" class="label">Kode Perangkat</label>
                    <input id="device_code" type="text" name="device_code" required
                           value="{{ old('device_code', $device?->device_code) }}"
                           placeholder="SAMARINDA-004" maxlength="50"
                           class="input font-mono uppercase {{ $errors->has('device_code') ? 'input-error' : '' }}">
                    @error('device_code')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @else
                        <p class="hint-text">Huruf, angka, tanda hubung. Unik di seluruh sistem.</p>
                    @enderror
                </div>

                <div class="sm:col-span-1">
                    <label for="device_name" class="label">Nama Perangkat</label>
                    <input id="device_name" type="text" name="device_name" required
                           value="{{ old('device_name', $device?->device_name) }}"
                           placeholder="Stasiun Kampus Gunung Kelua" maxlength="150"
                           class="input {{ $errors->has('device_name') ? 'input-error' : '' }}">
                    @error('device_name')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="location_id" class="label">Lokasi Penempatan</label>
                    <select id="location_id" name="location_id" required class="input {{ $errors->has('location_id') ? 'input-error' : '' }}">
                        <option value="">— pilih lokasi pengujian —</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" {{ (string) old('location_id', $device?->location_id) === (string) $location->id ? 'selected' : '' }}>
                                {{ $location->location_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('location_id')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @else
                        <p class="hint-text">Belum ada lokasi? <a href="{{ route('admin.locations.create') }}" class="link">Tambahkan lokasi baru</a> terlebih dahulu.</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-start gap-3 rounded-xl border border-sage-200 bg-sage-50 px-4 py-3.5">
                        <x-admin.icon name="sensor" class="mt-0.5 w-5 h-5 shrink-0 text-leaf"/>
                        <span class="leading-snug">
                            <span class="block text-sm font-semibold text-ink">Status ditentukan perangkat itu sendiri</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-muted">
                                Perangkat langsung terdaftar dan siap menerima token. Selanjutnya panel menampilkan
                                status <span class="font-semibold text-ink">online</span> saat perangkat menyala dan
                                mengirim data, atau <span class="font-semibold text-ink">offline</span> bila
                                pengiriman berhenti — tidak perlu diatur manual.
                            </span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="mt-7 flex items-center justify-end gap-2 border-t border-sage-100 pt-5">
                <a href="{{ route('admin.devices.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <x-admin.icon name="check" class="w-4 h-4"/>
                    {{ $device ? 'Simpan Perubahan' : 'Daftarkan & Terbitkan Token' }}
                </button>
            </div>
        </form>

        {{-- Panduan samping --}}
        <div class="space-y-5">
            <div class="card p-5 animate-in">
                <p class="label-mono">Alur Autentikasi Perangkat</p>
                <ol class="mt-4 space-y-4">
                    <li class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sage-100 font-mono text-xs font-bold text-forest">1</span>
                        <p class="text-xs leading-relaxed text-muted">Perangkat menyertakan <span class="font-mono text-ink">device_code</span> pada body dan token rahasia pada header <span class="font-mono text-ink">Authorization: Bearer</span>.</p>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sage-100 font-mono text-xs font-bold text-forest">2</span>
                        <p class="text-xs leading-relaxed text-muted">Backend mencocokkan token dengan hash tersimpan — token tak pernah disimpan dalam bentuk asli.</p>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sage-100 font-mono text-xs font-bold text-forest">3</span>
                        <p class="text-xs leading-relaxed text-muted">Data pengukuran divalidasi lalu disimpan ke basis data historis SAMIRA.</p>
                    </li>
                </ol>
                <a href="{{ route('admin.api-docs') }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-leaf-700 hover:text-leaf-600">
                    Lihat dokumentasi endpoint
                    <x-admin.icon name="arrow-right" class="w-3.5 h-3.5"/>
                </a>
            </div>

            <div class="card-dark p-5 animate-in">
                <div class="flex items-center gap-2.5">
                    <x-admin.icon name="shield-check" class="w-4 h-4 text-sage-300"/>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-sage-300">Keamanan Token</p>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-sage-200/80">
                    Token hanya ditampilkan <span class="font-semibold text-white">sekali</span> saat diterbitkan.
                    Simpan di perangkat (mis. NVS/EEPROM) — bila hilang, terbitkan ulang dari halaman detail perangkat.
                </p>
            </div>
        </div>
    </div>

</x-admin.layout>
