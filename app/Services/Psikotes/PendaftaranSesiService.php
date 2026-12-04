<?php

namespace App\Services\Psikotes;

use App\Models\CfitResult;
use App\Models\EppsResult;
use App\Models\InterestResult;
use App\Models\LearningStyleResult;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengatur tanggal Sesi 1 dan Sesi 2 seorang siswa. Setiap tanggal disimpan sebagai TestSession (institusi, tanggal,
 * nomor sesi), lalu siswa didaftarkan sebagai TestParticipant di sesi itu. Siswa yang sudah punya hasil atau sudah
 * diserahkan tidak bisa dipindah atau dilepas, supaya data hasil tidak berpindah sesi tanpa sengaja.
 */
class PendaftaranSesiService
{
    public const NOMOR_SESI = ['1', '2'];

    /** Mengembalikan peserta sesi yang sudah ada (null bila belum terdaftar). */
    public function pesertaSesi(Student $siswa, string $nomor): ?TestParticipant
    {
        return TestParticipant::with('testSession')
            ->where('student_id', $siswa->id)
            ->whereHas('testSession', fn ($q) => $q->where('sesi', $nomor)->where('school_id', $siswa->school_id))
            ->first();
    }

    /** Tanggal sesi siswa, atau null bila belum terdaftar. */
    public function tanggalSesi(Student $siswa, string $nomor): ?Carbon
    {
        return $this->pesertaSesi($siswa, $nomor)?->testSession?->tanggal;
    }

    /**
     * @throws InvalidArgumentException bila pendaftaran tidak boleh diubah
     */
    public function aturTanggal(Student $siswa, string $nomor, ?string $tanggal): ?TestParticipant
    {
        $peserta = $this->pesertaSesi($siswa, $nomor);

        if ($tanggal === null) {
            if ($peserta !== null) {
                $this->pastikanBisaDiubah($peserta);
                $peserta->delete();
            }

            return null;
        }

        $sesi = TestSession::firstOrCreate([
            'school_id' => $siswa->school_id,
            'tanggal' => $tanggal,
            'sesi' => $nomor,
        ]);

        if ($peserta === null) {
            return TestParticipant::create([
                'test_session_id' => $sesi->id,
                'student_id' => $siswa->id,
                'no_urut' => $this->noUrutBerikut($sesi),
                'status' => TestParticipant::STATUS_DRAF,
            ]);
        }

        if ($peserta->test_session_id === $sesi->id) {
            return $peserta;
        }

        $this->pastikanBisaDiubah($peserta);
        $peserta->update([
            'test_session_id' => $sesi->id,
            'no_urut' => $this->noUrutBerikut($sesi),
        ]);

        return $peserta;
    }

    /**
     * Mengubah tanggal tes siswa. Pendaftaran sesi yang sudah ada ikut pindah ke tanggal baru. Tanggal dikosongkan
     * hanya bila siswa belum terdaftar di sesi mana pun.
     *
     * @throws InvalidArgumentException
     */
    public function aturTanggalTes(Student $siswa, ?string $tanggal): void
    {
        $terdaftar = $this->pesertaSesi($siswa, '1') ?? $this->pesertaSesi($siswa, '2');

        if ($tanggal === null && $terdaftar !== null) {
            throw new InvalidArgumentException('Lepas siswa dari Sesi 1 atau Sesi 2 dulu sebelum mengosongkan tanggal tes.');
        }

        DB::transaction(function () use ($siswa, $tanggal) {
            $siswa->update(['tanggal_tes' => $tanggal]);

            if ($tanggal === null) {
                return;
            }

            foreach (self::NOMOR_SESI as $nomor) {
                if ($this->pesertaSesi($siswa, $nomor) !== null) {
                    $this->aturTanggal($siswa, $nomor, $tanggal);
                }
            }
        });
    }

    /**
     * Centang Sesi 1 atau Sesi 2. Mendaftarkan memakai tanggal tes siswa; melepas menghapus pendaftaran draf.
     *
     * @throws InvalidArgumentException
     */
    public function aturCentang(Student $siswa, string $nomor, bool $dicentang): void
    {
        if (! $dicentang) {
            $this->aturTanggal($siswa, $nomor, null);

            return;
        }

        if ($siswa->tanggal_tes === null) {
            throw new InvalidArgumentException('Isi Tanggal Tes siswa dulu sebelum mencentang sesi.');
        }

        $this->aturTanggal($siswa, $nomor, $siswa->tanggal_tes->format('Y-m-d'));
    }

    private function pastikanBisaDiubah(TestParticipant $peserta): void
    {
        $adaHasil = CfitResult::where('test_participant_id', $peserta->id)->exists()
            || EppsResult::where('test_participant_id', $peserta->id)->exists()
            || LearningStyleResult::where('test_participant_id', $peserta->id)->exists()
            || InterestResult::where('test_participant_id', $peserta->id)->exists()
            || $peserta->aspectScores()->exists()
            || $peserta->revisions()->exists();

        if ($peserta->status !== TestParticipant::STATUS_DRAF || $adaHasil) {
            throw new InvalidArgumentException('Pendaftaran sesi ini tidak bisa diubah karena siswa sudah punya hasil atau sudah diserahkan.');
        }
    }

    private function noUrutBerikut(TestSession $sesi): int
    {
        return (int) TestParticipant::where('test_session_id', $sesi->id)->max('no_urut') + 1;
    }
}
