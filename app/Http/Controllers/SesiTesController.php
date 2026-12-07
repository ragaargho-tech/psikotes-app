<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSesiTesRequest;
use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\LabSetting;
use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Models\TestRoom;
use App\Services\Psikotes\PendaftaranSesiService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Data - Sesi tes: Tanggal Tes, Sesi (Sesi 1 / Sesi 2), dan ruang tes, dengan aksi massal untuk siswa yang dicentang. */
class SesiTesController extends Controller
{
    /** Kolom yang bisa diurutkan: kunci => ekspresi SQL tetap (tidak pernah dari input pengguna). */
    private const URUTAN = [
        'nama' => 'students.nama',
        'nisn' => 'students.nisn',
        'institusi' => '(select nama from schools where schools.id = students.school_id)',
        'kelas' => '(select nama from classes where classes.id = students.class_id)',
        'tanggal_tes' => 'students.tanggal_tes',
        'sesi' => "coalesce((select min(test_sessions.sesi) from test_participants inner join test_sessions on test_sessions.id = test_participants.test_session_id where test_participants.student_id = students.id and test_sessions.school_id = students.school_id), 'z')",
        'ruang' => '(select nama from test_rooms where test_rooms.id = students.ruang_tes_id)',
    ];

    /** Pilihan filter Sesi: 1, 2, atau belum ada sesi sama sekali. */
    private const FILTER_SESI = ['1', '2', 'belum'];

    private const PER_HALAMAN = [10, 25, 50, 100];

    public function __construct(private PendaftaranSesiService $sesi) {}

    public function index(Request $request): View
    {
        $filter = $this->validasiFilter($request);
        $siswa = $this->queryDaftar($filter)->paginate($filter['per_page'])->withQueryString();

        // Status Sesi 1 dan Sesi 2 untuk setiap siswa di halaman ini, sekaligus teks kolom Sesi.
        $terdaftar = [];
        $labelSesi = [];
        foreach ($siswa as $item) {
            foreach (PendaftaranSesiService::NOMOR_SESI as $nomor) {
                $terdaftar[$item->id][$nomor] = $this->sudahDicentang($item, $nomor);
            }
            $labelSesi[$item->id] = $this->labelSesi($terdaftar[$item->id]);
        }

        return view('sesi-tes.index', [
            'siswa' => $siswa,
            'terdaftar' => $terdaftar,
            'labelSesi' => $labelSesi,
            'sekolah' => School::orderBy('nama')->get(),
            'kelas' => ClassRoom::orderBy('nama')->get(),
            'ruangTes' => TestRoom::orderBy('nama')->get(),
            'filterSekolah' => $filter['sekolah'],
            'filterKelas' => $filter['kelas'],
            'daftarProjek' => $filter['sekolah'] !== null ? Project::where('school_id', $filter['sekolah'])->orderBy('nama')->get() : collect(),
            'filterProjek' => $filter['projek'],
            'cari' => $filter['cari'],
            'filterSesi' => $filter['sesi'],
            'urut' => $filter['sort'],
            'arah' => $filter['dir'],
            'perHalaman' => $filter['per_page'],
            'pilihan' => self::PER_HALAMAN,
            'dhAwal' => $this->nilaiAwalDaftarHadir($filter),
        ]);
    }

    /**
     * Nilai awal dialog Daftar hadir, diambil dari siswa pada institusi (dan kelas) yang difilter.
     * Tanggal, sesi, dan tempat (ruang tes) hanya terisi bila seluruh siswa tersebut memiliki nilai yang sama.
     *
     * @return array{tanggal: string, sesi: string, tempat: string}
     */
    private function nilaiAwalDaftarHadir(array $filter): array
    {
        $kosong = ['tanggal' => '', 'sesi' => '', 'tempat' => ''];
        if ($filter['sekolah'] === null) {
            return $kosong;
        }

        $siswa = Student::query()
            ->where('school_id', $filter['sekolah'])
            ->when($filter['kelas'], fn ($q, $v) => $q->where('class_id', $v));

        $tanggal = (clone $siswa)->distinct()->pluck('tanggal_tes');
        $ruang = (clone $siswa)->distinct()->pluck('ruang_tes_id');

        return [
            'tanggal' => $tanggal->count() === 1 && $tanggal->first() !== null
                ? \Carbon\Carbon::parse($tanggal->first())->format('Y-m-d')
                : '',
            // Sesi mengikuti filter Sesi di halaman; "belum diisi" atau tanpa pilihan berarti kosong.
            'sesi' => in_array($filter['sesi'], ['1', '2'], true) ? $filter['sesi'] : '',
            'tempat' => $ruang->count() === 1 && $ruang->first() !== null
                ? (string) (TestRoom::find($ruang->first())?->nama ?? '')
                : '',
        ];
    }

