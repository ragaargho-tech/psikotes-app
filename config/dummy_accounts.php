<?php

/*
|--------------------------------------------------------------------------
| Akun dummy untuk pengujian peran (hanya local/testing)
|--------------------------------------------------------------------------
|
| Kata sandi dibaca dari DUMMY_PASSWORD di .env. Jangan simpan kata sandi
| nyata di kode atau dokumen yang di-commit.
|
*/

return [
    'password' => env('DUMMY_PASSWORD'),

    'accounts' => [
        'admin' => ['name' => 'Admin Dummy', 'email' => 'admin@psikotes.test'],
        'operator' => ['name' => 'Operator Dummy', 'email' => 'operator@psikotes.test'],
        'skorer' => ['name' => 'Skorer Dummy', 'email' => 'skorer@psikotes.test'],
        'asesor' => ['name' => 'Asesor Dummy', 'email' => 'asesor@psikotes.test'],
        'kepala_lab' => ['name' => 'Kepala Lab Dummy', 'email' => 'kepala.lab@psikotes.test'],
    ],
];
