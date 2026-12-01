<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordRequest;
use App\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Halaman profil: identitas akun dan penggantian kata sandi.
     */
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Perbarui identitas (nama, email).
     */
    public function update(ProfileRequest $request): RedirectResponse
    {
        $request->user()->update([
            'name' => $request->validated('name'),
            'email' => strtolower($request->validated('email')),
        ]);

        return back()->withFlashSuccess('Profil berhasil diperbarui.');
    }

    /**
     * Ganti kata sandi (kata sandi lama diverifikasi).
     */
    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return back()->withFlashSuccess('Kata sandi berhasil diganti.');
    }
}
