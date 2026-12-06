<?php

/*
|--------------------------------------------------------------------------
| Menu sidebar
|--------------------------------------------------------------------------
|
| 'roles' kosong berarti terlihat untuk semua pengguna yang sudah login.
| 'route' null berarti layar belum dibuat; item ditampilkan non-aktif.
| 'icon' memakai nama ikon Lucide (lihat resources/js/layout.js).
| 'aktif' (opsional) pola nama rute yang menyalakan menu, mis. 'peserta.*' agar halaman ubah ikut aktif.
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
                ['label' => 'Institusi', 'icon' => 'school', 'route' => 'institusi.index', 'aktif' => 'institusi.*', 'roles' => ['operator', 'admin']],
                ['label' => 'Siswa', 'icon' => 'users', 'route' => 'peserta.index', 'aktif' => 'peserta.*', 'roles' => ['operator', 'admin']],
                ['label' => 'Sesi tes', 'icon' => 'clipboard-list', 'route' => 'sesi-tes.index', 'aktif' => 'sesi-tes.*', 'roles' => ['operator', 'admin']],
                ['label' => 'Skor', 'icon' => 'notebook-pen', 'route' => 'skoring.index', 'roles' => ['skorer', 'operator', 'admin']],
            ],
        ],
        [
            'title' => 'ANALISIS',
            'items' => [
                ['label' => 'Telaah', 'icon' => 'scale', 'route' => 'telaah.index', 'roles' => ['asesor', 'admin']],
                ['label' => 'Laporan', 'icon' => 'file-text', 'route' => 'laporan.index', 'roles' => ['kepala_lab', 'asesor', 'admin']],
            ],
        ],
        [
            'title' => 'BANTUAN',
            'items' => [
                ['label' => 'Panduan alat tes', 'icon' => 'book-open', 'route' => 'panduan.index', 'roles' => []],
            ],
        ],
        [
            'title' => 'SISTEM',
            'items' => [
                ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'pengaturan.warna', 'roles' => []],
                ['label' => 'Pengaturan lab', 'icon' => 'building-2', 'route' => 'pengaturan.lab', 'roles' => ['admin', 'kepala_lab']],
                ['label' => 'Ruang tes', 'icon' => 'door-open', 'route' => 'ruang-tes.index', 'aktif' => 'ruang-tes.*', 'roles' => ['operator', 'admin']],
                ['label' => 'Pengaturan Norma', 'icon' => 'sigma', 'route' => 'pengaturan.norma.index', 'aktif' => 'pengaturan.norma.*', 'roles' => ['operator', 'admin']],
            ],
        ],
    ],
];
