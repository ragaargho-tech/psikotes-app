<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanProjekRequest;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Projek per institusi (panel PRJ di halaman Institusi). */
class ProjekController extends Controller
{
    public function store(SimpanProjekRequest $request, School $school): RedirectResponse
    {
        $projek = $school->projects()->create($this->data($request));

        $this->catat($request, 'tambah_projek', $projek, null, $projek->only(['nama', 'alat_tes']));

        return redirect()->route('institusi.index', ['sekolah' => $school->id])->with('status', 'projek-tersimpan');
    }

    public function update(SimpanProjekRequest $request, Project $project): RedirectResponse
    {
        $lama = $project->only(['nama', 'alat_tes']);
        $project->update($this->data($request));

        $this->catat($request, 'ubah_projek', $project, $lama, $project->only(['nama', 'alat_tes']));

        return redirect()->route('institusi.index', ['sekolah' => $project->school_id])->with('status', 'projek-diubah');
    }

    /** Projek yang masih dipakai siswa tidak dihapus, supaya alat tes siswa tidak hilang tanpa sengaja. */
    public function destroy(Request $request, Project $project): RedirectResponse
    {
        $jumlahSiswa = $project->students()->count();
        $sekolah = $project->school_id;

        if ($jumlahSiswa > 0) {
            return redirect()->route('institusi.index', ['sekolah' => $sekolah])->withErrors([
                'hapus' => "Projek \"{$project->nama}\" tidak bisa dihapus karena masih dipakai {$jumlahSiswa} siswa. Pindahkan siswanya lebih dulu.",
            ]);
        }

        $lama = $project->only(['nama', 'alat_tes']);
        $project->delete();

        $this->catat($request, 'hapus_projek', $project, $lama, null);

        return redirect()->route('institusi.index', ['sekolah' => $sekolah])->with('status', 'projek-dihapus');
    }

    /** @return array{nama: string, alat_tes: array<int, string>} */
    private function data(SimpanProjekRequest $request): array
    {
        return [
            'nama' => $request->validated('nama'),
            'alat_tes' => array_values(array_unique($request->validated('alat_tes'))),
        ];
    }

    private function catat(Request $request, string $aksi, Project $projek, ?array $lama, ?array $baru): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => $aksi,
            'tabel' => 'projects',
            'record_id' => $projek->id,
            'data_lama' => $lama,
            'data_baru' => $baru,
        ]);
    }
}
