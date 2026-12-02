<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClassRoom;
use App\Models\EppsVariable;
use App\Models\LookupText;
use App\Models\NormCfit;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_referensi_twice_does_not_duplicate_rows(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $this->seed(ReferenceDataSeeder::class);

        $this->assertSame(7, Category::where('domain', 'iq')->count());
        $this->assertSame(5, Category::where('domain', 'epps')->count());
        $this->assertSame(15, EppsVariable::count());
        $this->assertSame(9, LookupText::count());
    }

    public function test_norms_cfit_stays_empty_after_seeding(): void
    {
        $this->seed(ReferenceDataSeeder::class);

        $this->assertSame(0, NormCfit::count());
    }

    public function test_same_student_cannot_join_one_session_twice(): void
    {
        $school = School::create(['nama' => 'SMA Uji', 'alamat' => 'Jl. Contoh']);
        $kelas = ClassRoom::create(['school_id' => $school->id, 'nama' => 'XI IPA 1', 'tingkat' => 'XI']);
        $siswa = Student::create([
            'school_id' => $school->id,
            'class_id' => $kelas->id,
            'nis' => '001',
            'nama' => 'Siswa Dummy',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2008-01-01',
        ]);
        $sesi = TestSession::create([
            'school_id' => $school->id,
            'tanggal' => '2026-12-01',
            'ruang' => 'Lab 1',
            'sesi' => 1,
        ]);

        TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'no_urut' => 1,
        ]);

        $this->expectException(QueryException::class);

        TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'no_urut' => 2,
        ]);
    }
}
