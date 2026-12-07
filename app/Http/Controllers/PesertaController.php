<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanImporSiswaRequest;
use App\Http\Requests\SimpanSiswaRequest;
use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Services\Data\ImporSiswaService;
use App\Services\Data\ProyekSiswaService;
use InvalidArgumentException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesertaController extends Controller
{
    public function index(Request $request): View
    {
        return $this->halaman(null, $request);
    }

    /** Halaman yang sama, dengan formulir PSR-1 berisi data siswa yang diubah. */
    public function edit(Request $request, Student $student): View
    {
        return $this->halaman($student, $request);
    }

    public function store(SimpanSiswaRequest $request): RedirectResponse
    {
        Student::create($request->validated());

        return redirect()->route('peserta.index', $this->filterDariForm($request))->with('status', 'siswa-tersimpan')->with('form_terbuka', true);
    }

    /** Set Projek dari PSR-2: siswa yang dicentang dimasukkan ke satu projek, atau dikeluarkan bila kosong. */
    public function projekMassal(Request $request, ProyekSiswaService $proyek): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        $projek = isset($data['project_id']) ? Project::find($data['project_id']) : null;

        try {
            $jumlah = $proyek->aturProjek($data['ids'], $projek);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('peserta.index', $this->filterDariForm($request))->withErrors(['projek' => $e->getMessage()]);
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'set_projek_massal',
            'tabel' => 'students',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => ['diproses' => $jumlah, 'project_id' => $projek?->id],
        ]);

        return redirect()->route('peserta.index', $this->filterDariForm($request))
            ->with('status', $projek ? "Projek {$jumlah} siswa berhasil diset." : "Projek {$jumlah} siswa dikosongkan.");
    }

    /** Template berkas impor: judul kolom sesuai yang dibaca ImporSiswaService, plus satu baris contoh (data dummy). */
    public function templateImpor(): StreamedResponse
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Siswa');
        $lembar->fromArray([
            ['Nama', 'NISN', 'Institusi', 'Kelas', 'JK', 'Tanggal Lahir', 'Proyek'],
            ['Contoh Siswa', '0000000000', 'Nama Institusi', 'X-A', 'L', '01/01/2010', ''],
        ]);
        // NISN sebagai teks supaya angka nol di depan tidak hilang.
        $lembar->getStyle('B:B')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        foreach (range('A', 'G') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'template-impor-siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Impor siswa dari Excel. Hasilnya (jumlah dan galat per baris) dikirim lewat sesi ke halaman ini. */
    public function impor(SimpanImporSiswaRequest $request, ImporSiswaService $impor): RedirectResponse
    {
        $hasil = $impor->impor($request->file('berkas'));

        // Log hanya berisi jumlah, bukan isi baris (nama dan NISN tidak dicatat).
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'impor_siswa',
            'tabel' => 'students',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => array_intersect_key($hasil, array_flip(['dibaca', 'ditambah', 'dilewati', 'kelas_baru', 'institusi_baru'])),
        ]);

        return redirect()->route('peserta.index', $this->filterDariForm($request))->with('impor', $hasil);
    }

    public function update(SimpanSiswaRequest $request, Student $student): RedirectResponse
    {
        $student->fill($request->validated());
        $kolomBerubah = array_keys($student->getDirty());
        $student->save();

        // Hanya nama kolom yang berubah; isi (nama, NISN, tanggal lahir) tidak dicatat.
        $this->catat($request, 'ubah_siswa', $student, ['kolom' => $kolomBerubah]);

        return redirect()->route('peserta.index', $this->filterDariForm($request))->with('status', 'siswa-diubah')->with('form_terbuka', true);
    }

    /** Siswa yang sudah terdaftar di sesi tes tidak dihapus, supaya hasil tes dan laporannya tetap utuh. */
    public function destroy(Request $request, Student $student): RedirectResponse
    {
        if ($student->testParticipants()->exists()) {
            return redirect()->route('peserta.index')->withErrors([
                'hapus' => 'Siswa ini tidak bisa dihapus karena sudah terdaftar di sesi tes dan punya data hasil.',
            ]);
        }

        $student->delete();

        $this->catat($request, 'hapus_siswa', $student, null);

        return redirect()->route('peserta.index')->with('status', 'siswa-dihapus');
    }

    /**
     * Daftar siswa mengikuti filter (sekolah, kelas) dan kata cari di halaman ini. Filter sekolah dan kelas juga
     * dipakai sebagai nilai awal formulir Tambah siswa (PSR-1), kecuali bila sedang mengubah siswa.
     */
    private function halaman(?Student $ubah, Request $request): View
    {
        $filter = $request->validate([
            'sekolah' => ['nullable', 'integer', 'exists:schools,id'],
            'kelas' => ['nullable', 'integer', 'exists:classes,id'],
            'projek' => ['nullable', 'integer', 'exists:projects,id'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $sekolahTerpilih = isset($filter['sekolah']) ? (int) $filter['sekolah'] : null;
        $kelasTerpilih = isset($filter['kelas']) ? (int) $filter['kelas'] : null;
        $projekTerpilih = isset($filter['projek']) ? (int) $filter['projek'] : null;
        $cari = trim((string) ($filter['cari'] ?? ''));

        // Kelas hanya boleh terpilih bersama sekolahnya; kelas dari sekolah lain diabaikan.
        if ($kelasTerpilih !== null && ! ClassRoom::whereKey($kelasTerpilih)->where('school_id', $sekolahTerpilih)->exists()) {
            $kelasTerpilih = null;
        }

        // Projek hanya boleh terpilih bersama institusinya.
        if ($projekTerpilih !== null && ! Project::whereKey($projekTerpilih)->where('school_id', $sekolahTerpilih)->exists()) {
            $projekTerpilih = null;
        }

        $siswa = Student::with(['school', 'classRoom', 'projek'])
            ->when($sekolahTerpilih, fn ($q) => $q->where('school_id', $sekolahTerpilih))
            ->when($kelasTerpilih, fn ($q) => $q->where('class_id', $kelasTerpilih))
            ->when($projekTerpilih, fn ($q) => $q->where('project_id', $projekTerpilih))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")->orWhere('nisn', 'like', "%{$cari}%")))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('peserta.index', [
            'siswa' => $siswa,
            'sekolah' => School::orderBy('nama')->get(),
            'kelas' => ClassRoom::orderBy('nama')->get(),
            'projek' => Project::orderBy('nama')->get(),
            'ubah' => $ubah,
            'filterSekolah' => $sekolahTerpilih,
            'filterKelas' => $kelasTerpilih,
            'filterProjek' => $projekTerpilih,
            'cari' => $cari,
        ]);
    }

    /** Filter sekolah, kelas, dan cari yang sedang dipakai di halaman, supaya tetap berlaku setelah menyimpan. */
    private function filterDariForm(Request $request): array
    {
        return $request->only(['sekolah', 'kelas', 'projek', 'cari']);
    }

    private function catat(Request $request, string $aksi, Student $student, ?array $baru): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => $aksi,
            'tabel' => 'students',
            'record_id' => $student->id,
            'data_lama' => null,
            'data_baru' => $baru,
        ]);
    }
}
