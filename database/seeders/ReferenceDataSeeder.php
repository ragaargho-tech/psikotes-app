<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\EppsVariable;
use App\Models\LookupText;
use App\Models\Psychologist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = File::json(database_path('seeders/data/referensi.json'));

        foreach ($data['kategori_iq'] as $urutan => $item) {
            $this->simpanKategori('iq', $item, $urutan + 1);
        }

        foreach ($data['kategori_epps'] as $urutan => $item) {
            $this->simpanKategori('epps', $item, $urutan + 1);
        }

        foreach ($data['epps_variabel'] as $urutan => $item) {
            EppsVariable::updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama'], 'jenis_skala' => $item['jenis_skala'], 'urutan' => $urutan + 1],
            );
        }

        foreach ($data['gaya_belajar'] as $item) {
            $this->simpanTeks('gaya_belajar', $item);
        }

        foreach ($data['minat_riasec'] as $item) {
            $this->simpanTeks('riasec', $item);
        }

        // Data psikolog hanya dummy; jangan masuk ke database produksi.
        if (App::environment(['local', 'testing'])) {
            foreach ($data['psikolog_dummy'] as $item) {
                Psychologist::updateOrCreate(
                    ['nama' => $item['nama']],
                    ['sipp' => $item['sipp']],
                );
            }
        }
    }

    private function simpanKategori(string $domain, array $item, int $urutan): void
    {
        Category::updateOrCreate(
            ['domain' => $domain, 'kode' => $item['kode']],
            [
                'label' => $item['label'],
                'batas_bawah' => $item['batas_bawah'],
                'batas_atas' => $item['batas_atas'],
                'skala_normal' => $item['skala_normal'] ?? null,
                'skala_tengah' => $item['skala_tengah'] ?? null,
                'keterangan' => $item['keterangan'] ?? null,
                'urutan' => $urutan,
            ],
        );
    }

    private function simpanTeks(string $kategori, array $item): void
    {
        LookupText::updateOrCreate(
            ['kategori' => $kategori, 'kode' => $item['kode']],
            [
                'judul' => $item['judul'],
                'gambaran' => $item['gambaran'] ?? null,
                'karakteristik' => $item['karakteristik'] ?? null,
                'saran' => $item['saran'] ?? null,
            ],
        );
    }
}
