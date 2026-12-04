<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanRuangTesRequest;
use App\Models\AuditLog;
use App\Models\TestRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengaturan - Ruang Tes: daftar ruang yang dipilih saat mengatur sesi tes siswa. */
class RuangTesController extends Controller
{
    public function index(Request $request): View
    {
        return $this->halaman(null, $request);
    }

    /** Halaman yang sama, dengan formulir berisi data ruang yang diubah. */
    public function edit(Request $request, TestRoom $ruangTes): View
    {
        return $this->halaman($ruangTes, $request);
    }

    public function store(SimpanRuangTesRequest $request): RedirectResponse
    {
        $ruang = TestRoom::create($request->validated());

        $this->catat($request, 'tambah_ruang_tes', $ruang, null, $ruang->only(['nama', 'kapasitas']));

        return redirect()->route('ruang-tes.index')->with('status', 'ruang-tersimpan');
    }

    public function update(SimpanRuangTesRequest $request, TestRoom $ruangTes): RedirectResponse
    {
        $lama = $ruangTes->only(['nama', 'kapasitas', 'keterangan']);
        $ruangTes->update($request->validated());

        $this->catat($request, 'ubah_ruang_tes', $ruangTes, $lama, $ruangTes->only(['nama', 'kapasitas', 'keterangan']));

        return redirect()->route('ruang-tes.index')->with('status', 'ruang-diubah');
    }

    /** Ruang yang masih dipakai siswa tidak dihapus; pindahkan siswanya lebih dulu. */
    public function destroy(Request $request, TestRoom $ruangTes): RedirectResponse
    {
        $jumlah = $ruangTes->students()->count();

        if ($jumlah > 0) {
            return redirect()->route('ruang-tes.index')->withErrors([
                'hapus' => "Ruang \"{$ruangTes->nama}\" tidak bisa dihapus karena masih dipakai {$jumlah} siswa. Ganti ruang siswa tersebut lebih dulu.",
            ]);
        }

        $lama = $ruangTes->only(['nama', 'kapasitas', 'keterangan']);
        $ruangTes->delete();

        $this->catat($request, 'hapus_ruang_tes', $ruangTes, $lama, null);

        return redirect()->route('ruang-tes.index')->with('status', 'ruang-dihapus');
    }

    private function halaman(?TestRoom $ubah, Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $ruang = TestRoom::withCount('students')
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', "%{$cari}%"))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('pengaturan.ruang-tes', [
            'ruang' => $ruang,
            'ubah' => $ubah,
            'cari' => $cari,
        ]);
    }

    private function catat(Request $request, string $aksi, TestRoom $ruang, ?array $lama, ?array $baru = null): void
    {
        // Hanya nama dan angka ruang yang dicatat; keterangan bebas tidak ikut masuk log.
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => $aksi,
            'tabel' => 'test_rooms',
            'record_id' => $ruang->id,
            'data_lama' => $lama,
            'data_baru' => $baru,
        ]);
    }
}
