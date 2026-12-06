<?php

/*
 * Kode laman yang ditampilkan di atas setiap halaman (badge kecil di bagian atas konten).
 * Kunci = nama route, nilai = kode yang disebut saat membahas laman tersebut.
 * Route yang belum terdaftar di sini akan menampilkan nama route-nya sendiri.
 */
return [
    'dashboard' => 'db-1',

    'admin.index' => 'adm-1',
    'profile.edit' => 'prf-1',
    'panduan.index' => 'pan-1',

    'institusi.index' => 'ins-1',
    'institusi.edit' => 'ins-2',

    'peserta.index' => 'prs-1',
    'peserta.edit' => 'prs-2',

    'sesi-tes.index' => 'ses-1',
    'sesi-tes.daftar-hadir' => 'ses-2',

    'skoring.index' => 'skr-1',
    'skoring.edit' => 'skr-2',
    'skoring.lihat' => 'skr-3',
    'skoring.epps' => 'skr-4',
    'skoring.cfit' => 'skr-5',

    'telaah.index' => 'tel-1',
    'telaah.show' => 'tel-2',

    'laporan.index' => 'lap-1',

    'pengaturan.lab' => 'lab-1',
    'pengaturan.norma.index' => 'nrm-1',
    'pengaturan.norma.show' => 'nrm-2',
    'ruang-tes.index' => 'rtg-1',
    'ruang-tes.edit' => 'rtg-2',
    'pengaturan.warna' => 'wrn-1',
];
