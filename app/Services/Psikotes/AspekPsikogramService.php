<?php

namespace App\Services\Psikotes;

use App\Models\AspectScore;
use App\Models\EppsScore;
use App\Models\TestParticipant;
use Illuminate\Validation\ValidationException;

/**
 * Menghitung dan menyimpan tujuh aspek psikogram sebagai nilai rumus.
 *
 * Mengikuti sheet MASTER: kolom "Psikogram (Rumus)" adalah rata-rata skala EPPS yang tidak dibulatkan,
 * kolom "Analisa Asesor" awalnya sama dengan rumus lalu boleh ditimpa asesor, dan tanda SR–ST pada laporan
 * diambil dari pembulatan nilai akhir (ROUND(x,0)). Karena itu nilai rumus tidak pernah diubah oleh revisi.
 */
class AspekPsikogramService
{
    public const KELOMPOK = 'psikogram';

    public const LABEL_TINGKAT = [
        EppsCalculator::SR => 'Sangat Rendah',
        EppsCalculator::R => 'Rendah',
        EppsCalculator::C => 'Sedang',
        EppsCalculator::T => 'Tinggi',
        EppsCalculator::ST => 'Sangat Tinggi',
    ];

    public function __construct(private EppsCalculator $epps) {}

    /**
     * Menghitung ulang nilai rumus ketujuh aspek dari hasil EPPS peserta lalu menyimpannya.
     *
     * Dipanggil saat peserta diserahkan ke asesor. Revisi yang sudah ada (bila ada) dipertahankan: nilai akhir
     * tetap mengikuti revisi, bukan rumus.
     *
     * @throws ValidationException bila kategori EPPS belum lengkap
     */
    public function hitungDanSimpan(TestParticipant $participant): void
    {
        foreach ($this->rataRataDariHasil($participant) as $kode => $rataRata) {
            $aspek = AspectScore::firstOrNew([
                'test_participant_id' => $participant->id,
                'kelompok' => self::KELOMPOK,
                'kode' => $kode,
            ]);

            $nilaiRumus = round($rataRata, 2);
            $nilaiAkhir = $aspek->nilai_revisi !== null ? (float) $aspek->nilai_revisi : $nilaiRumus;

            $aspek->nilai_rumus = $nilaiRumus;
            $aspek->label_rumus = $this->tingkatDari($rataRata);
            $aspek->nilai_akhir = $nilaiAkhir;
            $aspek->label_akhir = $this->tingkatDari($nilaiAkhir);
            $aspek->save();
        }
    }

    /** Tingkat SR, R, C, T, atau ST dari nilai skala (dibulatkan ke atas pada 0,5). */
    public function tingkatDari(float $nilai): string
    {
        return $this->epps->tingkat($this->epps->bulatkan($nilai));
    }

    /**
     * @return array<string, float> nama aspek => rata-rata skala sebelum dibulatkan
     *
     * @throws ValidationException bila ada variabel EPPS yang belum punya skala
     */
    private function rataRataDariHasil(TestParticipant $participant): array
    {
        $skalaPerVariabel = $participant->eppsResult?->scores()->with('variable')->get()
            ->mapWithKeys(fn (EppsScore $skor) => [$skor->variable->nama => $skor->skala])
            ->all() ?? [];

        $kurang = array_diff(
            array_merge(EppsCalculator::VARIABEL_NORMAL, EppsCalculator::VARIABEL_NILAI_TENGAH),
            array_keys($skalaPerVariabel),
        );

        if ($kurang !== []) {
            throw ValidationException::withMessages([
                'hasil' => 'Kategori EPPS belum lengkap: '.implode(', ', $kurang).'.',
            ]);
        }

        return $this->epps->aspekRataRata($skalaPerVariabel);
    }
}
