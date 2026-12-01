<x-admin.layout title="Profil Saya" subtitle="Identitas akun dan keamanan kata sandi Anda.">

    @php
        $initials = collect(explode(' ', $user->name))
            ->filter()
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->take(2)
            ->implode('');
    @endphp

    <x-admin.page-head title="Profil Saya" subtitle="Perbarui identitas akun dan ganti kata sandi secara berkala."/>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- Identitas --}}
        <div class="lg:col-span-2 space-y-5">

            <div class="flex items-center gap-4 card p-6 animate-in">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-forest font-display text-xl font-bold text-sage-200">
                    {{ $initials ?: '?' }}
                </span>
                <div class="min-w-0">
                    <p class="font-display text-lg font-bold leading-tight truncate">{{ $user->name }}</p>
                    <p class="truncate text-sm text-muted">{{ $user->email }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="badge badge-dark">Admin</span>
                        <span class="text-xs text-faint">bergabung {{ $user->created_at->translatedFormat('d F Y') }}</span>
                    </div>
                </div>
            </div>

            <form action="{{ route('admin.profile.update') }}" method="POST" data-sam-submitting class="card p-6 sm:p-7 animate-in">
                @csrf
                @method('PUT')

                <p class="label-mono">Identitas Akun</p>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="p-name" class="label">Nama Lengkap</label>
                        <input id="p-name" type="text" name="name" required
                               value="{{ old('name', $user->name) }}" maxlength="100"
                               class="input {{ $errors->has('name') ? 'input-error' : '' }}">
                        @error('name')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="p-email" class="label">Alamat Email</label>
                        <input id="p-email" type="email" name="email" required
                               value="{{ old('email', $user->email) }}" maxlength="150"
                               class="input {{ $errors->has('email') ? 'input-error' : '' }}">
                        @error('email')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="btn btn-primary">
                        <x-admin.icon name="check" class="w-4 h-4"/>
                        Simpan Identitas
                    </button>
                </div>
            </form>

            <form action="{{ route('admin.profile.password') }}" method="POST" data-sam-submitting class="card p-6 sm:p-7 animate-in">
                @csrf
                @method('PUT')

                <p class="label-mono">Ganti Kata Sandi</p>
                <p class="mt-1.5 text-xs text-muted">Kata sandi lama diverifikasi terlebih dahulu demi keamanan akun.</p>

                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="cur-pass" class="label">Kata Sandi Saat Ini</label>
                        <input id="cur-pass" type="password" name="current_password" required
                               autocomplete="current-password" placeholder="••••••••"
                               class="input {{ $errors->has('current_password') ? 'input-error' : '' }}">
                        @error('current_password')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="new-pass" class="label">Kata Sandi Baru</label>
                        <input id="new-pass" type="password" name="password" required
                               autocomplete="new-password" placeholder="Minimal 8 karakter"
                               class="input {{ $errors->has('password') ? 'input-error' : '' }}">
                        @error('password')
                            <p class="error-text"><x-admin.icon name="alert" class="w-3.5 h-3.5 mt-0.5 shrink-0"/>{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="conf-pass" class="label">Konfirmasi Baru</label>
                        <input id="conf-pass" type="password" name="password_confirmation" required
                               autocomplete="new-password" placeholder="Ulangi kata sandi baru"
                               class="input">
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="btn btn-forest">
                        <x-admin.icon name="key" class="w-4 h-4"/>
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </div>

        {{-- Info akun --}}
        <div class="space-y-5">
            <div class="card p-5 animate-in">
                <p class="label-mono">Ringkasan Sesi</p>
                <div class="mt-3.5 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Peran</span>
                        <span class="font-medium">Admin (akses penuh)</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Terdaftar sejak</span>
                        <span class="num text-xs">{{ $user->created_at->format('d M Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Diperbarui</span>
                        <span class="num text-xs">{{ $user->updated_at->format('d M Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="card-dark p-5 animate-in">
                <div class="flex items-center gap-2.5">
                    <x-admin.icon name="shield-check" class="w-4 h-4 text-sage-300"/>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-sage-300">Tips Keamanan</p>
                </div>
                <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-sage-200/80">
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1 w-1 rounded-full bg-sage-300 shrink-0"></span>
                        Gunakan kata sandi panjang yang unik — bukan tanggal atau nama.
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1 w-1 rounded-full bg-sage-300 shrink-0"></span>
                        Ganti kata sandi setiap ada indikasi akun tercuri.
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1 w-1 rounded-full bg-sage-300 shrink-0"></span>
                        Sesi login berlaku 2 jam; centang "tetap masuk" hanya di komputer pribadi.
                    </li>
                </ul>
            </div>
        </div>
    </div>

</x-admin.layout>
