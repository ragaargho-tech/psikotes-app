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
            'aksen' => config('theme_colors.accent'),
            'sidebar' => config('theme_colors.sidebar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'warna_aksen' => ['required', Rule::in(array_keys(config('theme_colors.accent')))],
            'warna_sidebar' => ['required', Rule::in(array_keys(config('theme_colors.sidebar')))],
        ]);

        $request->user()->update($data);

        return redirect()->route('pengaturan.warna')->with('status', 'warna-tersimpan');
    }
}
