<?php

namespace App\Services\Psikotes;

use App\Models\Category;
use App\Models\CfitScale;
use App\Models\NormCfit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Skoring CFIT (Culture Fair Intelligence Test), bisa memilih Skala 2 atau Skala 3.
 *
 * Alur: skor mentah empat subtes → total RS → kelompok usia → IQ dari tabel norma → klasifikasi.
 * Semua angka bergantung skala (jumlah soal per subtes, kelompok usia, tabel norma) dan disimpan sebagai data:
 * tabel cfit_scales, norms_cfit, dan categories domain "cfit". Isinya dimuat dari database/seeders/data/cfit_norma.json
 * oleh CfitNormSeeder, jadi mengganti norma atau mengaktifkan skala baru cukup mengedit berkas itu tanpa
 * menyentuh kode. Selama norma bersumber "placeholder", IQ yang dihasilkan hanyalah perkiraan sementara dan
 * harus diberi tanda di setiap tampilan.
 *
 * Usia selalu dalam BULAN PENUH (tahun x 12 + bulan, mis. 8 tahun 6 bulan = 102) karena kelompok norma Skala 2
 * berbentuk setengah tahun. Kelompok dicocokkan lewat norms_cfit.usia_bulan_min dan usia_bulan_max.
 */
class CfitScoringService
{
    /** Skala bawaan bila pemanggil tidak menyebutkan (sama dengan yang dipakai formulir). */
    public const SKALA_BAWAAN = CfitScale::SKALA_3;

    /** usia_bulan_max sekian ke atas berarti kelompok terakhir tanpa batas atas (dewasa). */
    public const BULAN_TANPA_BATAS = 1199;

    /**
     * Hasil skoring lengkap. skorIQ dan kategoriIQ bernilai null bila norma belum bisa dipakai (lihat peringatan).
     *
     * @return array{
     *     skala: string,
     *     rincianSubtes: array{rsSubtes1: int, rsSubtes2: int, rsSubtes3: int, rsSubtes4: int},
     *     totalRS: int,
     *     kelompokUsia: string,
     *     skorIQ: int|null,
     *     kategoriIQ: string|null,
     *     sumberNorma: string|null,
     *     peringatan: string|null
     * }
     *
     * @throws InvalidArgumentException bila skala belum aktif, usia di bawah batas, atau skor negatif/melebihi jumlah soal
     */
    public function hitung(int $usiaBulan, int $rsSubtes1, int $rsSubtes2, int $rsSubtes3, int $rsSubtes4, string $skala = self::SKALA_BAWAAN): array
    {
        $kelompokUsia = $this->kelompokUsia($usiaBulan, $skala);

        $skor = [1 => $rsSubtes1, 2 => $rsSubtes2, 3 => $rsSubtes3, 4 => $rsSubtes4];
        $this->pastikanSkorValid($skor, $skala);

        $totalRs = array_sum($skor);
        $otomatis = $this->iqOtomatis($totalRs, $usiaBulan, $skala);

        return [
            'skala' => $skala,
            'rincianSubtes' => [
                'rsSubtes1' => $rsSubtes1,
                'rsSubtes2' => $rsSubtes2,
                'rsSubtes3' => $rsSubtes3,
                'rsSubtes4' => $rsSubtes4,
            ],
            'totalRS' => $totalRs,
            'kelompokUsia' => $kelompokUsia,
            'skorIQ' => $otomatis['iq'],
            'kategoriIQ' => $otomatis['iq'] !== null ? $this->klasifikasi($otomatis['iq']) : null,
            'sumberNorma' => $otomatis['sumber'],
            'peringatan' => $otomatis['alasan'],
        ];
    }

    /**
     * Pemeriksaan skor mentah tiap subtes (kunci 1–4) terhadap jumlah soal skala itu.
     *
     * @param  array<int, int>  $skor
     *
     * @throws InvalidArgumentException
     */
    public function pastikanSkorValid(array $skor, string $skala = self::SKALA_BAWAAN): void
    {
        foreach ($this->batasSubtes($skala) as $nomor => $maks) {
            $nilai = $skor[$nomor] ?? throw new InvalidArgumentException("Skor subtes {$nomor} belum diisi.");

            if ($nilai < 0) {
                throw new InvalidArgumentException("Skor subtes {$nomor} tidak boleh negatif.");
            }

            if ($nilai > $maks) {
                throw new InvalidArgumentException("Skor subtes {$nomor} maksimal {$maks} (sesuai jumlah soal), diterima {$nilai}.");
            }
        }
    }

