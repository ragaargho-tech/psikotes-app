<?php

namespace Database\Seeders;

use App\Models\ClassRoom;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DummyEntrySeeder extends Seeder
{
    /** Membuat satu peserta berstatus draf agar form entri hasil bisa langsung dicoba. */
    public function run(): void
    {
        if (! App::environment(['local', 'testing'])) {
            return;
        }

        $sekolah = School::firstOrCreate(['nama' => 'SMA Dummy'], ['alamat' => 'Alamat dummy']);
        $kelas = ClassRoom::firstOrCreate(['school_id' => $sekolah->id, 'nama' => 'X-A'], ['tingkat' => 'X']);
        $siswa = Student::firstOrCreate(
            ['school_id' => $sekolah->id, 'nis' => '0001'],
            ['class_id' => $kelas->id, 'nisn' => '0000000001', 'nama' => 'Siswa Dummy', 'jenis_kelamin' => 'L'],
        );
        $sesi = TestSession::firstOrCreate(
            ['school_id' => $sekolah->id, 'tanggal' => now()->toDateString(), 'sesi' => 'Dummy'],
            ['ruang' => 'Lab 1', 'tester' => 'Tester Dummy', 'skorer' => 'Skorer Dummy'],
        );

        TestParticipant::firstOrCreate(
            ['test_session_id' => $sesi->id, 'student_id' => $siswa->id],
            ['no_urut' => 1, 'status' => TestParticipant::STATUS_DRAF],
        );
    }
}
