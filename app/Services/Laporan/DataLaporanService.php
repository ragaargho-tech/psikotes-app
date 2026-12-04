<?php

namespace App\Services\Laporan;

use App\Models\AspectScore;
use App\Models\Category;
use App\Models\CfitResult;
use App\Models\LabSetting;
use App\Models\LookupText;
use App\Models\TestParticipant;
use App\Services\Psikotes\AspekPsikogramService;
use App\Services\Psikotes\EppsCalculator;
use App\Services\Psikotes\GayaBelajarCalculator;
use Carbon\CarbonInterface;

/**
 * Menyusun isi penanda template laporan dari data peserta.
 *
 * Aturan sumber data: IQ dari hasil CFIT (nilai yang tersimpan, manual atau norma), tanda X kecerdasan dari
 * kategori Kamus (domain "iq", 7 kolom), tanda X aspek dari nilai akhir (setelah revisi asesor), teks gaya
 * belajar dan minat dari Kamus, data penutup dari salinan di laporan (diambil saat disetujui) atau dari
 * pengaturan lab bila salinan belum ada.
 */
class DataLaporanService
{
    public const KOSONG = '-';

    /** Urutan kolom SR–ST di template. */
    private const KOLOM_TINGKAT = [EppsCalculator::SR, EppsCalculator::R, EppsCalculator::C, EppsCalculator::T, EppsCalculator::ST];

    public function __construct(private GayaBelajarCalculator $gayaBelajar) {}

    /**
     * @return array{nilai: array<string, string>, daftar: array<string, array<int, string>>, peringatan: array<int, string>}
     */
    public function untuk(TestParticipant $participant): array
    {
        $participant->loadMissing([
            'student', 'testSession.psychologist', 'cfitResult', 'learningStyleResult', 'interestResult',
            'report.psychologist', 'aspectScores',
        ]);

        $peringatan = [];
        $nilai = $this->identitas($participant)
            + $this->kecerdasan($participant, $peringatan)
            + $this->aspek($participant, $peringatan);

        [$nilaiGaya, $daftar] = $this->gayaBelajar($participant, $peringatan);

        $nilai += $nilaiGaya
            + $this->minat($participant, $peringatan)
            + $this->penutup($participant, $peringatan);

        return ['nilai' => $nilai, 'daftar' => $daftar, 'peringatan' => $peringatan];
    }

