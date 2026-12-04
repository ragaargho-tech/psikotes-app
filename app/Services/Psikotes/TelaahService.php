<?php

namespace App\Services\Psikotes;

use App\Models\AspectScore;
use App\Models\AuditLog;
use App\Models\LabSetting;
use App\Models\Psychologist;
use App\Models\Report;
use App\Models\Revision;
use App\Models\TestParticipant;
use App\Models\User;
use App\Services\Psikotes\Concerns\MemeriksaVersiPeserta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur status peserta dan revisi nilai oleh asesor.
 *
 * Alur: draf → siap_ditelaah → ditelaah → final. Final terkunci; membukanya kembali wajib bercatatan.
 * Hak akses diperiksa di Policy (controller). Layanan ini menjaga keadaan data: status yang sah, versi data
 * yang tidak usang, dan nilai asli yang tidak pernah ditimpa (revisi hanya mengisi nilai_revisi dan nilai_akhir).
 */
class TelaahService
{
    use MemeriksaVersiPeserta;

    public function __construct(private AspekPsikogramService $aspek) {}

    /**
     * Operator atau skorer menyerahkan peserta ke asesor. Nilai rumus tujuh aspek dihitung saat ini.
     *
     * @throws ValidationException bila hasil belum lengkap, status salah, atau data sudah berubah
     */
    public function serahkan(TestParticipant $participant, User $user, string $versi): void
    {
        $this->dalamTransaksi($participant, [TestParticipant::STATUS_DRAF], $versi, function (TestParticipant $terkunci) use ($user) {
            $this->pastikanHasilLengkap($terkunci);
            $this->aspek->hitungDanSimpan($terkunci);

            $this->ubahStatus($terkunci, TestParticipant::STATUS_SIAP_DITELAAH, $user, 'serahkan_ditelaah');
        });
    }

    /**
     * Asesor menandai peserta selesai ditelaah.
     *
     * @throws ValidationException
     */
    public function tandaiDitelaah(TestParticipant $participant, User $user, string $versi): void
    {
        $this->dalamTransaksi($participant, [TestParticipant::STATUS_SIAP_DITELAAH], $versi, function (TestParticipant $terkunci) use ($user) {
            $this->ubahStatus($terkunci, TestParticipant::STATUS_DITELAAH, $user, 'tandai_ditelaah');
        });
    }

    /**
     * Asesor merevisi satu aspek psikogram. Nilai rumus tetap; nilai revisi dan nilai akhir yang berubah.
     * Laporan memakai nilai akhir.
     *
     * @param  string  $kode  nama aspek (kunci EppsCalculator::ASPEK)
     * @param  int  $nilaiBaru  skala 1–5
     *
     * @throws ValidationException
     */
    public function revisi(TestParticipant $participant, User $user, string $kode, int $nilaiBaru, string $alasan, string $versi): void
    {
        $statusBoleh = [TestParticipant::STATUS_SIAP_DITELAAH, TestParticipant::STATUS_DITELAAH];

        $this->dalamTransaksi($participant, $statusBoleh, $versi, function (TestParticipant $terkunci) use ($user, $kode, $nilaiBaru, $alasan) {
            $aspek = AspectScore::query()
                ->where('test_participant_id', $terkunci->id)
                ->where('kelompok', AspekPsikogramService::KELOMPOK)
                ->where('kode', $kode)
                ->lockForUpdate()
                ->first();

            if ($aspek === null) {
                throw ValidationException::withMessages(['kode' => 'Aspek tidak ditemukan untuk peserta ini.']);
            }

            $nilaiLama = (float) $aspek->nilai_akhir;
            if ($nilaiLama === (float) $nilaiBaru) {
                throw ValidationException::withMessages(['nilai_baru' => 'Nilai baru sama dengan nilai akhir saat ini.']);
            }

            $labelBaru = $this->aspek->tingkatDari((float) $nilaiBaru);

            Revision::create([
                'test_participant_id' => $terkunci->id,
                'user_id' => $user->id,
                'kelompok' => AspekPsikogramService::KELOMPOK,
                'kode' => $kode,
                'nilai_lama' => number_format($nilaiLama, 2, '.', '').' ('.$aspek->label_akhir.')',
                'nilai_baru' => $nilaiBaru.' ('.$labelBaru.')',
                'alasan' => $alasan,
            ]);

            $aspek->update([
                'nilai_revisi' => $nilaiBaru,
                'label_revisi' => $labelBaru,
                'nilai_akhir' => $nilaiBaru,
                'label_akhir' => $labelBaru,
            ]);

            $terkunci->touch();

            AuditLog::create([
                'user_id' => $user->id,
                'aksi' => 'revisi_aspek',
                'tabel' => 'aspect_scores',
                'record_id' => $aspek->id,
                'data_lama' => ['kode' => $kode, 'nilai_akhir' => $nilaiLama],
                'data_baru' => ['kode' => $kode, 'nilai_akhir' => $nilaiBaru],
            ]);
        });
    }

