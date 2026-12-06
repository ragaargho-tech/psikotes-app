<?php

/*
|--------------------------------------------------------------------------
| Daftar norma yang digunakan (Pengaturan Norma)
|--------------------------------------------------------------------------
|
| Tiap norma tampil sebagai kartu di /pengaturan/norma. Ringkasan isinya (skala, kelompok usia, sumber)
| dihitung dari database oleh NormaController, jadi kunci di sini harus sama dengan yang ditangani controller.
| Untuk saat ini hanya CFIT yang ditampilkan.
|
*/

return [
    'cfit' => [
        'nama' => 'Culture Fair Intelligence Test',
        'singkatan' => 'CFIT',
        'deskripsi' => 'Norma IQ per skala dan kelompok usia (Cattell & Cattell, 1965).',
    ],
];