    /**
     * Label kelompok norma yang mencakup usia ini, mis. "8.5" (Skala 2) atau "17+" (Skala 3).
     *
     * @throws InvalidArgumentException bila skala belum aktif atau usia di luar kelompok yang punya norma
     */
    public function kelompokUsia(int $usiaBulan, string $skala = self::SKALA_BAWAAN): string
    {
        $dataSkala = $this->skalaAktif($skala);

        $usiaMinimal = $this->usiaMinimal($skala);
        if ($usiaBulan < $usiaMinimal) {
            throw new InvalidArgumentException('Usia minimal '.$this->formatUsia($usiaMinimal)." untuk {$dataSkala->label}, diterima ".$this->formatUsia($usiaBulan).'.');
        }

        $kelompok = $this->barisKelompok($skala, $usiaBulan)
            ?? throw new InvalidArgumentException('Usia '.$this->formatUsia($usiaBulan)." tidak punya kelompok norma pada {$dataSkala->label}.");

        return $kelompok->kelompok;
    }

    /**
     * IQ dari tabel norma untuk total RS dan usia (bulan) pada skala tertentu. Null bila baris norma tidak ada.
     *
     * @throws InvalidArgumentException bila skala belum aktif, total RS di luar rentang, atau usia di bawah batas
     */
    public function getIQFromNormTable(int $totalRS, int $usiaBulan, string $skala = self::SKALA_BAWAAN): ?int
    {
        return $this->cariNorma($totalRS, $usiaBulan, $skala)?->iq;
    }

    /**
     * IQ otomatis untuk simpan data, tanpa melempar galat bila belum bisa dihitung: alasannya dikembalikan
     * supaya skorer tahu harus mengisi IQ manual.
     *
     * @return array{iq: int|null, sumber: string|null, alasan: string|null}
     */
    public function iqOtomatis(int $totalRs, ?int $usiaBulan, string $skala = self::SKALA_BAWAAN): array
    {
        $dataSkala = CfitScale::query()->where('skala', $skala)->first();

        if ($dataSkala === null || ! $dataSkala->aktif) {
            $label = $dataSkala?->label ?? $skala;

            return ['iq' => null, 'sumber' => null, 'alasan' => "{$label} belum punya data norma."];
        }

        if ($usiaBulan === null) {
            return ['iq' => null, 'sumber' => null, 'alasan' => 'Tanggal lahir siswa belum diisi, jadi usia saat tes tidak diketahui.'];
        }

        $usiaMinimal = NormCfit::query()->where('skala', $skala)->min('usia_bulan_min');
        if ($usiaMinimal === null) {
            return ['iq' => null, 'sumber' => null, 'alasan' => 'Tabel norma CFIT belum dimuat. Jalankan: php artisan db:seed --class=CfitNormSeeder.'];
        }

        if ($usiaBulan < (int) $usiaMinimal) {
            return ['iq' => null, 'sumber' => null, 'alasan' => 'Usia '.$this->formatUsia($usiaBulan)." di bawah batas norma {$dataSkala->label} (mulai ".$this->formatUsia((int) $usiaMinimal).').'];
        }

        $norma = $this->barisKelompok($skala, $usiaBulan) === null ? null : $this->cariNorma($totalRs, $usiaBulan, $skala);

        if ($norma === null) {
            return ['iq' => null, 'sumber' => null, 'alasan' => 'Tabel norma CFIT belum dimuat atau tidak mencakup usia ini. Jalankan: php artisan db:seed --class=CfitNormSeeder.'];
        }

        return ['iq' => $norma->iq, 'sumber' => $norma->sumber, 'alasan' => null];
    }

    /** Klasifikasi IQ menurut batas di tabel categories (domain "cfit"); null bila batas belum dimuat. */
    public function klasifikasi(int $iq): ?string
    {
        return Category::query()->domain('cfit')->get()
            ->first(fn (Category $kategori) => ($kategori->batas_bawah === null || $iq >= $kategori->batas_bawah)
                && ($kategori->batas_atas === null || $iq <= $kategori->batas_atas))
            ?->label;
    }

    /**
     * Usia penuh dalam tahun pada tanggal tes. Null bila tanggal lahir kosong atau setelah tanggal tes.
     */
    public function usiaPadaTanggalTes(?CarbonInterface $tanggalLahir, CarbonInterface $tanggalTes): ?int
    {
        $bulan = $this->usiaBulanPadaTanggalTes($tanggalLahir, $tanggalTes);

        return $bulan === null ? null : intdiv($bulan, 12);
    }