    /** Ekspor Excel dari daftar yang sedang difilter dan diurutkan (semua halaman, bukan hanya halaman ini). */
    public function excel(Request $request): StreamedResponse
    {
        $filter = $this->validasiFilter($request);
        $siswa = $this->queryDaftar($filter)->get();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'ekspor_sesi_tes',
            'tabel' => 'students',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => ['jumlah' => $siswa->count()],
        ]);

        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Sesi tes');
        $lembar->fromArray([['Nama', 'NISN', 'Institusi', 'Kelas', 'Tanggal Tes', 'Sesi', 'Ruang Tes']], null, 'A1');

        $baris = 2;
        foreach ($siswa as $item) {
            $lembar->fromArray([[
                $item->nama,
                $item->nisn ?: '',
                $item->school?->nama ?? '',
                $item->classRoom?->nama ?? '',
                $item->tanggal_tes?->format('d/m/Y') ?? '',
                $this->labelSesi([
                    '1' => $this->sudahDicentang($item, '1'),
                    '2' => $this->sudahDicentang($item, '2'),
                ]),
                $item->ruangTes?->nama ?? '',
            ]], null, "A{$baris}");
            $baris++;
        }

        $lembar->getStyle('A1:G1')->getFont()->setBold(true);
        $lembar->getStyle('B:B')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $lembar->getStyle('F2:F'.max($baris - 1, 2))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (range('A', 'G') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'sesi-tes-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Tanggal tes seorang siswa. Pendaftaran Sesi 1 dan Sesi 2 yang sudah ada ikut pindah. */
    public function aturTanggal(SimpanSesiTesRequest $request, Student $student): RedirectResponse
    {
        $tanggal = $request->validated('tanggal');

        try {
            $this->sesi->aturTanggalTes($student, $tanggal);
        } catch (InvalidArgumentException $e) {
            return $this->kembali($request)->withErrors(['sesi' => $e->getMessage()]);
        }

        $this->catatSesi($request, $student, 'atur_tanggal_tes', ['tanggal_tes' => $tanggal]);

        return $this->kembali($request)->with('status', 'sesi-tersimpan');
    }

    /** Centang Sesi 1 atau Sesi 2 untuk satu siswa. Mendaftarkan memakai tanggal tes; hapus centang melepasnya. */
    public function aturSesi(Request $request, Student $student, string $nomor): RedirectResponse
    {
        abort_unless(in_array($nomor, PendaftaranSesiService::NOMOR_SESI, true), 404);

        $dicentang = $request->boolean('centang');

        try {
            $this->sesi->aturCentang($student, $nomor, $dicentang);
        } catch (InvalidArgumentException $e) {
            return $this->kembali($request)->withErrors(['sesi' => $e->getMessage()]);
        }

        $this->catatSesi($request, $student, 'atur_sesi_tes', ['sesi' => $nomor, 'dicentang' => $dicentang]);

        return $this->kembali($request)->with('status', 'sesi-tersimpan');
    }

    /** Set Tanggal Tes untuk semua siswa yang dicentang. Siswa yang tidak bisa diubah dilaporkan, sisanya tetap diproses. */
    public function tanggalMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        $diproses = 0;
        $gagal = 0;
        $pesanGagal = null;

        foreach (Student::whereIn('id', $data['ids'])->get() as $siswa) {
            try {
                $this->sesi->aturTanggalTes($siswa, $data['tanggal']);
                $diproses++;
            } catch (InvalidArgumentException $e) {
                $gagal++;
                $pesanGagal ??= $e->getMessage();
            }
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'set_tanggal_tes_massal',
            'tabel' => 'students',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => ['diproses' => $diproses, 'gagal' => $gagal, 'tanggal' => $data['tanggal']],
        ]);

        $kembali = $this->kembali($request);

        return $gagal > 0
            ? $kembali->withErrors(['sesi' => "{$diproses} siswa diperbarui, {$gagal} dilewati. {$pesanGagal}"])
            : $kembali->with('status', "Tanggal tes {$diproses} siswa berhasil diset.");
    }

    /** Set Sesi untuk semua siswa yang dicentang: Sesi 1, Sesi 2, atau dilepas dari keduanya. */
    public function sesiMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
            'sesi' => ['required', Rule::in(['1', '2', 'kosongkan'])],
        ]);

        $diproses = 0;
        $gagal = 0;
        $pesanGagal = null;

        foreach (Student::whereIn('id', $data['ids'])->get() as $siswa) {
            try {
                DB::transaction(function () use ($siswa, $data) {
                    if ($data['sesi'] === 'kosongkan') {
                        foreach (PendaftaranSesiService::NOMOR_SESI as $nomor) {
                            $this->sesi->aturCentang($siswa, $nomor, false);
                        }

                        return;
                    }

                    // Pilihan baru menggantikan sesi lama: daftarkan ke sesi terpilih dulu (gagal = tidak ada perubahan),
                    // lalu lepas dari sesi lainnya.
                    $this->sesi->aturCentang($siswa, $data['sesi'], true);
                    foreach (PendaftaranSesiService::NOMOR_SESI as $nomor) {
                        if ($nomor !== $data['sesi']) {
                            $this->sesi->aturCentang($siswa, $nomor, false);
                        }
                    }
                });
                $diproses++;
            } catch (InvalidArgumentException $e) {
                $gagal++;
                $pesanGagal ??= $e->getMessage();
            }
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'set_sesi_massal',
            'tabel' => 'students',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => ['diproses' => $diproses, 'gagal' => $gagal, 'sesi' => $data['sesi']],
        ]);

        $kembali = $this->kembali($request);

        return $gagal > 0
            ? $kembali->withErrors(['sesi' => "{$diproses} siswa diperbarui, {$gagal} dilewati. {$pesanGagal}"])
            : $kembali->with('status', "Sesi {$diproses} siswa berhasil diset.");
    }

    /** Set Ruang Tes untuk semua siswa yang dicentang: satu ruang, menggantikan ruang sebelumnya. */
    public function ruangMassal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
            'ruang_tes_id' => ['required', 'integer', 'exists:test_rooms,id'],
        ]);

        $jumlah = Student::whereIn('id', $data['ids'])->update(['ruang_tes_id' => $data['ruang_tes_id']]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'set_ruang_tes_massal',
            'tabel' => 'students',
            'record_id' => null,
            'data_lama' => null,
            'data_baru' => ['diproses' => $jumlah, 'ruang_tes_id' => $data['ruang_tes_id']],
        ]);

        return $this->kembali($request)->with('status', "Ruang tes {$jumlah} siswa berhasil diset.");
    }

    /** Memilih ruang tes seorang siswa dari daftar Pengaturan - Ruang Tes. */
    public function aturRuang(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'ruang_tes_id' => ['nullable', 'integer', 'exists:test_rooms,id'],
        ]);

        $lama = $student->ruang_tes_id;
        $student->update(['ruang_tes_id' => $data['ruang_tes_id'] ?? null]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'atur_ruang_tes_siswa',
            'tabel' => 'students',
            'record_id' => $student->id,
            'data_lama' => ['ruang_tes_id' => $lama],
            'data_baru' => ['ruang_tes_id' => $student->ruang_tes_id],
        ]);

        return $this->kembali($request)->with('status', 'ruang-siswa-tersimpan');
    }

    /**
     * Daftar hadir (cetak): siswa per institusi dan kelas, diurutkan A-Z. Kolom: No Urut, NISN, Nama, JK, Kelas,
     * Tanda Tangan. Halaman ini dicetak dari browser (Simpan sebagai PDF).
     */
    public function daftarHadir(Request $request): View
    {
        $data = $request->validate([
            'sekolah' => ['required', 'integer', 'exists:schools,id'],
            'kelas' => ['nullable', 'integer', 'exists:classes,id'],
            'kop' => ['nullable', 'string', 'max:1000'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'sesi' => ['nullable', Rule::in(['1', '2'])],
            'tempat' => ['nullable', 'string', Rule::exists('test_rooms', 'nama')],
            'acara' => ['nullable', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:100'],
        ]);

        $siswa = Student::with('classRoom')
            ->where('school_id', $data['sekolah'])
            ->when(! empty($data['kelas']), fn ($q) => $q->where('class_id', $data['kelas']))
            ->orderBy('nama')
            ->get();

        return view('sesi-tes.daftar-hadir', [
            'siswa' => $siswa,
            'sekolah' => School::find($data['sekolah']),
            'data' => $data,
            'lab' => LabSetting::aktif(),
        ]);
    }

    /**
     * @return array{sekolah: ?int, kelas: ?int, cari: string, sesi: ?string, sort: ?string, dir: string, per_page: int}
     */
    private function validasiFilter(Request $request): array
    {
        $data = $request->validate([
            'sekolah' => ['nullable', 'integer', 'exists:schools,id'],
            'kelas' => ['nullable', 'integer', 'exists:classes,id'],
            'projek' => ['nullable', 'integer', 'exists:projects,id'],
            'cari' => ['nullable', 'string', 'max:100'],
            'sesi' => ['nullable', Rule::in(self::FILTER_SESI)],
            'sort' => ['nullable', Rule::in(array_keys(self::URUTAN))],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in(self::PER_HALAMAN)],
        ]);

        $sekolah = isset($data['sekolah']) ? (int) $data['sekolah'] : null;
        $kelas = isset($data['kelas']) ? (int) $data['kelas'] : null;

        // Kelas hanya boleh terpilih bersama sekolahnya.
        if ($kelas !== null && ! ClassRoom::whereKey($kelas)->where('school_id', $sekolah)->exists()) {
            $kelas = null;
        }

        // Projek hanya boleh terpilih bersama institusinya.
        $projek = isset($data['projek']) ? (int) $data['projek'] : null;
        if ($projek !== null && ! Project::whereKey($projek)->where('school_id', $sekolah)->exists()) {
            $projek = null;
        }

        return [
            'sekolah' => $sekolah,
            'kelas' => $kelas,
            'projek' => $projek,
            'cari' => trim((string) ($data['cari'] ?? '')),
            'sesi' => $data['sesi'] ?? null,
            'sort' => $data['sort'] ?? null,
            'dir' => $data['dir'] ?? 'asc',
            'per_page' => (int) ($data['per_page'] ?? 10),
        ];
    }

    /** Daftar siswa sesuai filter dan urutan. Dipakai bersama oleh halaman dan ekspor Excel. */
    private function queryDaftar(array $filter): Builder
    {
        $query = Student::with(['school', 'classRoom', 'ruangTes'])
            ->when($filter['sekolah'], fn ($q, $v) => $q->where('school_id', $v))
            ->when($filter['kelas'], fn ($q, $v) => $q->where('class_id', $v))
            ->when($filter['projek'], fn ($q, $v) => $q->where('project_id', $v))
            ->when($filter['cari'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$filter['cari']}%")->orWhere('nisn', 'like', "%{$filter['cari']}%")))
            ->when($filter['sesi'], fn ($q, $v) => $this->filterSesi($q, $v));

        if ($filter['sort'] !== null) {
            $query->orderByRaw(self::URUTAN[$filter['sort']].' '.($filter['dir'] === 'desc' ? 'desc' : 'asc'));
        }

        return $query->orderBy('nama');
    }

    /** Filter Sesi: "1" atau "2" (terdaftar di sesi itu), "belum" (belum terdaftar di sesi mana pun). */
    private function filterSesi(Builder $query, string $pilihan): Builder
    {
        if ($pilihan === 'belum') {
            return $query->whereNotExists($this->adaSesi('1'))->whereNotExists($this->adaSesi('2'));
        }

        return $query->whereExists($this->adaSesi($pilihan));
    }

    private function adaSesi(string $nomor): Closure
    {
        return fn ($q) => $q->select(DB::raw(1))
            ->from('test_participants')
            ->join('test_sessions', 'test_sessions.id', '=', 'test_participants.test_session_id')
            ->whereColumn('test_participants.student_id', 'students.id')
            ->whereColumn('test_sessions.school_id', 'students.school_id')
            ->where('test_sessions.sesi', $nomor);
    }

    /** Teks kolom Sesi: "Sesi 1", "Sesi 2", "Sesi 1, Sesi 2", atau "Belum diisi". */
    private function labelSesi(array $terdaftar): string
    {
        $nomor = array_keys(array_filter($terdaftar));

        return $nomor === []
            ? 'Belum diisi'
            : implode(', ', array_map(fn ($n) => "Sesi {$n}", $nomor));
    }

    private function sudahDicentang(Student $siswa, string $nomor): bool
    {
        return $this->sesi->pesertaSesi($siswa, $nomor) !== null;
    }

    /** Kembali ke halaman dengan filter, urutan, jumlah per halaman, dan halaman yang sedang dipakai. */
    private function kembali(Request $request): RedirectResponse
    {
        return redirect()->route('sesi-tes.index', $request->only(['sekolah', 'kelas', 'projek', 'cari', 'sesi', 'sort', 'dir', 'per_page', 'page']));
    }

    private function catatSesi(Request $request, Student $student, string $aksi, array $baru): void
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
