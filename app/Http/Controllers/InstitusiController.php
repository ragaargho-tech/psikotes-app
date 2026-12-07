<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanImporInstitusiRequest;
use App\Http\Requests\SimpanInstitusiRequest;
use App\Http\Requests\SimpanKelasRequest;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\School;
use App\Services\Data\ImporInstitusiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Data institusi (tabel schools): sekolah atau lembaga asal siswa. */
class InstitusiController extends Controller
{
    public function index(Request $request): View
    {
        return $this->halaman(null, $request);
    }

    /** Halaman yang sama, dengan formulir INS-1 berisi data institusi yang diubah. */
    public function edit(Request $request, School $school): View
    {
        return $this->halaman($school, $request);
    }

    /** Menambah kelas beserta angkatannya ke institusi yang sedang diubah (INS-1). */
    public function simpanKelas(SimpanKelasRequest $request, School $school): RedirectResponse
    {
        $kelas = $school->classes()->create([
            'nama' => $request->validated('kelas_nama'),
            'angkatan' => $request->validated('kelas_angkatan'),
        ]);

        $this->catat($request, 'tambah_kelas', $school, null, $kelas->only(['nama', 'angkatan']));

        return redirect()->route('institusi.edit', $school)->with('status', 'kelas-tersimpan');
    }

    public function store(SimpanInstitusiRequest $request): RedirectResponse
    {
        $institusi = School::create(array_merge(['jenis' => School::JENIS_SEKOLAH], array_filter($request->validated(), fn ($v) => $v !== null)));

        $this->catat($request, 'tambah_institusi', $institusi, null, $institusi->only(['nama', 'alamat', 'jenis']));

        return redirect()->route('institusi.index')->with('status', 'institusi-tersimpan');
    }

    /** Template berkas impor: judul kolom sesuai yang dibaca ImporInstitusiService, plus satu baris contoh. */
    public function templateImpor(): StreamedResponse
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Institusi');
        $lembar->fromArray([
            ['Nama Institusi', 'Jenis', 'Alamat'],
            ['Contoh Institusi', 'Sekolah', 'Jl. Contoh No. 1'],
        ]);
        foreach (range('A', 'C') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'template-impor-institusi.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Impor institusi dari Excel. Hasilnya (jumlah dan galat per baris) dikirim lewat sesi ke halaman ini. */
    public function impor(SimpanImporInstitusiRequest $request, ImporInstitusiService $impor): RedirectResponse
    {
        $hasil = $impor->impor($request->file('berkas'));

        // Log hanya berisi jumlah, bukan nama institusi.
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'impor_institusi',
            'tabel' => 'schools',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => array_intersect_key($hasil, array_flip(['dibaca', 'ditambah', 'dilewati'])),
        ]);

        return redirect()->route('institusi.index')->with('impor', $hasil);
    }

    public function update(SimpanInstitusiRequest $request, School $school): RedirectResponse
    {
        $lama = $school->only(['nama', 'alamat', 'jenis']);
        $school->update(array_merge(['jenis' => $school->jenis], array_filter($request->validated(), fn ($v) => $v !== null)));

        $this->catat($request, 'ubah_institusi', $school, $lama, $school->only(['nama', 'alamat', 'jenis']));

        return redirect()->route('institusi.index')->with('status', 'institusi-diubah');
    }

    /**
     * Institusi yang masih punya siswa atau sesi tes tidak dihapus, supaya data hasil tes tidak kehilangan asalnya.
     * Kelas milik institusi yang kosong ikut terhapus.
     */
    public function destroy(Request $request, School $school): RedirectResponse
    {
        $school->loadCount(['students', 'testSessions']);

        if ($school->students_count > 0 || $school->test_sessions_count > 0) {
            return redirect()->route('institusi.index')->withErrors([
                'hapus' => "Institusi \"{$school->nama}\" tidak bisa dihapus karena masih punya {$school->students_count} siswa dan {$school->test_sessions_count} sesi tes. Pindahkan atau hapus datanya lebih dulu.",
            ]);
        }

        DB::transaction(function () use ($request, $school) {
            $lama = $school->only(['nama', 'alamat']);
            $school->classes()->delete();
            $school->delete();

            $this->catat($request, 'hapus_institusi', $school, $lama, null);
        });

        return redirect()->route('institusi.index')->with('status', 'institusi-dihapus');
    }

    private function halaman(?School $ubah, Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $institusi = School::withCount(['students', 'classes'])
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")->orWhere('alamat', 'like', "%{$cari}%")))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        // Panel PRJ: projek milik institusi yang dipilih (klik nama institusi). Ubah projek lewat ?ubah_projek=ID.
        $sekolahPilih = $request->filled('sekolah') ? School::find((int) $request->query('sekolah')) : null;
        $projek = $sekolahPilih?->projects()->withCount('students')->orderBy('nama')->get() ?? collect();
        $ubahProjek = $sekolahPilih && $request->filled('ubah_projek')
            ? $projek->firstWhere('id', (int) $request->query('ubah_projek'))
            : null;

        return view('institusi.index', [
            'institusi' => $institusi,
            'ubah' => $ubah,
            'cari' => $cari,
            'kelasInstitusi' => $ubah?->classes()->orderBy('nama')->get() ?? collect(),
            'sekolahPilih' => $sekolahPilih,
            'projek' => $projek,
            'ubahProjek' => $ubahProjek,
            'alatTes' => Project::ALAT_TES,
        ]);
    }

    /** Nama institusi bukan data pribadi siswa, jadi boleh tercatat. */
    private function catat(Request $request, string $aksi, School $school, ?array $lama, ?array $baru): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => $aksi,
            'tabel' => 'schools',
            'record_id' => $school->id,
            'data_lama' => $lama,
            'data_baru' => $baru,
        ]);
    }
}
