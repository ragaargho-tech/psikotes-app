<?php

namespace App\Services\Psikotes;

use App\Models\CfitResult;
use App\Models\TestParticipant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Penanda isian janggal untuk asesor.
 *
 * Sementara dibuat manual: penanda hanya membaca isian skorer apa adanya (konsistensi EPPS dan minat yang
 * diketik, jumlah gaya belajar, IQ), tanpa menghitung aturan baru. Contoh di Contoh_Tabulasi_DUMMY memakai
 * nilai konsistensi yang sama (Cukup Jujur, Pembohong; Tinggi, Sedang, Rendah). Daftar nilai yang dianggap
 * janggal ada di dua konstanta di bawah supaya mudah diubah bila lab memutuskan lain.
 */
class PenandaJanggalService
{
    /** Konsistensi EPPS yang diberi penanda (skenario 5 di PROJECT_CONTEXT). */
    public const KONSISTENSI_EPPS_JANGGAL = ['Pembohong', 'Sangat Pembohong'];

    /** Konsistensi minat yang diberi penanda (RIASEC: tafsir kombinasi hanya dipakai bila Tinggi atau Sedang). */
    public const KONSISTENSI_MINAT_JANGGAL = ['Rendah'];

    /**
     * Daftar penanda satu peserta. Relasi hasil sebaiknya sudah dimuat (eager loading) oleh pemanggil.
     *
     * @return array<string, string> kode penanda => pesan untuk asesor
     */
    public function untuk(TestParticipant $participant): array
    {
        $penanda = [];

        $cfit = $participant->cfitResult;
        if ($cfit?->iq_manual === null) {
            $penanda['iq_kosong'] = 'IQ belum diisi.';
        } elseif ($cfit->iq_sumber === CfitResult::IQ_NORMA_PLACEHOLDER) {
            // Pengaman: IQ dari norma sementara tidak boleh lolos tanpa diketahui asesor.
            $penanda['iq_norma_sementara'] = 'IQ dihitung dari norma CFIT sementara (placeholder), bukan norma resmi.';
        }

        $epps = $participant->eppsResult;
        if ($epps === null) {
            $penanda['epps_kosong'] = 'Hasil EPPS belum diisi.';
        } elseif (in_array($epps->konsistensi_kategori, self::KONSISTENSI_EPPS_JANGGAL, true)) {
            $penanda['epps_konsistensi'] = "Konsistensi EPPS rendah ({$epps->konsistensi_kategori}).";
        }

        $gaya = $participant->learningStyleResult;
        if ($gaya === null) {
            $penanda['gaya_kosong'] = 'Gaya belajar belum diisi.';
        } else {
            $total = (int) $gaya->visual + (int) $gaya->auditori + (int) $gaya->kinestetik;
            if ($total !== GayaBelajarCalculator::TOTAL) {
                $penanda['gaya_total'] = 'Jumlah gaya belajar '.$total.', seharusnya '.GayaBelajarCalculator::TOTAL.'.';
            }
        }

        $minat = $participant->interestResult;
        if ($minat === null) {
            $penanda['minat_kosong'] = 'Minat belum diisi.';
        } elseif (in_array($minat->konsistensi, self::KONSISTENSI_MINAT_JANGGAL, true)) {
            $penanda['minat_konsistensi'] = "Konsistensi minat rendah ({$minat->konsistensi}).";
        }

        return $penanda;
    }

    /**
     * Membatasi query ke peserta yang punya minimal satu penanda. Aturannya sama dengan untuk(), ditulis
     * sebagai query supaya filter tetap bekerja bersama paginasi.
     *
     * @param  Builder<TestParticipant>  $query
     * @return Builder<TestParticipant>
     */
    public function hanyaYangBerpenanda(Builder $query): Builder
    {
        return $query->where(function (Builder $kondisi) {
            $kondisi
                ->whereDoesntHave('cfitResult', fn (Builder $hasil) => $hasil->whereNotNull('iq_manual'))
                ->orWhereHas('cfitResult', fn (Builder $hasil) => $hasil->where('iq_sumber', CfitResult::IQ_NORMA_PLACEHOLDER))
                ->orWhereDoesntHave('eppsResult')
                ->orWhereHas('eppsResult', fn (Builder $hasil) => $hasil->whereIn('konsistensi_kategori', self::KONSISTENSI_EPPS_JANGGAL))
                ->orWhereDoesntHave('learningStyleResult')
                ->orWhereHas('learningStyleResult', fn (Builder $hasil) => $hasil->whereRaw(
                    'COALESCE(visual, 0) + COALESCE(auditori, 0) + COALESCE(kinestetik, 0) <> ?',
                    [GayaBelajarCalculator::TOTAL],
                ))
                ->orWhereDoesntHave('interestResult')
                ->orWhereHas('interestResult', fn (Builder $hasil) => $hasil->whereIn('konsistensi', self::KONSISTENSI_MINAT_JANGGAL));
        });
    }
}
