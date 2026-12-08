<?php

/*
|--------------------------------------------------------------------------
| Palet warna yang dipilih tiap pengguna
|--------------------------------------------------------------------------
|
| Kunci palet disimpan di kolom users.palet. Nilai kosong (null) memakai palet bawaan.
| Tiap palet mengatur warna aksen (tombol, tautan aktif, grafik) untuk mode terang dan gelap,
| serta warna sidebar.
|
*/

return [
    'default_palet' => 'hijau',

    'palet' => [
        'hijau' => [
            'label' => 'Hijau',
            'aksen' => '#17625a',
            'aksen_gelap' => '#3fa396',
            'sidebar' => '#173b36',
        ],
        'biru' => [
            'label' => 'Biru Skote',
            'aksen' => '#556ee6',
            'aksen_gelap' => '#7f90f0',
            'sidebar' => '#2a3042',
        ],
        'magenta' => [
            'label' => 'Magenta',
            'aksen' => '#a3246f',
            'aksen_gelap' => '#d14a9a',
            'sidebar' => '#3a1030',
        ],
    ],
];
