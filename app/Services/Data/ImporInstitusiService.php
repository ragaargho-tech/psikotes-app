<?php

namespace App\Services\Data;

use App\Models\School;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Impor institusi dari berkas Excel/CSV. Kolom yang dibaca: Nama Institusi (wajib), Jenis, Alamat.
 * Jenis kosong dianggap Sekolah. Institusi yang namanya sudah ada (tanpa membedakan huruf besar-kecil) dilewati.
 * Baris yang tidak valid dilewati dan dilaporkan dengan nomor barisnya; baris lain tetap diimpor.
 */
class ImporInstitusiService
{
    /** Kunci internal => alias judul kolom (huruf kecil, spasi tunggal). */
    private const KOLOM = [
        'nama' => ['nama institusi', 'nama', 'institusi', 'nama sekolah'],
        'jenis' => ['jenis', 'jenis institusi'],
        'alamat' => ['alamat'],
    ];

    private const KOLOM_WAJIB = ['nama'];

    private const LABEL_KOLOM = [
        'nama' => 'Nama Institusi',
        'jenis' => 'Jenis',
        'alamat' => 'Alamat',
    ];

    /** @return array{dibaca: int, ditambah: int, dilewati: int, galat: list<string>} */
    public function impor(UploadedFile|string $berkas): array
    {
        $hasil = ['dibaca' => 0, 'ditambah' => 0, 'dilewati' => 0, 'galat' => []];

        $lembar = Excel::toArray(new class implements ToArray {
            public function array(array $array): void {}
        }, $berkas);

        $semua = $lembar[0] ?? [];

        // Baris kosong dibuang, tetapi nomor baris Excel asli tetap dicatat untuk pesan galat.
        $berisi = [];
        foreach ($semua as $indeks => $baris) {
            if ($this->adaIsi($baris)) {
                $berisi[] = ['nomor' => $indeks + 1, 'isi' => $baris];
            }
        }

        if ($berisi === []) {
            $hasil['galat'][] = 'Berkas kosong atau tidak punya baris data.';

            return $hasil;
        }

        $peta = $this->petaKolom($berisi[0]['isi']);
        $hilang = array_values(array_filter(self::KOLOM_WAJIB, fn ($k) => ! isset($peta[$k])));

        if ($hilang !== []) {
            $hasil['galat'][] = 'Kolom wajib tidak ditemukan di baris pertama: '
                .implode(', ', array_map(fn ($k) => self::LABEL_KOLOM[$k], $hilang)).'.';

            return $hasil;
        }

        foreach (array_slice($berisi, 1) as ['nomor' => $nomor, 'isi' => $isi]) {
            $hasil['dibaca']++;

            $galat = $this->prosesBaris($isi, $peta);

            if ($galat !== null) {
                $hasil['dilewati']++;
                $hasil['galat'][] = "Baris {$nomor}: {$galat}";
            } else {
                $hasil['ditambah']++;
            }
        }

        return $hasil;
    }

    /**
     * @param  array<int, mixed>  $isi
     * @param  array<string, int>  $peta
     * @return string|null pesan galat; null bila berhasil ditambahkan
     */
    private function prosesBaris(array $isi, array $peta): ?string
    {
        $nama = $this->teks($isi, $peta, 'nama');
        $alamat = $this->teks($isi, $peta, 'alamat');
        $jenisMentah = $this->teks($isi, $peta, 'jenis');

        if ($nama === '') {
            return 'nama institusi kosong.';
        }
        if (mb_strlen($nama) > 150) {
            return 'nama institusi terlalu panjang (maksimal 150 karakter).';
        }
        if (mb_strlen($alamat) > 255) {
            return 'alamat terlalu panjang (maksimal 255 karakter).';
        }

        $jenis = $this->jenis($jenisMentah);
        if ($jenis === null) {
            return 'jenis harus Sekolah atau Perorangan.';
        }

        if (School::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->exists()) {
            return "institusi \"{$nama}\" sudah ada (dilewati agar tidak ganda).";
        }

        School::create([
            'nama' => $nama,
            'alamat' => $alamat !== '' ? $alamat : null,
            'jenis' => $jenis,
        ]);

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

    /** @param  array<int, mixed>  $isi  @param  array<string, int>  $peta */
    private function teks(array $isi, array $peta, string $kunci): string
    {
        if (! isset($peta[$kunci])) {
            return '';
        }

        return trim((string) ($isi[$peta[$kunci]] ?? ''));
    }

    /** Jenis dari teks (label atau kode). Kosong berarti Sekolah; null bila tidak dikenali. */
    private function jenis(string $teks): ?string
    {
        return match (mb_strtolower(trim($teks))) {
            '', 'sekolah' => School::JENIS_SEKOLAH,
            'perorangan' => School::JENIS_PERORANGAN,
            default => null,
        };
    }
}
