<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSiswaRequest;
use App\Models\ClassRoom;
use App\Models\School;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PesertaController extends Controller
{
    public function index(): View
    {
        return view('peserta.index', [
            'siswa' => Student::with(['school', 'classRoom'])->latest()->paginate(15),
            'sekolah' => School::orderBy('nama')->get(),
            'kelas' => ClassRoom::orderBy('nama')->get(),
        ]);
    }

    public function store(SimpanSiswaRequest $request): RedirectResponse
    {
        Student::create($request->validated());

        return redirect()->route('peserta.index')->with('status', 'siswa-tersimpan');
    }
}
