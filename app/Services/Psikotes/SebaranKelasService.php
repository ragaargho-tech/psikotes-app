<?php

namespace App\Services\Psikotes;

use App\Models\Category;
use App\Models\TestParticipant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan sebaran data per kelas untuk layar telaah asesor.
 *
 * Dihitung dengan query agregat (GROUP BY) supaya tetap ringan walau pesertanya banyak. Hanya peserta yang
 * sudah diserahkan ke asesor yang dihitung pada sebaran IQ dan rata-rata aspek; hitungan status memuat semuanya.
 */
class SebaranKelasService
{
    /** Nama kelompok untuk siswa yang belum punya kelas (students.class_id boleh kosong). */
    public const TANPA_KELAS = 'Tanpa kelas';

    /**
     * @return array{
     *     kategori_iq: array<int, string>,
     *     aspek: array<int, string>,
     *     baris: array<int, array{kelas: string, total: int, status: array<string, int>, iq: array<string, int>, aspek: array<string, float|null>}>,
     *     total_status: array<string, int>
     * }
     */
    public function ringkasan(?int $sekolahId = null, ?int $kelasId = null): array
    {
        $kategoriIq = Category::query()->domain('iq')->pluck('label')->all();
        $aspek = array_keys(EppsCalculator::ASPEK);

        $baris = [];
        $siapkanBaris = function (?int $idKelas, ?string $namaKelas) use (&$baris, $kategoriIq, $aspek): string {
            $kunci = (string) ($idKelas ?? 0);
            $baris[$kunci] ??= [
                'kelas' => $namaKelas ?? self::TANPA_KELAS,
                'total' => 0,
                'status' => array_fill_keys(array_keys(TestParticipant::LABEL_STATUS), 0),
                'iq' => array_fill_keys($kategoriIq, 0),
                'aspek' => array_fill_keys($aspek, null),
            ];

            return $kunci;
        };

        foreach ($this->hitungPerStatus($sekolahId, $kelasId) as $data) {
            $kunci = $siapkanBaris($data->class_id, $data->kelas);
            $baris[$kunci]['status'][$data->status] = (int) $data->jumlah;
            $baris[$kunci]['total'] += (int) $data->jumlah;
        }

        foreach ($this->hitungPerKategoriIq($sekolahId, $kelasId) as $data) {
            $kunci = $siapkanBaris($data->class_id, $data->kelas);
            $baris[$kunci]['iq'][$data->label] = (int) $data->jumlah;
        }

        foreach ($this->hitungRataRataAspek($sekolahId, $kelasId) as $data) {
            $kunci = $siapkanBaris($data->class_id, $data->kelas);
            $baris[$kunci]['aspek'][$data->kode] = round((float) $data->rata_rata, 2);
        }

        uasort($baris, fn (array $a, array $b) => [$a['kelas'] === self::TANPA_KELAS, $a['kelas']] <=> [$b['kelas'] === self::TANPA_KELAS, $b['kelas']]);

        $totalStatus = array_fill_keys(array_keys(TestParticipant::LABEL_STATUS), 0);
        foreach ($baris as $isi) {
            foreach ($isi['status'] as $status => $jumlah) {
                $totalStatus[$status] += $jumlah;
            }
        }

        return [
            'kategori_iq' => $kategoriIq,
            'aspek' => $aspek,
            'baris' => array_values($baris),
            'total_status' => $totalStatus,
        ];
    }

    /** @return Collection<int, object> */
    private function hitungPerStatus(?int $sekolahId, ?int $kelasId)
    {
        return $this->dasar($sekolahId, $kelasId)
            ->select('s.class_id', 'c.nama as kelas', 'p.status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('s.class_id', 'c.nama', 'p.status')
            ->get();
    }

    /** @return Collection<int, object> */
    private function hitungPerKategoriIq(?int $sekolahId, ?int $kelasId)
    {
        return $this->dasar($sekolahId, $kelasId)
            ->whereIn('p.status', TestParticipant::STATUS_UNTUK_ASESOR)
            ->join('cfit_results as cf', 'cf.test_participant_id', '=', 'p.id')
            ->join('categories as kat', function ($join) {
                $join->where('kat.domain', 'iq')
                    ->whereRaw('(kat.batas_bawah IS NULL OR cf.iq_manual >= kat.batas_bawah)')
                    ->whereRaw('(kat.batas_atas IS NULL OR cf.iq_manual <= kat.batas_atas)');
            })
            ->select('s.class_id', 'c.nama as kelas', 'kat.label', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('s.class_id', 'c.nama', 'kat.label')
            ->get();
    }

    /** @return Collection<int, object> */
    private function hitungRataRataAspek(?int $sekolahId, ?int $kelasId)
    {
        return $this->dasar($sekolahId, $kelasId)
            ->whereIn('p.status', TestParticipant::STATUS_UNTUK_ASESOR)
            ->join('aspect_scores as a', function ($join) {
                $join->on('a.test_participant_id', '=', 'p.id')->where('a.kelompok', AspekPsikogramService::KELOMPOK);
            })
            ->select('s.class_id', 'c.nama as kelas', 'a.kode', DB::raw('AVG(a.nilai_akhir) as rata_rata'))
            ->groupBy('s.class_id', 'c.nama', 'a.kode')
            ->get();
    }

    private function dasar(?int $sekolahId, ?int $kelasId): Builder
    {
        return DB::table('test_participants as p')
            ->join('students as s', 's.id', '=', 'p.student_id')
            ->leftJoin('classes as c', 'c.id', '=', 's.class_id')
            ->when($sekolahId, fn (Builder $query) => $query->where('s.school_id', $sekolahId))
            ->when($kelasId, fn (Builder $query) => $query->where('s.class_id', $kelasId));
    }
}
