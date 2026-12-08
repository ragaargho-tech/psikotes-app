<?php

/*
|--------------------------------------------------------------------------
| Daftar norma yang digunakan (Pengaturan Norma)
|--------------------------------------------------------------------------
|
| Tiap norma tampil sebagai kartu di /pengaturan/norma. Ringkasan isinya (skala, kelompok usia, sumber)
| dihitung dari database oleh NormaController, jadi kunci di sini harus sama dengan yang ditangani controller.
| CFIT memakai norma IQ per skala dan usia. PAPI Kostick memakai kamus nilai standar per kode (database/seeders/data/papi_kamus.json).
|
*/

return [
    'cfit' => [
        'nama' => 'Culture Fair Intelligence Test',
        'singkatan' => 'CFIT',
        'deskripsi' => 'Norma IQ per skala dan kelompok usia (Cattell & Cattell, 1965).',
    ],
    'papi' => [
        'nama' => 'PAPI Kostick',
        'singkatan' => 'PAPI',
        'deskripsi' => 'Kamus nilai standar 1-5 per kode PAPI dari angka mentah 0-9 (sheet kamus-papi).',
    ],
];
