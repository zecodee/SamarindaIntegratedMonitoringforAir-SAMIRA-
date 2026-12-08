<x-admin.layout title="Pengguna Panel" subtitle="Akun-akun yang dapat mengakses panel admin SAMIRA.">

    <x-admin.page-head title="Pengguna Panel" subtitle="Seluruh akun berperan admin dengan akses pengelolaan penuh atas sistem SAMIRA.">
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <x-admin.icon name="plus" class="w-4 h-4"/>
                Pengguna Baru
            </a>
        </x-slot:actions>
    </x-admin.page-head>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="card mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-center animate-in">
        <div class="relative flex-1">
            <x-admin.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-faint"/>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau email…"
                   class="input !pl-10 !py-2 text-sm" aria-label="Cari pengguna">
        </div>
        <button type="submit" class="btn btn-secondary !py-2">
            <x-admin.icon name="filter" class="w-4 h-4"/>
            Terapkan
        </button>
    </form>

    @if ($users->isEmpty())
        <div class="card animate-in">
            <x-admin.empty
                title="{{ $filters['q'] ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna lain' }}"
                description="{{ $filters['q'] ? 'Coba kata kunci lain.' : 'Tambahkan anggota tim untuk berkolaborasi mengelola panel ini.' }}"
                icon="users">
                <x-slot:actions>
                    @if (!$filters['q'])
                        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                            <x-admin.icon name="plus" class="w-4 h-4"/>
                            Tambah Pengguna
                        </a>
                    @endif
                </x-slot:actions>
            </x-admin.empty>
        </div>
    @else
        <div class="card overflow-hidden animate-in">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th class="text-right">Terdaftar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $isSelf = $user->is(auth()->user());
                                $initials = collect(explode(' ', $user->name))
                                    ->filter()
                                    ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                    ->take(2)
                                    ->implode('');
                            @endphp
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3 min-w-[220px]">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-forest text-sage-200 font-display text-xs font-bold">
                                            {{ $initials ?: '?' }}
                                        </span>
                                        <span class="min-w-0 leading-tight">
                                            <span class="block truncate font-medium">
                                                {{ $user->name }}
                                                @if ($isSelf)
                                                    <span class="badge badge-sage !text-[10px] align-middle ml-1">Anda</span>
                                                @endif
                                            </span>
                                            <span class="block truncate text-xs text-faint">{{ $user->email }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="num text-right whitespace-nowrap">{{ $user->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-ghost btn-icon" title="Ubah pengguna" aria-label="Ubah {{ $user->name }}">
                                            <x-admin.icon name="pen" class="w-4 h-4"/>
                                        </a>
                                        @if (!$isSelf)
                                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                                  data-sam-confirm data-sam-title="Hapus Pengguna"
                                                  data-sam-message="Hapus akun {{ $user->name }} ({{ $user->email }})?"
                                                  data-sam-confirm-text="Ya, hapus">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-ghost btn-icon !text-severe" title="Hapus pengguna" aria-label="Hapus {{ $user->name }}">
                                                    <x-admin.icon name="trash" class="w-4 h-4"/>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-sage-100 px-5 py-4">
                {{ $users->links() }}
            </div>
        </div>
    @endif

</x-admin.layout>
