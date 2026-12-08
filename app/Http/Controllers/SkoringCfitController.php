<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanCfitJawabanRequest;
use App\Models\AuditLog;
use App\Models\CfitJawaban;
use App\Models\CfitKunci;
use App\Models\CfitResult;
use App\Models\TestParticipant;
use App\Services\Psikotes\CfitScoringService;
use App\Services\Psikotes\HasilInputService;
use App\Support\NotifikasiCfit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Laman CFIT per peserta (CFIT 1 identitas dan CFIT 2 pilihan/hasil). Dibuka sebagai pop-up dari daftar skor
 * (panel) atau sebagai laman penuh. Hasil dihitung di halaman dari kunci jenis soal dengan norma dari
 * Pengaturan Norma, atau diisi manual lewat mode +Hasil.
 */
class SkoringCfitController extends Controller
{
    /** Awalan kunci session untuk mode terakhir per peserta. */
    private const KUNCI_MODE = 'cfit_mode_terakhir.';

    /** Batas awal kelompok usia (bulan) pada Tabel B Skala 3, sesuai urutan kolom: 13;0, 13;5, 14;0, 15;0, 16;0, 17;0. */
    private const AWAL_KELOMPOK_USIA = [156, 161, 168, 180, 192, 204];

    public function __construct(private CfitScoringService $cfit, private HasilInputService $hasil) {}

    /** Filter daftar skor (institusi, kelas) yang dibawa bolak-balik antara daftar dan laman ini. */
    private function filterDaftar(Request $request): array
    {
        return $request->only(['sekolah', 'kelas', 'projek']);
    }

    public function edit(Request $request, TestParticipant $participant): View
    {
        return view('skoring.cfit', $this->datahalaman($request, $participant) + [
            'notifikasi' => NotifikasiCfit::dari(),
            'dariDaftar' => false,
        ]);
    }

    /** Fragmen CFIT 1 dan 2 untuk pop-up di daftar skor (tanpa kerangka laman). */
    public function panel(Request $request, TestParticipant $participant): View
    {
        return view('skoring.partials.cfit-isi', $this->datahalaman($request, $participant) + [
            'dariDaftar' => true,
        ]);
    }

    /** Data yang dipakai laman penuh dan pop-up: identitas, jawaban, mode awal, dan data hitung. */
    private function datahalaman(Request $request, TestParticipant $participant): array
    {
        Gate::authorize('isiHasil', $participant);

        $participant->load(['student.school', 'student.classRoom', 'cfitJawaban', 'cfitResult', 'testSession']);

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

        return [
            'participant' => $participant,
            'filter' => $this->filterDaftar($request),
            'siswa' => $participant->student,
            'tanggalTes' => $participant->testSession?->tanggal ? Carbon::parse($participant->testSession->tanggal)->locale('id')->translatedFormat('j F Y') : '-',
            'pilihanJenis' => collect($daftarJenis)->map(fn ($j) => $j['label'])->all(),
            'jenis' => $jenis,
            'batas' => $batas,
            'isian' => $isian,
            'terisi' => $terisi,
            'jumlahButir' => $jumlahButir,
            'usia' => $usiaBulan !== null ? $this->cfit->formatUsia($usiaBulan) : null,
            'sumber' => $participant->cfitJawaban?->sumber ?? 'manual',
            // Mode yang terakhir disimpan untuk peserta ini (pilihan atau hasil), dipilih awal di dropdown.
            'modeAwal' => session(self::KUNCI_MODE.$participant->id),
            'hitung' => $this->dataHitung($daftarJenis, $usiaBulan),
            'hasilManual' => [
                'subtes' => [
                    1 => $participant->cfitResult?->subtes_1,
                    2 => $participant->cfitResult?->subtes_2,
                    3 => $participant->cfitResult?->subtes_3,
                    4 => $participant->cfitResult?->subtes_4,
                ],
                'iq' => $participant->cfitResult?->iq_manual,
            ],
        ];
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

        $jawabanTersimpan = CfitJawaban::updateOrCreate(
            ['test_participant_id' => $participant->id],
            ['skala' => $skala, 'jenis_soal' => $data['jenis_soal'], 'jawaban' => $jawaban],
        );

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'simpan_jawaban_cfit',
            'tabel' => 'cfit_jawaban',
            'record_id' => $jawabanTersimpan->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        $hasilCfit = $this->simpanSkorSubtes($participant, $skala, $jawaban, $data['jenis_soal'], $batas);

        $request->session()->put(self::KUNCI_MODE.$participant->id, 'pilihan');

        return $this->kembali($request, $participant, 'cfit-tersimpan', [
            'belum_diisi' => substr_count($jawaban, '.'),
            'hasil_cfit' => $hasilCfit,
        ]);
    }

