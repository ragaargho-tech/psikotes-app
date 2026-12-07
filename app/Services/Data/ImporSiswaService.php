<?php

namespace App\Services\Data;

use App\Models\ClassRoom;
use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;

/**
 * Impor data siswa dari berkas Excel/CSV. Kolom yang dibaca: Nama, NISN, Institusi, Kelas, JK, Tanggal Lahir.
 * Nama, Institusi, dan JK wajib. Institusi yang belum ada dibuat otomatis (jenis Sekolah); kelas yang belum ada dibuat di institusi itu.
 * Baris yang tidak valid dilewati dan dilaporkan dengan nomor barisnya; baris lain tetap diimpor.
 */
class ImporSiswaService
{
    /** Kunci internal => alias judul kolom (huruf kecil, spasi tunggal). */
    private const KOLOM = [
        'nama' => ['nama', 'nama lengkap'],
        'nisn' => ['nisn'],
        'institusi' => ['institusi', 'nama institusi', 'sekolah'],
        'kelas' => ['kelas'],
        'jk' => ['jk', 'jenis kelamin', 'jenis_kelamin'],
        'tanggal_lahir' => ['tanggal lahir', 'tgl lahir', 'tanggal_lahir'],
        'proyek' => ['proyek', 'projek', 'nama proyek', 'nama projek'],
    ];

    private const KOLOM_WAJIB = ['nama', 'institusi', 'jk'];

    private const LABEL_KOLOM = [
        'nama' => 'Nama',
        'nisn' => 'NISN',
        'institusi' => 'Institusi',
        'kelas' => 'Kelas',
        'jk' => 'JK',
        'tanggal_lahir' => 'Tanggal Lahir',
        'proyek' => 'Proyek',
    ];

    /** @return array{dibaca: int, ditambah: int, dilewati: int, kelas_baru: int, institusi_baru: int, galat: list<string>} */
    public function impor(UploadedFile|string $berkas): array
    {
        $hasil = ['dibaca' => 0, 'ditambah' => 0, 'dilewati' => 0, 'kelas_baru' => 0, 'institusi_baru' => 0, 'galat' => []];

        $lembar = Excel::toArray(new class implements ToArray {
            public function array(array $array): void {}
        }, $berkas);

        $baris = array_values(array_filter($lembar[0] ?? [], fn ($r) => $this->adaIsi($r)));

        if ($baris === []) {
            $hasil['galat'][] = 'Berkas kosong atau tidak punya baris data.';

            return $hasil;
        }

        $peta = $this->petaKolom($baris[0]);
        $hilang = array_values(array_filter(self::KOLOM_WAJIB, fn ($k) => ! isset($peta[$k])));

        if ($hilang !== []) {
            $hasil['galat'][] = 'Kolom wajib tidak ditemukan di baris pertama: '
                .implode(', ', array_map(fn ($k) => self::LABEL_KOLOM[$k], $hilang)).'.';

            return $hasil;
        }

        // Baris kosong dibuang, jadi nomor baris Excel asli dicatat terpisah agar pesan galat menunjuk baris yang benar.
        $nomorAsli = $this->nomorBarisAsli($lembar[0] ?? []);

        foreach (array_slice($baris, 1) as $indeks => $isi) {
            $nomor = $nomorAsli[$indeks + 1] ?? ($indeks + 2);
            $hasil['dibaca']++;

            $galat = $this->prosesBaris($isi, $peta, $nomor, $hasil);

            if ($galat !== null) {
                $hasil['dilewati']++;
                $hasil['galat'][] = "Baris {$nomor}: {$galat}";
            }
        }

        return $hasil;
    }