    /**
     * Usia dalam bulan penuh pada tanggal tes (tahun x 12 + bulan). Bulan baru dihitung setelah tanggal lahirnya
     * terlewati, mis. lahir 15 Mei, tes 14 Juni = 0 bulan tambahan. Null bila tanggal lahir kosong atau setelah tes.
     */
    public function usiaBulanPadaTanggalTes(?CarbonInterface $tanggalLahir, CarbonInterface $tanggalTes): ?int
    {
        if ($tanggalLahir === null || $tanggalLahir->greaterThan($tanggalTes)) {
            return null;
        }

        $bulan = ($tanggalTes->year - $tanggalLahir->year) * 12 + ($tanggalTes->month - $tanggalLahir->month);

        // Lahir tanggal 31 dan bulan tes lebih pendek: hari terakhir bulan itu dianggap sudah genap sebulan.
        $hariLahir = min($tanggalLahir->day, $tanggalTes->daysInMonth);

        return $tanggalTes->day < $hariLahir ? $bulan - 1 : $bulan;
    }

    /** "8 tahun 6 bulan" dari jumlah bulan. */
    public function formatUsia(int $usiaBulan): string
    {
        return intdiv($usiaBulan, 12).' tahun '.($usiaBulan % 12).' bulan';
    }

    /** Rentang kelompok seperti di tabel norma cetak: "8;0 – 8;5" atau "14;0 ke atas". */
    public function rentangKelompok(int $bulanMin, int $bulanMax): string
    {
        $tulis = fn (int $bulan) => intdiv($bulan, 12).';'.($bulan % 12);

        return $bulanMax >= self::BULAN_TANPA_BATAS
            ? $tulis($bulanMin).' ke atas'
            : $tulis($bulanMin).' – '.$tulis($bulanMax);
    }

    /**
     * Seluruh skala yang dikenal sistem, termasuk yang belum aktif (untuk pilihan di formulir).
     *
     * @return Collection<string, CfitScale> dikunci menurut kode skala
     */
    public function daftarSkala(): Collection
    {
        return CfitScale::query()->orderBy('skala')->get()->keyBy('skala');
    }

    /** Skala yang boleh dipilih: aktif dan sudah punya norma. @return array<int, string> kode skala */
    public function kodeSkalaAktif(): array
    {
        return CfitScale::query()->where('aktif', true)->orderBy('skala')->pluck('skala')
            ->filter(fn (string $kode) => $this->punyaNorma($kode))
            ->values()
            ->all();
    }

    /** Skala punya norma bila ada minimal satu baris norma di norms_cfit untuk skala itu. */
    private function punyaNorma(string $skala): bool
    {
        return NormCfit::query()->where('skala', $skala)->exists();
    }

    /**
     * Jumlah soal tiap subtes (kunci 1–4) untuk skala itu.
     *
     * @return array<int, int>
     *
     * @throws InvalidArgumentException bila skala belum aktif
     */
    public function batasSubtes(string $skala = self::SKALA_BAWAAN): array
    {
        return $this->skalaAktif($skala)->batasPerSubtes();
    }

    /** Total RS tertinggi pada skala itu. */
    public function totalMaks(string $skala = self::SKALA_BAWAAN): int
    {
        return $this->skalaAktif($skala)->totalMaks();
    }

    /**
     * Usia terendah (bulan) yang punya norma pada skala itu.
     *
     * @throws InvalidArgumentException bila skala belum punya norma
     */
    public function usiaMinimal(string $skala = self::SKALA_BAWAAN): int
    {
        $usia = NormCfit::query()->where('skala', $skala)->min('usia_bulan_min');

        return $usia !== null ? (int) $usia : throw new InvalidArgumentException("Skala {$skala} belum punya norma.");
    }

