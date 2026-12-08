<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function show(Request $request): View
    {
        return view('pengaturan.warna', [
            'user' => $request->user(),
            'palet' => config('theme_colors.palet'),
            'paletAktif' => $request->user()->paletAktif(),
        ]);
    }

    /** Menyimpan palet pengguna. Dipanggil dari menu pengguna di topbar maupun dari halaman Pengaturan. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'palet' => ['required', Rule::in(array_keys(config('theme_colors.palet')))],
        ]);

        $request->user()->update($data);

        return redirect()->back()->with('status', 'warna-tersimpan');
    }
}