    /**
     * @param  array<int, mixed>  $isi
     * @param  array<string, int>  $peta
     * @param  array{dibaca:int,ditambah:int,dilewati:int,kelas_baru:int,institusi_baru:int,galat:list<string>}  $hasil
     * @return string|null pesan galat; null bila berhasil ditambahkan
     */
    private function prosesBaris(array $isi, array $peta, int $nomor, array &$hasil): ?string
    {
        $nama = $this->teks($isi, $peta, 'nama');
        $nisn = $this->teks($isi, $peta, 'nisn');
        $namaInstitusi = $this->teks($isi, $peta, 'institusi');
        $namaKelas = $this->teks($isi, $peta, 'kelas');
        $namaProyek = $this->teks($isi, $peta, 'proyek');
        $jkMentah = $this->teks($isi, $peta, 'jk');
        $tanggalMentah = isset($peta['tanggal_lahir']) ? ($isi[$peta['tanggal_lahir']] ?? null) : null;

        if ($nama === '') {
            return 'nama kosong.';
        }
        if (mb_strlen($nama) > 150) {
            return 'nama terlalu panjang (maksimal 150 karakter).';
        }
        if (mb_strlen($nisn) > 30) {
            return 'NISN terlalu panjang (maksimal 30 karakter).';
        }
        if ($namaInstitusi === '') {
            return 'institusi kosong.';
        }
        if (mb_strlen($namaInstitusi) > 150) {
            return 'nama institusi terlalu panjang (maksimal 150 karakter).';
        }
        if (mb_strlen($namaKelas) > 50) {
            return 'nama kelas terlalu panjang (maksimal 50 karakter).';
        }

        $jk = $this->jenisKelamin($jkMentah);
        if ($jk === null) {
            return 'JK harus L/P atau Laki-laki/Perempuan.';
        }

        $tanggalLahir = $this->tanggal($tanggalMentah);
        if ($tanggalLahir === false) {
            return 'tanggal lahir tidak valid.';
        }
        if ($tanggalLahir !== null && $tanggalLahir->isFuture()) {
            return 'tanggal lahir harus sebelum hari ini.';
        }

        // Proyek (opsional) harus sudah ada di institusi itu; proyek tidak dibuat otomatis karena wajib punya alat tes.
        $projek = null;
        if ($namaProyek !== '') {
            $institusiAda = $this->cariInstitusi($namaInstitusi);
            $projek = $institusiAda !== null
                ? Project::where('school_id', $institusiAda->id)->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaProyek)])->first()
                : null;
            if ($projek === null) {
                return 'projek tidak ditemukan di institusi ini.';
            }
        }

        // Semua pemeriksaan di atas selesai dulu, baru institusi dan kelas dibuat: baris yang gagal tidak meninggalkan data baru.
        $institusi = $this->cariInstitusi($namaInstitusi);
        $institusiSudahAda = $institusi !== null;
        if (! $institusiSudahAda) {
            $institusi = School::create(['nama' => $namaInstitusi, 'jenis' => School::JENIS_SEKOLAH]);
            $hasil['institusi_baru']++;
        }

        if ($institusiSudahAda && $nisn !== '' && Student::where('school_id', $institusi->id)->where('nisn', $nisn)->exists()) {
            return 'NISN sudah ada di institusi ini (dilewati agar tidak ganda).';
        }

        $kelas = null;
        if ($namaKelas !== '') {
            $kelas = ClassRoom::where('school_id', $institusi->id)->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaKelas)])->first();
            if ($kelas === null) {
                $kelas = ClassRoom::create(['school_id' => $institusi->id, 'nama' => $namaKelas]);
                $hasil['kelas_baru']++;
            }
        }

        Student::create([
            'school_id' => $institusi->id,
            'class_id' => $kelas?->id,
            'project_id' => $projek?->id,
            'nisn' => $nisn !== '' ? $nisn : null,
            'nama' => $nama,
            'jenis_kelamin' => $jk,
            'tanggal_lahir' => $tanggalLahir?->format('Y-m-d'),
        ]);

        $hasil['ditambah']++;

        return null;
    }

    /** @param  array<int, mixed>  $baris */
    private function adaIsi(array $baris): bool
    {
        foreach ($baris as $sel) {
            if (trim((string) $sel) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Indeks kolom per kunci internal, dibaca dari baris judul.
     *
     * @param  array<int, mixed>  $judul
     * @return array<string, int>
     */
    private function petaKolom(array $judul): array
    {
        $peta = [];
        foreach ($judul as $indeks => $sel) {
            $teks = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $sel)));
            foreach (self::KOLOM as $kunci => $alias) {
                if (in_array($teks, $alias, true) && ! isset($peta[$kunci])) {
                    $peta[$kunci] = $indeks;
                }
            }
        }

        return $peta;
    }

    /**
     * Nomor baris Excel asli untuk setiap baris data yang tidak kosong. Indeks 0 adalah baris judul.
     *
     * @param  array<int, array<int, mixed>>  $semua
     * @return array<int, int>
     */
    private function nomorBarisAsli(array $semua): array
    {
        $nomor = [];
        $urut = 0;
        foreach ($semua as $indeks => $baris) {
            if ($this->adaIsi($baris)) {
                $nomor[$urut++] = $indeks + 1;
            }
        }

        return $nomor;
    }

    /** @param  array<int, mixed>  $isi  @param  array<string, int>  $peta */
    private function teks(array $isi, array $peta, string $kunci): string
    {
        if (! isset($peta[$kunci])) {
            return '';
        }

        $sel = $isi[$peta[$kunci]] ?? '';

        // Angka utuh dari sel bertipe angka (mis. NISN) ditulis tanpa ",0".
        if (is_float($sel) && floor($sel) == $sel) {
            return sprintf('%.0f', $sel);
        }

        return trim((string) $sel);
    }

    private function jenisKelamin(string $teks): ?string
    {
        return match (mb_strtolower(trim($teks))) {
            'l', 'laki-laki', 'laki laki', 'pria' => 'L',
            'p', 'perempuan', 'wanita' => 'P',
            default => null,
        };
    }

    /** Tanggal dari sel Excel (angka seri atau teks). Null bila kosong, false bila tidak bisa dibaca. */
    private function tanggal(mixed $sel): Carbon|false|null
    {
        if ($sel === null || trim((string) $sel) === '') {
            return null;
        }

        if (is_int($sel) || is_float($sel)) {
            return Carbon::instance(TanggalExcel::excelToDateTimeObject($sel));
        }

        $teks = trim((string) $sel);
        // DateTimeImmutable mengembalikan false bila format tidak cocok (Carbon melempar exception).
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'j/n/Y', 'd.m.Y'] as $format) {
            $tanggal = \DateTimeImmutable::createFromFormat('!'.$format, $teks);
            if ($tanggal !== false && $tanggal->format($format) === $teks) {
                return Carbon::instance($tanggal);
            }
        }

        return false;
    }

    private function cariInstitusi(string $nama): ?School
    {
        if ($nama === '') {
            return null;
        }

        return School::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first();
    }
}
