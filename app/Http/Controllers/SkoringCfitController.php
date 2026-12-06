<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanCfitJawabanRequest;
use App\Models\AuditLog;
use App\Models\CfitJawaban;
use App\Models\CfitKunci;
use App\Models\TestParticipant;
use App\Services\Psikotes\CfitScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Laman CFIT per peserta, dibuka dari kolom CFIT di daftar skor. Jawaban butir dan jenis soal disimpan.
 * Hasil (RS per subtes, total, IQ, kategori) dihitung di halaman dari kunci jenis soal, dengan norma
 * dari Pengaturan Norma (tab Skala 3 untuk IQ, tab IQ untuk kategori).
 */
class SkoringCfitController extends Controller
{
    /** Batas awal kelompok usia (bulan) pada Tabel B Skala 3, sesuai urutan kolom: 13;0, 13;5, 14;0, 15;0, 16;0, 17;0. */
    private const AWAL_KELOMPOK_USIA = [156, 161, 168, 180, 192, 204];

    public function __construct(private CfitScoringService $cfit) {}

    /** Filter daftar skor (jenis, institusi, kelas) yang dibawa bolak-balik antara daftar dan laman ini. */
    private function filterDaftar(Request $request): array
    {
        return $request->only(['jenis', 'sekolah', 'kelas']);
    }

    public function edit(Request $request, TestParticipant $participant): View
    {
        Gate::authorize('isiHasil', $participant);

        $participant->load(['student.school', 'student.classRoom', 'cfitJawaban', 'testSession']);

        $daftarJenis = config('cfit_kunci.jenis');
        $jenis = $participant->cfitJawaban?->jenis_soal ?? array_key_first($daftarJenis);
        $skala = $daftarJenis[$jenis]['skala'];
        $batas = $this->cfit->batasSubtes($skala);
        $simpan = $participant->cfitJawaban?->jawaban ?? '';

        // Isian per bagian dan nomor, diambil dari string jawaban yang tersimpan ('.' = belum diisi).
        $isian = [];
        $posisi = 0;
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $huruf = $simpan[$posisi] ?? '.';
                $isian[$bagian][$nomor] = $huruf === '.' ? '' : $huruf;
                $posisi++;
            }
        }

        $jumlahButir = array_sum($batas);
        $terisi = $jumlahButir - substr_count($simpan, '.');

        $usiaBulan = $this->cfit->usiaBulanPadaTanggalTes($participant->student?->tanggal_lahir, $participant->testSession->tanggal);

        return view('skoring.cfit', [
            'participant' => $participant,
            'filter' => $this->filterDaftar($request),
            'siswa' => $participant->student,
            'pilihanJenis' => collect($daftarJenis)->map(fn ($j) => $j['label'])->all(),
            'jenis' => $jenis,
            'batas' => $batas,
            'isian' => $isian,
            'terisi' => $terisi,
            'jumlahButir' => $jumlahButir,
            'usia' => $usiaBulan !== null ? $this->cfit->formatUsia($usiaBulan) : null,
            'sumber' => $participant->cfitJawaban?->sumber ?? 'manual',
            'hitung' => $this->dataHitung($daftarJenis, $usiaBulan),
        ]);
    }

    /**
     * Data untuk menghitung hasil di halaman: kunci dan batas tiap jenis soal, Tabel B Skala 3 (IQ),
     * kolom kelompok usia peserta, dan kategori IQ.
     *
     * @return array<string, mixed>
     */
    private function dataHitung(array $daftarJenis, ?int $usiaBulan): array
    {
        $jenis = [];
        foreach ($daftarJenis as $kode => $j) {
            $jenis[$kode] = [
                'label' => $j['label'],
                'batas' => $this->cfit->batasSubtes($j['skala']),
                'kunci' => (string) CfitKunci::where('jenis_tes', $kode)->value('kunci'),
            ];
        }

        $tabelB = json_decode(file_get_contents(database_path('seeders/data/cfit_tabel_b_skala3.json')), true, 512, JSON_THROW_ON_ERROR);
        $kategori = json_decode(file_get_contents(database_path('seeders/data/cfit_kategori_iq.json')), true, 512, JSON_THROW_ON_ERROR);

        return [
            'jenis' => $jenis,
            'tabelB' => $tabelB['baris'],
            'kolom' => $this->kolomUsia($usiaBulan),
            'kategori' => array_map(fn (array $baris) => $this->rentangKategori($baris), $kategori['baris']),
        ];
    }

    /** Indeks kolom kelompok usia Tabel B untuk usia (bulan), atau null bila di luar tabel (di bawah 13;0 atau tanggal lahir kosong). */
    private function kolomUsia(?int $usiaBulan): ?int
    {
        if ($usiaBulan === null || $usiaBulan < self::AWAL_KELOMPOK_USIA[0]) {
            return null;
        }

        $kolom = 0;
        foreach (self::AWAL_KELOMPOK_USIA as $indeks => $awal) {
            if ($usiaBulan >= $awal) {
                $kolom = $indeks;
            }
        }

        return $kolom;
    }

    /** Rentang kategori IQ dari teks tabel ("≤ 79", "80 – 89", "≥ 130"): min dan max boleh null (tanpa batas). */
    private function rentangKategori(array $baris): array
    {
        preg_match_all('/\d+/', $baris['skor'], $angka);
        $nilai = array_map('intval', $angka[0]);
        $teks = $baris['skor'];

        if (str_starts_with($teks, '≤')) {
            return ['min' => null, 'max' => $nilai[0], 'kategori' => $baris['kategori']];
        }

        if (str_starts_with($teks, '≥')) {
            return ['min' => $nilai[0], 'max' => null, 'kategori' => $baris['kategori']];
        }

        return ['min' => $nilai[0], 'max' => $nilai[1], 'kategori' => $baris['kategori']];
    }

    public function update(SimpanCfitJawabanRequest $request, TestParticipant $participant): RedirectResponse
    {
        $filter = $this->filterDaftar($request);

        Gate::authorize('isiHasil', $participant);

        $data = $request->validated();
        $skala = config('cfit_kunci.jenis.'.$data['jenis_soal'].'.skala');
        $batas = $this->cfit->batasSubtes($skala);

        // Urutan jawaban: bagian 1 nomor 1 ke bawah, lalu bagian 2, dan seterusnya. Selain A–E disimpan sebagai '.'.
        $jawaban = '';
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $huruf = strtoupper((string) ($data['jawaban'][$bagian][$nomor] ?? ''));
                $jawaban .= in_array($huruf, ['A', 'B', 'C', 'D', 'E'], true) ? $huruf : '.';
            }
        }

        $hasil = CfitJawaban::updateOrCreate(
            ['test_participant_id' => $participant->id],
            ['skala' => $skala, 'jenis_soal' => $data['jenis_soal'], 'jawaban' => $jawaban],
        );

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'simpan_jawaban_cfit',
            'tabel' => 'cfit_jawaban',
            'record_id' => $hasil->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        return redirect()->route('skoring.cfit', [$participant] + $filter)
            ->with('status', 'cfit-tersimpan')
            ->with('belum_diisi', substr_count($jawaban, '.'));
    }
}
