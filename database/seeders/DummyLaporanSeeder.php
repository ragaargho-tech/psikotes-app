<?php

namespace Database\Seeders;

use App\Models\CfitScale;
use App\Models\ClassRoom;
use App\Models\LabSetting;
use App\Models\Psychologist;
use App\Models\Report;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Services\Psikotes\AspekPsikogramService;
use App\Services\Psikotes\HasilInputService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

/**
 * Satu peserta dummy berstatus Final beserta pengaturan lab dummy, agar cetak laporan PDF bisa langsung dicoba.
 * Isinya meniru contoh di Template_Laporan_Psikotes_DUMMY.docx. Hanya untuk local/testing.
 */
class DummyLaporanSeeder extends Seeder
{
    public const NAMA_SISWA = 'Siswa Dummy Final';

    public function run(HasilInputService $hasil, AspekPsikogramService $aspek): void
    {
        if (! App::environment(['local', 'testing'])) {
            return;
        }

        $asesor = User::role('asesor')->first() ?? User::query()->first();
        if ($asesor === null) {
            return;
        }

        if (! LabSetting::query()->exists()) {
            LabSetting::create([
                'kepala_lab_nama' => 'Nama Kepala Lab Dummy, S.Psi., M.Si',
                'kepala_lab_nip' => '000000000000000000',
                'kota' => 'Malang',
                'tujuan_tes_bawaan' => 'Psikotes SMK',
            ]);
        }

        $sekolah = School::firstOrCreate(['nama' => 'SMA Dummy'], ['alamat' => 'Alamat dummy']);
        $kelas = ClassRoom::firstOrCreate(['school_id' => $sekolah->id, 'nama' => 'X-A'], ['tingkat' => 'X']);
        $siswa = Student::firstOrCreate(
            ['school_id' => $sekolah->id, 'nis' => '0099'],
            ['class_id' => $kelas->id, 'nisn' => '0000000099', 'nama' => self::NAMA_SISWA, 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2009-05-22'],
        );
        $sesi = TestSession::firstOrCreate(
            ['school_id' => $sekolah->id, 'tanggal' => '2024-07-23', 'sesi' => 'Dummy laporan'],
            ['ruang' => 'Lab 1', 'tujuan' => 'Psikotes SMK', 'psychologist_id' => Psychologist::query()->whereNotNull('sipp')->orderBy('id')->value('id')],
        );
        $peserta = TestParticipant::firstOrCreate(
            ['test_session_id' => $sesi->id, 'student_id' => $siswa->id],
            ['no_urut' => 99, 'status' => TestParticipant::STATUS_DRAF],
        );

        if ($peserta->status === TestParticipant::STATUS_FINAL) {
            return;
        }

        $hasil->simpan($peserta, [
            'versi' => $peserta->updated_at->format('Y-m-d H:i:s'),
            'cfit' => ['skala' => CfitScale::SKALA_3, 'subtes_1' => 9, 'subtes_2' => 8, 'subtes_3' => 7, 'subtes_4' => 6, 'iq_manual' => 101],
            'epps' => [
                'skor_match' => 11,
                'kode_norma' => 1,
                'kategori' => [
                    'ach' => 'Tinggi', 'def' => 'Sedang', 'ord' => 'Sedang', 'exh' => 'Sedang', 'aut' => 'Sedang',
                    'aff' => 'Sedang', 'int' => 'Sedang', 'suc' => 'Tinggi', 'dom' => 'Sedang', 'aba' => 'Sedang',
                    'nur' => 'Sedang', 'chg' => 'Tinggi', 'end' => 'Sedang', 'het' => 'Sedang', 'agg' => 'Tinggi',
                ],
            ],
            'gaya' => ['visual' => 14, 'auditori' => 9, 'kinestetik' => 7],
            'minat' => [
                'minat_1' => 'S', 'minat_2' => 'I', 'minat_3' => 'E', 'konsistensi' => 'Tinggi',
                'gambaran_profil' => 'Ananda dengan profil minat ini menyukai aktivitas yang melibatkan berelasi, berkomunikasi dan mengajar orang. Mereka dilambangkan dengan keterampilan sosial dan kebutuhan untuk interaksi sosial. Pekerjaannya sering melibatkan membantu atau memberikan layanan kepada orang lain.',
                'contoh_profesi' => 'Guru, Terapis, Tour Guide, Perawat, Hakim, Konselor, Psikolog, Sejarawan, Pekerja Sosial, dan pekerjaan lain yang sejenis.',
            ],
        ], $asesor);

        $aspek->hitungDanSimpan($peserta->fresh());

        Report::updateOrCreate(['test_participant_id' => $peserta->id], [
            'psychologist_id' => $sesi->psychologist_id,
            'kepala_lab_nama' => LabSetting::aktif()->kepala_lab_nama,
            'kepala_lab_nip' => LabSetting::aktif()->kepala_lab_nip,
            'kota' => LabSetting::aktif()->kota,
            'kesimpulan' => 'Berdasarkan hasil pemeriksaan psikologi saat ini menunjukkan bahwa Ananda '.self::NAMA_SISWA.' memiliki skor IQ sebesar 101 (berdasarkan norma CFIT). Skor ini termasuk dalam kategori rata-rata. Artinya bahwa perkembangan kecerdasan ananda setara rata-rata siswa seusianya. Ananda secara umum memiliki kemampuan yang cukup baik dalam menangkap dan memahami informasi yang ia terima. Dalam performa belajar, ananda termasuk pribadi yang memiliki motivasi belajar yang baik. Dalam hal kepribadian, ananda cukup mampu menyesuaikan diri dan berinteraksi dengan lingkungan sosial, hanya saja ananda perlu meningkatkan kemampuan mengendalikan emosi manakala menghadapi situasi yang kurang sesuai dengan yang ia harapkan.',
            'approved_by' => $asesor->id,
            'approved_at' => '2024-07-30 10:00:00',
        ]);

        $peserta->update(['status' => TestParticipant::STATUS_FINAL]);
    }
}
