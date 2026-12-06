<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanImporAlatRequest;
use App\Models\AuditLog;
use App\Models\CfitJawaban;
use App\Models\TestParticipant;
use App\Services\Psikotes\CfitImporService;
use App\Services\Psikotes\CfitScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Impor template hasil tes dari daftar skor. Saat ini hanya CFIT yang punya impor; EPPS menyusul. */
class SkoringImporController extends Controller
{
    /** Kolom template: bagian 1 di A–B, bagian 2 di D–E, bagian 3 di G–H, bagian 4 di J–K (nomor, huruf). */
    private const KOLOM_NOMOR = [1 => 'A', 2 => 'D', 3 => 'G', 4 => 'J'];

    private const BARIS_JAWABAN_MULAI = 12;

    public function __construct(private CfitScoringService $cfit, private CfitImporService $cfitImpor) {}

    public function store(SimpanImporAlatRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $filter = $request->only(['jenis', 'sekolah', 'kelas']);

        if ($data['alat'] !== 'cfit') {
            return back()->withErrors(['alat' => 'Impor EPPS belum tersedia.'])->withInput();
        }

        try {
            $hasil = $this->cfitImpor->baca($request->file('berkas')->getRealPath());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()])->withInput();
        }

        $daftarJenis = config('cfit_kunci.jenis');
        if ($hasil['jenis_soal'] !== null && ! array_key_exists($hasil['jenis_soal'], $daftarJenis)) {
            return back()->withErrors(['berkas' => 'Jenis soal "'.$hasil['jenis_soal'].'" di berkas tidak dikenal.'])->withInput();
        }

        // Peserta draf di daftar skor yang sedang tampil: dicocokkan dari NISN, atau dari nama bila NISN kosong.
        $kandidat = TestParticipant::with('student.school')
            ->where('status', TestParticipant::STATUS_DRAF)
            ->whereHas('student', function ($q) use ($filter) {
                $q->when($filter['sekolah'] ?? null, fn ($q, $v) => $q->where('school_id', $v))
                    ->when($filter['kelas'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
                    ->when($filter['jenis'] ?? null, fn ($q, $v) => $q->whereHas('school', fn ($s) => $s->where('jenis', $v)));
            })
            ->get();

        if ($hasil['nisn'] !== null) {
            $kandidat = $kandidat->filter(fn (TestParticipant $p) => trim((string) $p->student?->nisn) === $hasil['nisn']);
        } else {
            $kandidat = $kandidat->filter(fn (TestParticipant $p) => mb_strtolower(trim((string) $p->student?->nama)) === mb_strtolower((string) $hasil['nama']));
        }
        $kandidat = $kandidat->values();

        $pencarian = $hasil['nisn'] !== null ? 'NISN "'.$hasil['nisn'].'"' : 'nama "'.$hasil['nama'].'"';

        if ($kandidat->isEmpty()) {
            return back()->withErrors(['berkas' => 'Peserta dengan '.$pencarian.' tidak ditemukan di daftar skor yang sedang tampil.'])->withInput();
        }

        if ($kandidat->count() > 1) {
            return back()->withErrors(['berkas' => 'Ada '.$kandidat->count().' peserta dengan '.$pencarian.'. Persempit filter dulu.'])->withInput();
        }

        $peserta = $kandidat->first();

        // Institusi di berkas harus sama dengan institusi peserta, supaya tidak tertukar.
        if ($hasil['institusi'] !== null && mb_strtolower($hasil['institusi']) !== mb_strtolower((string) $peserta->student?->school?->nama)) {
            return back()->withErrors(['berkas' => 'Institusi di berkas ("'.$hasil['institusi'].'") berbeda dengan institusi peserta.'])->withInput();
        }

        Gate::authorize('isiHasil', $peserta);

        $jenis = $hasil['jenis_soal'] ?? $peserta->cfitJawaban?->jenis_soal ?? array_key_first($daftarJenis);
        $skala = $daftarJenis[$jenis]['skala'];
        $batas = $this->cfit->batasSubtes($skala);

        // Urutan jawaban sama dengan laman CFIT: bagian 1 nomor 1 ke bawah, lalu bagian 2, dan seterusnya.
        $jawaban = '';
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $jawaban .= $hasil['jawaban'][$bagian][$nomor] ?? '.';
            }
        }

        $terisi = strlen($jawaban) - substr_count($jawaban, '.');
        if ($terisi === 0) {
            return back()->withErrors(['berkas' => 'Tidak ada jawaban yang cocok dengan jumlah soal '.$jenis.' di berkas.'])->withInput();
        }

        $hasilSimpan = CfitJawaban::updateOrCreate(
            ['test_participant_id' => $peserta->id],
            ['skala' => $skala, 'jenis_soal' => $jenis, 'jawaban' => $jawaban, 'sumber' => 'impor'],
        );

        // Log hanya berisi jumlah, bukan identitas atau isi jawaban.
        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'impor_jawaban_cfit',
            'tabel' => 'cfit_jawaban',
            'record_id' => $hasilSimpan->id,
            'data_lama' => null,
            'data_baru' => ['terisi' => $terisi],
        ]);

        return redirect()->route('skoring.cfit', [$peserta] + $filter)->with('status', 'cfit-diimpor');
    }

    /**
     * Template impor CFIT kosong: identitas (NISN, nama, jenis kelamin, tanggal lahir, institusi, jenis soal)
     * dan kotak jawaban empat bagian. Jumlah baris mengikuti skala jenis soal default.
     */
    public function templateCfit(): StreamedResponse
    {
        $daftarJenis = config('cfit_kunci.jenis');
        $jenisDefault = array_key_first($daftarJenis);
        $batas = $this->cfit->batasSubtes($daftarJenis[$jenisDefault]['skala']);

        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Jawaban');

        $lembar->setCellValue('A1', 'TEMPLATE IMPOR CFIT');
        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $identitas = [
            ['NISN', ''],
            ['Nama', ''],
            ['Jenis kelamin (L/P)', ''],
            ['Tanggal lahir (dd/mm/yyyy)', ''],
            ['Nama institusi', ''],
            ['Jenis soal', $jenisDefault],
        ];
        foreach ($identitas as $i => [$label, $isi]) {
            $baris = 3 + $i;
            $lembar->setCellValue('A'.$baris, $label);
            $lembar->setCellValue('B'.$baris, ':');
            $lembar->setCellValue('C'.$baris, $isi);
        }

        $lembar->setCellValue('A10', 'Jawaban (A–E)');
        $lembar->getStyle('A10')->getFont()->setBold(true);

        foreach ($batas as $bagian => $jumlah) {
            $kolomNomor = self::KOLOM_NOMOR[$bagian];
            $kolomHuruf = chr(ord($kolomNomor) + 1);

            $lembar->setCellValue($kolomNomor.'11', 'Bagian '.$bagian);
            $lembar->mergeCells($kolomNomor.'11:'.$kolomHuruf.'11');
            $lembar->getStyle($kolomNomor.'11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lembar->getStyle($kolomNomor.'11')->getFont()->setBold(true);

            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $baris = self::BARIS_JAWABAN_MULAI + $nomor - 1;
                $lembar->setCellValue($kolomNomor.$baris, $nomor);
                $lembar->setCellValue($kolomHuruf.$baris, null);
            }
        }

        foreach (range('A', 'K') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'template-impor-cfit.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
