<?php

/*
|--------------------------------------------------------------------------
| Pilihan warna yang bisa diatur tiap pengguna
|--------------------------------------------------------------------------
|
| Kunci disimpan di kolom users.warna_aksen dan users.warna_sidebar.
| Nilai kosong (null) berarti memakai warna bawaan.
|
*/

return [
    'default_accent' => '#556ee6',
    'default_sidebar' => '#2a3042',

    'accent' => [
        'indigo' => ['label' => 'Indigo', 'hex' => '#556ee6'],
        'biru' => ['label' => 'Biru', 'hex' => '#2563eb'],
        'hijau' => ['label' => 'Hijau', 'hex' => '#10b981'],
        'oranye' => ['label' => 'Oranye', 'hex' => '#f97316'],
        'merah' => ['label' => 'Merah', 'hex' => '#ef4444'],
        'ungu' => ['label' => 'Ungu', 'hex' => '#8b5cf6'],
    ],

    'sidebar' => [
        'navy' => ['label' => 'Navy', 'hex' => '#2a3042'],
        'gelap' => ['label' => 'Gelap', 'hex' => '#1a1e2b'],
        'slate' => ['label' => 'Slate', 'hex' => '#334155'],
        'hijau-tua' => ['label' => 'Hijau tua', 'hex' => '#14532d'],
        'ungu-tua' => ['label' => 'Ungu tua', 'hex' => '#3b1d5c'],
    ],
];