    /**
     * Kalimat pembuka kesimpulan (mengikuti contoh di template) sebagai bahan awal asesor.
     * Hanya dipakai untuk mengisi formulir saat kesimpulan belum ada; tidak disimpan otomatis.
     */
    public function drafKesimpulan(TestParticipant $participant): string
    {
        $participant->loadMissing(['student', 'cfitResult']);
        $iq = $participant->cfitResult?->iq_manual;
        $kategori = app(HasilInputService::class)->kategoriIq($iq);

        return 'Berdasarkan hasil pemeriksaan psikologi saat ini menunjukkan bahwa Ananda '.($participant->student?->nama ?? '...')
            .' memiliki skor IQ sebesar '.($iq ?? '...').' (berdasarkan norma CFIT). Skor ini termasuk dalam kategori '
            .($kategori !== null ? mb_strtolower(str_replace(' - ', '-', $kategori)) : '...').'. ';
    }

    /**
     * Asesor mengisi atau mengubah kesimpulan laporan. Hanya sebelum final.
     *
     * @throws ValidationException
     */
    public function simpanKesimpulan(TestParticipant $participant, User $user, string $kesimpulan, string $versi): void
    {
        $statusBoleh = [TestParticipant::STATUS_SIAP_DITELAAH, TestParticipant::STATUS_DITELAAH];

        $this->dalamTransaksi($participant, $statusBoleh, $versi, function (TestParticipant $terkunci) use ($user, $kesimpulan) {
            $laporan = Report::firstOrNew(['test_participant_id' => $terkunci->id]);
            $adaSebelumnya = filled($laporan->kesimpulan);

            $laporan->kesimpulan = $kesimpulan;
            $laporan->save();

            $terkunci->touch();

            // Isi kesimpulan memuat nama siswa, jadi log hanya mencatat bahwa kesimpulan diubah.
            AuditLog::create([
                'user_id' => $user->id,
                'aksi' => 'simpan_kesimpulan',
                'tabel' => 'reports',
                'record_id' => $laporan->id,
                'data_lama' => ['ada_kesimpulan' => $adaSebelumnya],
                'data_baru' => ['ada_kesimpulan' => true, 'panjang' => mb_strlen($kesimpulan)],
            ]);
        });
    }

    /**
     * Asesor menyetujui hasil telaah. Status menjadi final dan data terkunci.
     *
     * Kesimpulan wajib sudah diisi. Data penutup (psikolog, kepala lab, NIP, kota) disalin ke laporan saat ini
     * sehingga laporan final tidak ikut berubah bila pengaturan lab diganti kemudian. Psikolog pemeriksa diambil
     * dari sesi tes; bila sesi belum punya psikolog, dipakai data psikolog milik asesor yang menyetujui.
     *
     * @throws ValidationException
     */
    public function setujui(TestParticipant $participant, User $user, string $versi): void
    {
        $this->dalamTransaksi($participant, [TestParticipant::STATUS_DITELAAH], $versi, function (TestParticipant $terkunci) use ($user) {
            $laporan = Report::firstOrNew(['test_participant_id' => $terkunci->id]);

            if (blank($laporan->kesimpulan)) {
                throw ValidationException::withMessages([
                    'kesimpulan' => 'Isi kesimpulan asesor terlebih dahulu sebelum menyetujui laporan.',
                ]);
            }

            $lab = LabSetting::aktif();

            $laporan->fill([
                'psychologist_id' => $terkunci->testSession->psychologist_id
                    ?? Psychologist::where('user_id', $user->id)->value('id'),
                'kepala_lab_nama' => $lab->kepala_lab_nama,
                'kepala_lab_nip' => $lab->kepala_lab_nip,
                'kota' => $lab->kota,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ])->save();

            $this->ubahStatus($terkunci, TestParticipant::STATUS_FINAL, $user, 'setujui_final');
        });
    }

