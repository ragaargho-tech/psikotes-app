<?php

namespace Database\Seeders;

use App\Models\PapiJawaban;
use App\Models\PapiKamus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Isi awal kamus PAPI dari database/seeders/data/papi_kamus.json (sheet kamus-papi).
 *
 * Hanya mengisi bila tabel masih kosong, jadi perubahan norma yang sudah disimpan di aplikasi
 * (Pengaturan Norma > PAPI Kostick) tidak ditimpa. Untuk memuat ulang dari awal, kosongkan tabel papi_kamus dulu.
 */
class PapiKamusSeeder extends Seeder
{
    public const BERKAS = 'seeders/data/papi_kamus.json';

    public function run(): void
    {
        if (PapiKamus::query()->exists()) {
            return;
        }

        $data = json_decode(file_get_contents(database_path(self::BERKAS)), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $urutan = 0;
            foreach (PapiJawaban::KODE as $kode) {
                // Catatan kode (mis. sel yang dibaca Excel sebagai tanggal) ditempel ke baris pertama kode itu.
                $catatan = empty($data['kode'][$kode]['catatan']) ? null : implode(' ', $data['kode'][$kode]['catatan']);
                foreach ($data['kode'][$kode]['rentang'] ?? [] as $i => $rentang) {
                    PapiKamus::create([
                        'kode' => $kode,
                        'simbol' => $rentang['simbol'],
                        'nilai' => $rentang['nilai'],
                        'urutan' => $urutan++,
                        'catatan' => $i === 0 ? $catatan : null,
                    ]);
                }
            }
        });
    }
}
