<?php

/*
|--------------------------------------------------------------------------
| Menu sidebar
|--------------------------------------------------------------------------
|
| 'roles' kosong berarti terlihat untuk semua pengguna yang sudah login.
| 'route' null berarti layar belum dibuat; item ditampilkan non-aktif.
| 'icon' memakai nama ikon Lucide (lihat resources/js/layout.js).
|
*/

return [
    'role_labels' => [
        'admin' => 'Administrator',
        'operator' => 'Operator',
        'skorer' => 'Skorer',
        'asesor' => 'Asesor',
        'kepala_lab' => 'Kepala Lab',
    ],

    'groups' => [
        [
            'title' => 'MENU',
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'house', 'route' => 'dashboard', 'roles' => []],
            ],
        ],
        [
            'title' => 'DATA',
            'items' => [
                ['label' => 'Siswa', 'icon' => 'users', 'route' => 'peserta.index', 'roles' => ['operator', 'admin']],
                ['label' => 'Sesi tes', 'icon' => 'clipboard-list', 'route' => null, 'roles' => ['operator', 'admin']],
                ['label' => 'Entri hasil', 'icon' => 'notebook-pen', 'route' => 'skoring.index', 'roles' => ['skorer', 'operator', 'admin']],
            ],
        ],
        [
            'title' => 'ANALISIS',
            'items' => [
                ['label' => 'Telaah', 'icon' => 'scale', 'route' => 'telaah.index', 'roles' => ['asesor']],
                ['label' => 'Laporan', 'icon' => 'file-text', 'route' => 'laporan.index', 'roles' => ['kepala_lab', 'asesor']],
            ],
        ],
        [
            'title' => 'SISTEM',
            'items' => [
                ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'pengaturan.warna', 'roles' => []],
            ],
        ],
    ],
];