    /**
     * Asesor membuka kembali data final dengan catatan. Persetujuan sebelumnya dicabut dan status kembali ditelaah.
     *
     * @throws ValidationException
     */
    public function bukaKembali(TestParticipant $participant, User $user, string $catatan, string $versi): void
    {
        $this->dalamTransaksi($participant, [TestParticipant::STATUS_FINAL], $versi, function (TestParticipant $terkunci) use ($user, $catatan) {
            $persetujuanLama = Report::where('test_participant_id', $terkunci->id)->first();

            Report::where('test_participant_id', $terkunci->id)->update(['approved_by' => null, 'approved_at' => null]);

            $this->ubahStatus($terkunci, TestParticipant::STATUS_DITELAAH, $user, 'buka_kembali_final', [
                'catatan' => $catatan,
                'disetujui_oleh_sebelumnya' => $persetujuanLama?->approved_by,
            ]);
        });
    }

    /**
     * Menjalankan perubahan di dalam transaksi pada baris peserta yang dikunci, setelah memastikan status
     * dan versi data masih sesuai dengan yang dilihat pengguna.
     *
     * @param  array<int, string>  $statusBoleh
     * @param  callable(TestParticipant): void  $perubahan
     *
     * @throws ValidationException
     */
    private function dalamTransaksi(TestParticipant $participant, array $statusBoleh, string $versi, callable $perubahan): void
    {
        DB::transaction(function () use ($participant, $statusBoleh, $versi, $perubahan) {
            $terkunci = TestParticipant::query()->whereKey($participant->id)->lockForUpdate()->firstOrFail();

            $this->cekVersi($terkunci, $versi);

            if (! in_array($terkunci->status, $statusBoleh, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Aksi ini tidak bisa dilakukan pada status "'.$terkunci->labelStatus().'".',
                ]);
            }

            $perubahan($terkunci);
        });
    }

    /**
     * Mengubah status dan mencatat audit log. Log hanya berisi status dan kode, tanpa nama atau NISN siswa.
     *
     * @param  array<string, mixed>  $tambahanLog
     */
    private function ubahStatus(TestParticipant $terkunci, string $statusBaru, User $user, string $aksi, array $tambahanLog = []): void
    {
        $statusLama = $terkunci->status;

        $terkunci->update(['status' => $statusBaru]);

        AuditLog::create([
            'user_id' => $user->id,
            'aksi' => $aksi,
            'tabel' => 'test_participants',
            'record_id' => $terkunci->id,
            'data_lama' => ['status' => $statusLama],
            'data_baru' => ['status' => $statusBaru] + $tambahanLog,
        ]);
    }

    /**
     * Penyerahan hanya sah bila keempat hasil tes sudah tersimpan.
     *
     * @throws ValidationException
     */
    private function pastikanHasilLengkap(TestParticipant $participant): void
    {
        $kurang = array_keys(array_filter([
            'CFIT' => $participant->cfitResult()->exists(),
            'EPPS' => $participant->eppsResult()->exists(),
            'gaya belajar' => $participant->learningStyleResult()->exists(),
            'minat' => $participant->interestResult()->exists(),
        ], fn (bool $ada) => ! $ada));

        if ($kurang !== []) {
            throw ValidationException::withMessages([
                'hasil' => 'Hasil belum lengkap, belum bisa diserahkan: '.implode(', ', $kurang).'.',
            ]);
        }
    }
}
