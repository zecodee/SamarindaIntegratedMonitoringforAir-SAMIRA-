<x-admin.layout :title="($user ? 'Ubah Pengguna' : 'Pengguna Baru')" :subtitle="($user ? 'Perbarui identitas, peran, atau kata sandi ' . $user->name . '.' : 'Tambahkan anggota tim ke panel admin SAMIRA.')">

@php
    $isSelf = $user?->is(auth()->user());
@endphp

<x-admin.page-head :title="($user ? 'Ubah Pengguna' : 'Tambahkan Pengguna Baru')" :subtitle="$isSelf ? 'Perhatian: ini adalah akun Anda sendiri.' : null">
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
                <x-admin.icon name="arrow-left" class="w-4 h-4"/>
                Kembali
            </a>
        </x-slot:actions>
    </x-admin.page-head>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <form action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}"
              method="POST" data-sam-submitting class="lg:col-span-2 card p-6 sm:p-7 animate-in">
            @csrf
            @if ($user)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <label for="name" class="label">Nama Lengkap</label>
                    <input id="name" type="text" name="name" required
                           value="{{ old('name', $user?->name) }}"
                           placeholder="Nama anggota tim" maxlength="100"
                           class="input {{ $errors->has('name') ? 'input-error' : '' }}">
                    @error('name')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="label">Alamat Email</label>
                    <input id="email" type="email" name="email" required
                           value="{{ old('email', $user?->email) }}"
                           placeholder="nama@instansi.ac.id" maxlength="150" autocomplete="off"
                           class="input {{ $errors->has('email') ? 'input-error' : '' }}">
                    @error('email')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-start gap-3 rounded-xl border border-sage-200 bg-sage-50 px-4 py-3.5">
                        <x-admin.icon name="shield-check" class="mt-0.5 w-5 h-5 shrink-0 text-leaf"/>
                        <span class="leading-snug">
                            <span class="block text-sm font-semibold text-ink">Peran: Admin (akses penuh)</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-muted">
                                Seluruh pengguna panel SAMIRA berperan admin — dapat mengelola perangkat, lokasi,
                                data pengukuran, pengguna lain, dan pengaturan sistem.
                            </span>
                        </span>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="password" class="label">Kata Sandi {{ $user ? '(opsional)' : '' }}</label>
                    <div class="relative">
                        <x-admin.icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-faint"/>
                        <input id="password" type="password" name="password" {{ $user ? '' : 'required' }}
                               autocomplete="new-password" placeholder="{{ $user ? 'Biarkan kosong bila tidak diubah' : 'Minimal 8 karakter' }}"
                               class="input pl-11 pr-11 {{ $errors->has('password') ? 'input-error' : '' }}">
                        <button type="button" data-sam-toggle-password="#password" class="absolute right-2 top-1/2 -translate-y-1/2 btn btn-ghost btn-icon" aria-label="Lihat kata sandi">
                            <x-admin.icon name="eye" data-icon-eye class="w-[18px] h-[18px]"/>
                            <x-admin.icon name="eye-off" data-icon-eye-off class="hidden w-[18px] h-[18px]"/>
                        </button>
                    </div>
                    @error('password')
                        <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                    @else
                        <p class="hint-text">Minimal 8 karakter.</p>
                    @enderror
                </div>
            </div>

            <div class="mt-7 flex items-center justify-end gap-2 border-t border-sage-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <x-admin.icon name="check" class="w-4 h-4"/>
                    {{ $user ? 'Simpan Perubahan' : 'Tambahkan Pengguna' }}
                </button>
            </div>
        </form>

        {{-- Panduan keamanan akun --}}
        <div class="space-y-5">
            <div class="card p-5 animate-in">
                <p class="label-mono">Akun yang Percaya Diberikan</p>
                <p class="mt-3 text-xs leading-relaxed text-muted">
                    Setiap pengguna yang ditambahkan memiliki akses penuh ke panel:
                    perangkat IoT beserta token-nya, lokasi pengujian, data pengukuran,
                    hingga pengaturan sistem. Tambahkan hanya anggota tim inti SAMIRA,
                    dan gunakan email instansi agar identitas mudah diverifikasi.
                </p>
            </div>

            <div class="card-dark p-5 animate-in">
                <div class="flex items-center gap-2.5">
                    <x-admin.icon name="lock" class="w-4 h-4 text-sage-300"/>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-sage-300">Praktik Baik</p>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-sage-200/80">
                    Gunakan kata sandi unik per orang, ganti secara berkala, dan
                    hapus akun anggota yang sudah tidak terlibat dalam pengelolaan
                    proyek lewat tombol hapus pada daftar pengguna.
                </p>
            </div>
        </div>
    </div>

</x-admin.layout>
