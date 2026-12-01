<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Daftar akun pengguna panel admin.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::orderBy('name');

        if ($search !== '') {
            $users->where(function ($query) use ($search) {
                $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('admin.users.index', [
            'users' => $users->paginate(12)->withQueryString(),
            'filters' => ['q' => $search],
        ]);
    }

    /**
     * Formulir pengguna baru.
     */
    public function create(): View
    {
        return view('admin.users.form', [
            'user' => null,
        ]);
    }

    /**
     * Simpan pengguna panel baru (selalu dengan peran admin).
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => strtolower($request->validated('email')),
            'role' => User::ROLE_ADMIN,
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->withFlashSuccess("Pengguna {$user->name} berhasil ditambahkan.");
    }

    /**
     * Formulir ubah pengguna.
     */
    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
        ]);
    }

    /**
     * Perbarui pengguna (kata sandi opsional; peran tetap admin).
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->fill([
            'name' => $request->validated('name'),
            'email' => strtolower($request->validated('email')),
            'role' => User::ROLE_ADMIN,
        ]);

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->withFlashSuccess("Pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Hapus pengguna (akun sendiri tidak dapat dihapus).
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->withFlashError('Akun yang sedang digunakan tidak dapat dihapus.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->withFlashSuccess("Pengguna {$name} berhasil dihapus.");
    }
}