    /** Simpan hasil manual (mode +Hasil): RS tiap subtes dan IQ diketik skorer, tanpa jawaban ABC. */
    public function hasil(Request $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiHasil', $participant);

        $jenis = $participant->cfitJawaban?->jenis_soal ?? array_key_first(config('cfit_kunci.jenis'));
        $skala = config('cfit_kunci.jenis.'.$jenis.'.skala');
        $batas = $this->cfit->batasSubtes($skala);

        // RS tiap subtes dibatasi jumlah soalnya; IQ manual opsional.
        $aturan = ['iq_manual' => ['nullable', 'integer', 'min:1', 'max:200']];
        foreach ($batas as $subtes => $maks) {
            $aturan['subtes_'.$subtes] = ['required', 'integer', 'min:0', 'max:'.$maks];
        }
        $data = $request->validate($aturan);

        $this->hasil->simpanCfit($participant, ['skala' => $skala] + $data, true);
        $request->session()->put(self::KUNCI_MODE.$participant->id, 'hasil');

        return $this->kembali($request, $participant, 'cfit-hasil-tersimpan');
    }

    /** Reset: hapus semua jawaban ABC dan hasil CFIT peserta, sehingga kedua mode kembali kosong dan bisa diisi lagi. */
    public function reset(Request $request, TestParticipant $participant): RedirectResponse
    {
        Gate::authorize('isiHasil', $participant);

        $jawaban = CfitJawaban::where('test_participant_id', $participant->id)->first();
        $hasil = CfitResult::where('test_participant_id', $participant->id)->first();

        if ($jawaban) {
            $jawaban->delete();
        }
        if ($hasil) {
            $hasil->delete();
        }
        $request->session()->forget(self::KUNCI_MODE.$participant->id);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'aksi' => 'reset_cfit',
            'tabel' => 'cfit_jawaban',
            'record_id' => $jawaban?->id,
            'data_lama' => null,
            'data_baru' => null,
        ]);

        return $this->kembali($request, $participant, 'cfit-direset');
    }

    /** Redirect setelah simpan: ke daftar skor bila dari pop-up (dari=daftar), selain itu kembali ke laman CFIT. */
    private function kembali(Request $request, TestParticipant $participant, string $status, array $tambahan = []): RedirectResponse
    {
        $filter = $this->filterDaftar($request);

        $redirect = $request->input('dari') === 'daftar'
            ? redirect()->route('skoring.index', $filter)
            : redirect()->route('skoring.cfit', [$participant] + $filter);

        return $redirect->with('status', $status)->with($tambahan);
    }

    /**
     * Skor subtes (RS) dihitung di server dari jawaban dan kunci: jawaban benar bila sama dengan salah satu dari dua
     * kunci butirnya. Hasil disimpan ke cfit_results hanya bila kunci sudah diisi dan jawaban lengkap.
     *
     * @param  array<int, int>  $batas  jumlah soal tiap subtes
     * @return string keterangan untuk pesan: tersimpan, iq (skor tersimpan tanpa IQ), kunci, atau jawaban
     */
    private function simpanSkorSubtes(TestParticipant $participant, string $skala, string $jawaban, string $jenisSoal, array $batas): string
    {
        $kunci = (string) CfitKunci::where('jenis_tes', $jenisSoal)->value('kunci');

        if (trim(str_replace('.', '', $kunci)) === '') {
            return 'kunci';
        }
        if (str_contains($jawaban, '.')) {
            return 'jawaban';
        }

        $data = ['skala' => $skala];
        $butir = 0;
        $subtes = 0;
        foreach ($batas as $jumlah) {
            $subtes++;
            $cocok = 0;
            for ($i = 0; $i < $jumlah; $i++, $butir++) {
                $huruf = $jawaban[$butir];
                if ($huruf === ($kunci[$butir * 2] ?? '.') || $huruf === ($kunci[$butir * 2 + 1] ?? '.')) {
                    $cocok++;
                }
            }
            $data['subtes_'.$subtes] = $cocok;
        }

        $hasil = $this->hasil->simpanCfit($participant, $data, true);

        return $hasil->iq_manual === null ? 'iq' : 'tersimpan';
    }
}
