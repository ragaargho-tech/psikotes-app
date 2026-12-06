<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CfitScale;
use App\Models\NormCfit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Memuat struktur skala CFIT, tabel norma, dan klasifikasi IQ dari database/seeders/data/cfit_norma.json.
 *
 * Berkas JSON itulah yang diedit untuk mengganti norma atau mengaktifkan skala: ubah angkanya, lalu
 * jalankan `php artisan db:seed --class=CfitNormSeeder`. Aman dijalankan berulang. Selama "sumber" bernilai
 * "placeholder", hasil IQ diberi tanda norma sementara di seluruh aplikasi. Skala dengan "aktif": false hanya
 * dicatat (tidak bisa dipilih di formulir) dan tidak divalidasi.
 *
 * Kelompok usia ditulis dalam BULAN (usia_bulan_min, usia_bulan_max; tahun x 12 + bulan) karena Skala 2 memakai
 * kelompok setengah tahun. Kunci kelompok (mis. "8.5", "17+") disimpan sebagai label. Kelompok yang dihapus dari
 * berkas juga dihapus dari tabel norma.
 */
class CfitNormSeeder extends Seeder
{
    public const BERKAS = 'seeders/data/cfit_norma.json';

    /** usia_bulan_max sekian ke atas berarti kelompok terakhir tanpa batas atas (dewasa). */
    public const BULAN_TANPA_BATAS = 1199;

    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path(self::BERKAS)), true, 512, JSON_THROW_ON_ERROR);

        $this->pastikanBerkasValid($data);

        DB::transaction(function () use ($data) {
            foreach ($data['skala'] as $kodeSkala => $skala) {
                $aktif = (bool) ($skala['aktif'] ?? false);

                CfitScale::updateOrCreate(
                    ['skala' => $kodeSkala],
                    [
                        'label' => $skala['label'],
                        'aktif' => $aktif,
                        'batas_subtes' => $aktif ? $skala['batas_subtes'] : null,
                        'nama_subtes' => empty($skala['nama_subtes']) ? null : $skala['nama_subtes'],
                    ],
                );

                if (! $aktif) {
                    continue;
                }

                $this->simpanNorma((string) $kodeSkala, $skala);
            }

            foreach ($data['klasifikasi'] as $urutan => $kategori) {
                Category::updateOrCreate(
                    ['domain' => 'cfit', 'kode' => $kategori['kode']],
                    [
                        'label' => $kategori['label'],
                        'batas_bawah' => $kategori['batas_bawah'],
                        'batas_atas' => $kategori['batas_atas'],
                        'urutan' => $urutan + 1,
                    ],
                );
            }
        });
    }

    /** @param  array<string, mixed>  $skala */
    private function simpanNorma(string $kodeSkala, array $skala): void
    {
        $rentangDipakai = [];

        foreach ($skala['kelompok'] as $kodeKelompok => $kelompok) {
            $bulanMin = $kelompok['usia_bulan_min'];
            $bulanMax = $kelompok['usia_bulan_max'];
            $rentangDipakai[] = $bulanMin.'-'.$bulanMax;

            foreach ($kelompok['iq_per_total_rs'] as $totalRs => $iq) {
                NormCfit::updateOrCreate(
                    [
                        'skala' => $kodeSkala,
                        'usia_bulan_min' => $bulanMin,
                        'usia_bulan_max' => $bulanMax,
                        'total_rs' => (int) $totalRs,
                    ],
                    [
                        // Kolom tahun hanya untuk keterbacaan data lama; pencarian norma memakai kolom bulan.
                        'usia_min' => intdiv($bulanMin, 12),
                        'usia_max' => $bulanMax >= self::BULAN_TANPA_BATAS ? 99 : intdiv($bulanMax, 12),
                        'kelompok' => (string) $kodeKelompok,
                        'iq' => $iq,
                        'sumber' => $skala['sumber'],
                    ],
                );
            }

            // Nilai dari tabel manual resmi menggantikan placeholder untuk skor total yang ada di sini.
            foreach ($kelompok['iq_resmi_per_total_rs'] ?? [] as $totalRs => $iq) {
                NormCfit::updateOrCreate(
                    [
                        'skala' => $kodeSkala,
                        'usia_bulan_min' => $bulanMin,
                        'usia_bulan_max' => $bulanMax,
                        'total_rs' => (int) $totalRs,
                    ],
                    [
                        'usia_min' => intdiv($bulanMin, 12),
                        'usia_max' => $bulanMax >= self::BULAN_TANPA_BATAS ? 99 : intdiv($bulanMax, 12),
                        'kelompok' => (string) $kodeKelompok,
                        'iq' => $iq,
                        'sumber' => NormCfit::SUMBER_RESMI,
                    ],
                );
            }
        }

        // Kelompok yang tidak ada lagi di berkas (mis. pembagian usia diganti) dibuang agar tidak ikut dicocokkan.
        NormCfit::query()
            ->where('skala', $kodeSkala)
            ->get(['id', 'usia_bulan_min', 'usia_bulan_max'])
            ->reject(fn (NormCfit $baris) => in_array($baris->usia_bulan_min.'-'.$baris->usia_bulan_max, $rentangDipakai, true))
            ->each(fn (NormCfit $baris) => $baris->delete());
    }

    /**
     * Menolak berkas yang salah ketik sebelum apa pun disimpan, supaya tabel norma tidak setengah rusak.
     *
     * @param  array<string, mixed>  $data
     */
    private function pastikanBerkasValid(array $data): void
    {
        if (empty($data['skala']) || empty($data['klasifikasi'])) {
            throw new InvalidArgumentException('Norma CFIT: "skala" dan "klasifikasi" wajib ada.');
        }

        foreach ($data['skala'] as $kodeSkala => $skala) {
            if (empty($skala['label'])) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala}: \"label\" wajib diisi.");
            }

            if (! ($skala['aktif'] ?? false)) {
                continue;
            }

            if (! in_array($skala['sumber'] ?? null, [NormCfit::SUMBER_PLACEHOLDER, NormCfit::SUMBER_RESMI], true)) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala}: \"sumber\" harus \"placeholder\" atau \"resmi\".");
            }

            $totalMaks = $this->pastikanBatasSubtesValid($kodeSkala, $skala['batas_subtes'] ?? []);
            $this->pastikanKelompokValid($kodeSkala, $skala['kelompok'] ?? [], $totalMaks);
        }
    }

    /**
     * @param  array<string, mixed>  $batas
     * @return int jumlah seluruh soal (total RS tertinggi)
     */
    private function pastikanBatasSubtesValid(string $kodeSkala, array $batas): int
    {
        $total = 0;

        foreach (['1', '2', '3', '4'] as $nomor) {
            if (! isset($batas[$nomor]) || ! is_int($batas[$nomor]) || $batas[$nomor] < 1) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala}: batas_subtes {$nomor} harus bilangan bulat 1 atau lebih.");
            }

            $total += $batas[$nomor];
        }

        return $total;
    }

    /** @param  array<string, mixed>  $kelompokSkala */
    private function pastikanKelompokValid(string $kodeSkala, array $kelompokSkala, int $totalMaks): void
    {
        if ($kelompokSkala === []) {
            throw new InvalidArgumentException("Norma CFIT {$kodeSkala}: minimal satu kelompok usia wajib ada.");
        }

        $rentang = [];

        foreach ($kelompokSkala as $kode => $kelompok) {
            $min = $kelompok['usia_bulan_min'] ?? null;
            $max = $kelompok['usia_bulan_max'] ?? null;

            if (! is_int($min) || ! is_int($max) || $min < 0 || $min > $max || $max > self::BULAN_TANPA_BATAS) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala} kelompok {$kode}: usia_bulan_min dan usia_bulan_max wajib bilangan bulat (bulan), usia_bulan_min tidak boleh lebih besar, usia_bulan_max paling tinggi ".self::BULAN_TANPA_BATAS.'.');
            }

            if (strlen((string) $kode) > 10) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala} kelompok {$kode}: kunci kelompok paling panjang 10 karakter.");
            }

            $rentang[(string) $kode] = [$min, $max];

            $tabel = $kelompok['iq_per_total_rs'] ?? [];

            for ($totalRs = 0; $totalRs <= $totalMaks; $totalRs++) {
                if (! array_key_exists((string) $totalRs, $tabel)) {
                    throw new InvalidArgumentException("Norma CFIT {$kodeSkala} kelompok {$kode}: total RS {$totalRs} belum diisi.");
                }

                if (! is_int($tabel[(string) $totalRs]) || $tabel[(string) $totalRs] < 0) {
                    throw new InvalidArgumentException("Norma CFIT {$kodeSkala} kelompok {$kode}: IQ untuk total RS {$totalRs} harus bilangan bulat 0 atau lebih.");
                }
            }

            if (count($tabel) !== $totalMaks + 1) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala} kelompok {$kode}: harus tepat ".($totalMaks + 1)." angka (total RS 0 sampai {$totalMaks}).");
            }
        }

        $this->pastikanTidakTumpangTindih($kodeSkala, $rentang);
    }

    /**
     * Satu usia hanya boleh masuk satu kelompok, jika tidak IQ-nya bergantung urutan baris di database.
     *
     * @param  array<string, array{0: int, 1: int}>  $rentang
     */
    private function pastikanTidakTumpangTindih(string $kodeSkala, array $rentang): void
    {
        uasort($rentang, fn (array $a, array $b) => $a[0] <=> $b[0]);

        $sebelumnya = null;

        foreach ($rentang as $kode => [$min, $max]) {
            if ($sebelumnya !== null && $min <= $sebelumnya[2]) {
                throw new InvalidArgumentException("Norma CFIT {$kodeSkala}: kelompok {$sebelumnya[0]} dan {$kode} tumpang tindih (bulan {$min} masuk keduanya).");
            }

            $sebelumnya = [$kode, $min, $max];
        }
    }
}