    /**
     * Tabel norma satu skala untuk pratinjau di formulir dan halaman panduan, dikunci label kelompok dan
     * diurutkan dari usia termuda.
     *
     * @return array{sumber: string|null, kelompok: array<string, array{usia_bulan_min: int, usia_bulan_max: int, rentang: string, iq: array<int, int>}>}
     */
    public function tabelNorma(string $skala = self::SKALA_BAWAAN): array
    {
        $kelompok = [];
        $sumber = [];

        $baris = NormCfit::query()->where('skala', $skala)->orderBy('usia_bulan_min')->orderBy('total_rs')->get();

        foreach ($baris as $norma) {
            $kode = $norma->kelompok;
            $kelompok[$kode]['usia_bulan_min'] = $norma->usia_bulan_min;
            $kelompok[$kode]['usia_bulan_max'] = $norma->usia_bulan_max;
            $kelompok[$kode]['rentang'] = $this->rentangKelompok($norma->usia_bulan_min, $norma->usia_bulan_max);
            $kelompok[$kode]['iq'][$norma->total_rs] = $norma->iq;
            $sumber[$norma->sumber] = true;
        }

        return [
            'sumber' => $this->ringkasSumber(array_keys($sumber)),
            'kelompok' => $kelompok,
        ];
    }

    /**
     * Data semua skala untuk formulir entri (pilihan skala, batas dan nama subtes, pratinjau IQ di browser).
     *
     * @return array<string, array{label: string, aktif: bool, batas: array<int, int>, namaSubtes: array<int, string>, usiaMinimal: int|null, usiaMinimalTeks: string|null, norma: array}>
     */
    public function dataUntukFormulir(): array
    {
        $data = [];

        foreach ($this->daftarSkala() as $kode => $skala) {
            // Skala tanpa norma diperlakukan seperti belum aktif: tidak bisa dipilih, IQ harus diisi manual.
            $tersedia = $skala->aktif && $this->punyaNorma($kode);
            $usiaMinimal = $tersedia ? $this->usiaMinimal($kode) : null;

            $data[$kode] = [
                'label' => $skala->label,
                'aktif' => $tersedia,
                'batas' => $tersedia ? $skala->batasPerSubtes() : [],
                'namaSubtes' => $skala->namaPerSubtes(),
                'usiaMinimal' => $usiaMinimal,
                'usiaMinimalTeks' => $usiaMinimal !== null ? $this->formatUsia($usiaMinimal) : null,
                'norma' => $tersedia ? $this->tabelNorma($kode) : ['sumber' => null, 'kelompok' => []],
            ];
        }

        return $data;
    }

    /** Batas klasifikasi IQ untuk pratinjau dan panduan, urut dari yang terendah. */
    public function daftarKlasifikasi(): array
    {
        return Category::query()->domain('cfit')->get(['label', 'batas_bawah', 'batas_atas'])->toArray();
    }

    /**
     * @throws InvalidArgumentException bila skala tidak dikenal atau belum punya data
     */
    private function skalaAktif(string $skala): CfitScale
    {
        $dataSkala = CfitScale::query()->where('skala', $skala)->first()
            ?? throw new InvalidArgumentException("Skala CFIT \"{$skala}\" tidak dikenal.");

        if (! $dataSkala->aktif) {
            throw new InvalidArgumentException("{$dataSkala->label} belum punya data (belum aktif).");
        }

        if (! $this->punyaNorma($skala)) {
            throw new InvalidArgumentException("{$dataSkala->label} belum punya norma. Isi IQ manual atau pilih skala lain.");
        }

        return $dataSkala;
    }

    /** Asal norma untuk label: "placeholder", "resmi", atau "campuran" bila keduanya ada. Null bila kosong. */
    private function ringkasSumber(array $sumber): ?string
    {
        return match (count($sumber)) {
            0 => null,
            1 => $sumber[0],
            default => 'campuran',
        };
    }

    /** Satu baris dari kelompok usia yang mencakup usia ini (total RS 0 mewakili kelompoknya). */
    private function barisKelompok(string $skala, int $usiaBulan): ?NormCfit
    {
        return NormCfit::query()
            ->where('skala', $skala)
            ->where('usia_bulan_min', '<=', $usiaBulan)
            ->where('usia_bulan_max', '>=', $usiaBulan)
            ->where('total_rs', 0)
            ->first();
    }

    private function cariNorma(int $totalRs, int $usiaBulan, string $skala): ?NormCfit
    {
        $totalMaks = $this->totalMaks($skala);

        if ($totalRs < 0 || $totalRs > $totalMaks) {
            throw new InvalidArgumentException("Total RS harus antara 0 dan {$totalMaks}, diterima {$totalRs}.");
        }

        $this->kelompokUsia($usiaBulan, $skala);

        return NormCfit::query()
            ->where('skala', $skala)
            ->where('usia_bulan_min', '<=', $usiaBulan)
            ->where('usia_bulan_max', '>=', $usiaBulan)
            ->where('total_rs', $totalRs)
            ->first();
    }
}
