<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanLabRequest;
use App\Models\AuditLog;
use App\Models\LabSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Pengaturan lab: data penutup laporan (kepala lab, NIP, kota) dan tujuan tes bawaan. */
class PengaturanLabController extends Controller
{
    public function show(): View
    {
        return view('pengaturan.lab', ['lab' => LabSetting::aktif()]);
    }

    public function update(PengaturanLabRequest $request): RedirectResponse
    {
        $lab = LabSetting::aktif();
        $lama = $lab->exists ? $lab->only(['kepala_lab_nama', 'kepala_lab_nip', 'kota', 'tujuan_tes_bawaan']) : null;

        $lab->fill($request->validated())->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'ubah_pengaturan_lab',
            'tabel' => 'lab_settings',
            'record_id' => $lab->id,
            'data_lama' => $lama,
            'data_baru' => $lab->only(['kepala_lab_nama', 'kepala_lab_nip', 'kota', 'tujuan_tes_bawaan']),
        ]);

        return redirect()->route('pengaturan.lab')->with('status', 'lab-tersimpan');
    }
}
