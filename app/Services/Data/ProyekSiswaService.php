<?php

namespace App\Services\Data;

use App\Models\Project;
use App\Models\Student;
use InvalidArgumentException;

/** Mengatur projek siswa secara massal. Dipakai bersama oleh halaman Siswa dan Sesi tes. */
class ProyekSiswaService
{
    /**
     * Memasukkan siswa ke satu projek, atau mengeluarkannya bila $projek null.
     * Siswa hanya boleh masuk projek dari institusinya sendiri.
     *
     * @param  list<int>  $idSiswa
     * @return int jumlah siswa yang diperbarui
     *
     * @throws InvalidArgumentException bila ada siswa dari institusi lain
     */
    public function aturProjek(array $idSiswa, ?Project $projek): int
    {
        if ($projek !== null && Student::whereIn('id', $idSiswa)->where('school_id', '!=', $projek->school_id)->exists()) {
            throw new InvalidArgumentException('Ada siswa yang bukan dari institusi projek ini. Pilih projek dari institusi yang sama.');
        }

        return Student::whereIn('id', $idSiswa)->update(['project_id' => $projek?->id]);
    }
}