    /** @return array<string, string> */
    private function identitas(TestParticipant $participant): array
    {
        $siswa = $participant->student;
        $tanggalTes = $participant->testSession?->tanggal;
        $lahir = $siswa?->tanggal_lahir;

        $usia = self::KOSONG;
        if ($lahir !== null && $tanggalTes !== null && $lahir->lessThanOrEqualTo($tanggalTes)) {
            $selisih = $lahir->diff($tanggalTes);
            $usia = "{$selisih->y} Tahun {$selisih->m} Bulan";
        }

        return [
            'nama' => $siswa?->nama ?? self::KOSONG,
            'jenis_kelamin' => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$siswa?->jenis_kelamin] ?? self::KOSONG,
            'nomor_peserta' => $participant->no_urut !== null ? (string) $participant->no_urut : self::KOSONG,
            'tanggal_lahir' => $lahir ? $this->tanggal($lahir) : self::KOSONG,
            'usia' => $usia,
            'tujuan_tes' => $participant->testSession?->tujuan ?: (LabSetting::aktif()->tujuan_tes_bawaan ?: self::KOSONG),
            'tanggal_tes' => $tanggalTes ? $this->tanggal($tanggalTes) : self::KOSONG,
        ];
    }

    /**
     * @param  array<int, string>  $peringatan
     * @return array<string, string>
     */
    private function kecerdasan(TestParticipant $participant, array &$peringatan): array
    {
        $iq = $participant->cfitResult?->iq_manual;
        $kategori = Category::query()->domain('iq')->get()->values();

        $kolom = $iq === null ? null : $kategori->search(fn (Category $k) => $iq >= $k->batas_bawah
            && ($k->batas_atas === null || $iq <= $k->batas_atas));

        if ($iq === null) {
            $peringatan[] = 'IQ belum diisi.';
        } elseif ($participant->cfitResult->iq_sumber === CfitResult::IQ_NORMA_PLACEHOLDER) {
            $peringatan[] = 'IQ berasal dari norma CFIT sementara (placeholder).';
        }

        $nilai = ['iq' => $iq !== null ? (string) $iq : self::KOSONG];
        foreach (range(1, 7) as $i) {
            $nilai["iq_x{$i}"] = $kolom !== false && $kolom !== null && $kolom + 1 === $i ? 'X' : '';
        }

        return $nilai;
    }

    /**
     * @param  array<int, string>  $peringatan
     * @return array<string, string>
     */
    private function aspek(TestParticipant $participant, array &$peringatan): array
    {
        $skor = $participant->aspectScores
            ->where('kelompok', AspekPsikogramService::KELOMPOK)
            ->keyBy('kode');

        $nilai = [];
        foreach (array_keys(EppsCalculator::ASPEK) as $baris => $kode) {
            /** @var AspectScore|null $aspek */
            $aspek = $skor->get($kode);
            if ($aspek === null) {
                $peringatan[] = "Nilai aspek {$kode} belum ada.";
            }

            foreach (self::KOLOM_TINGKAT as $kolom => $tingkat) {
                $nilai['aspek'.($baris + 1).'_'.($kolom + 1)] = $aspek?->label_akhir === $tingkat ? 'X' : '';
            }
        }

        return $nilai;
    }

    /**
     * @param  array<int, string>  $peringatan
     * @return array{0: array<string, string>, 1: array<string, array<int, string>>}
     */
    private function gayaBelajar(TestParticipant $participant, array &$peringatan): array
    {
        $hasil = $participant->learningStyleResult;
        $tipe = null;

        if ($hasil !== null) {
            try {
                $tipe = $this->gayaBelajar->tipe(['Visual' => $hasil->visual, 'Auditori' => $hasil->auditori, 'Kinestetik' => $hasil->kinestetik]);
            } catch (\InvalidArgumentException) {
                $tipe = null;
            }
        }

        if ($tipe === null) {
            $peringatan[] = 'Gaya belajar belum lengkap.';

            return [['gaya_belajar' => self::KOSONG, 'gaya_gambaran' => ''], ['karakteristik' => [], 'saran' => []]];
        }

        $teks = LookupText::query()->where('kategori', 'gaya_belajar')->where('kode', strtolower($tipe))->first();

        $karakteristik = $this->baris($teks?->karakteristik);
        $saran = $this->baris($teks?->saran);

        foreach (['gambaran' => $teks?->gambaran, 'karakteristik' => $karakteristik, 'saran' => $saran] as $bagian => $isi) {
            if (empty($isi)) {
                $peringatan[] = "Teks Kamus gaya belajar {$tipe} bagian {$bagian} masih kosong.";
            }
        }

        return [
            ['gaya_belajar' => $teks?->judul ?? $tipe, 'gaya_gambaran' => (string) $teks?->gambaran],
            ['karakteristik' => $karakteristik, 'saran' => $saran],
        ];
    }

    /**
     * @param  array<int, string>  $peringatan
     * @return array<string, string>
     */
    private function minat(TestParticipant $participant, array &$peringatan): array
    {
        $hasil = $participant->interestResult;
        $teks = LookupText::query()->where('kategori', 'riasec')->get()->keyBy('kode');

        $nilai = [];
        foreach ([1, 2, 3] as $i) {
            $kode = $hasil?->{"minat_{$i}"};
            $item = $kode ? $teks->get($kode) : null;

            $nilai["minat{$i}"] = $item?->judul ?? ($kode ?: self::KOSONG);
            $nilai["minat{$i}_gambaran"] = (string) $item?->gambaran;

            if ($kode && blank($item?->gambaran)) {
                $peringatan[] = 'Teks Kamus minat '.($item?->judul ?? $kode).' masih kosong.';
            }
        }

        $nilai['minat_profil'] = (string) $hasil?->gambaran_profil;
        $nilai['contoh_profesi'] = (string) $hasil?->contoh_profesi;

        return $nilai;
    }

    /**
     * @param  array<int, string>  $peringatan
     * @return array<string, string>
     */
    private function penutup(TestParticipant $participant, array &$peringatan): array
    {
        $laporan = $participant->report;
        $lab = LabSetting::aktif();
        $psikolog = $laporan?->psychologist ?? $participant->testSession?->psychologist;

        $kepalaNama = $laporan?->kepala_lab_nama ?: $lab->kepala_lab_nama;
        $kepalaNip = $laporan?->kepala_lab_nip ?: $lab->kepala_lab_nip;
        $kota = $laporan?->kota ?: $lab->kota;
        $tanggal = $laporan?->approved_at;

        if (blank($laporan?->kesimpulan)) {
            $peringatan[] = 'Kesimpulan asesor belum diisi.';
        }
        if ($psikolog === null) {
            $peringatan[] = 'Psikolog pemeriksa belum ditentukan.';
        }
        if (blank($kepalaNama) || blank($kota)) {
            $peringatan[] = 'Nama kepala lab atau kota belum diisi di Pengaturan lab.';
        }

        return [
            'kesimpulan' => (string) $laporan?->kesimpulan,
            'psikolog_nama' => $psikolog?->nama ?? '',
            'psikolog_sipp' => filled($psikolog?->sipp) ? 'SIPP '.$psikolog->sipp : '',
            'kota_tanggal' => trim(($kota ?: '').($kota && $tanggal ? ', ' : '').($tanggal ? $this->tanggal($tanggal) : '')),
            'kepala_lab_nama' => (string) $kepalaNama,
            'kepala_lab_nip' => filled($kepalaNip) ? 'NIP. '.$kepalaNip : '',
        ];
    }

    /** @return array<int, string> butir per baris, tanpa baris kosong */
    private function baris(?string $teks): array
    {
        return array_values(array_filter(
            array_map(fn (string $baris) => preg_replace('/\s+/u', ' ', trim($baris)), preg_split('/\R/u', (string) $teks)),
            fn (string $baris) => $baris !== '',
        ));
    }

    private function tanggal(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('j F Y');
    }
}
