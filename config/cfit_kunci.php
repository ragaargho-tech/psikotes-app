<?php

/*
|--------------------------------------------------------------------------
| Jenis tes CFIT untuk kunci soal (Pengaturan Norma > CFIT > Kunci soal)
|--------------------------------------------------------------------------
|
| Tiap jenis tes punya kunci jawaban sendiri. Untuk menambah jenis tes, tambahkan entri baru di 'jenis':
| kunci = kode jenis (dipakai di URL dan database), label = teks di pilihan, skala = skala CFIT yang dipakai
| (jumlah butir per bagian diambil dari skala itu).
|
*/

return [
    'jenis' => [
        '3A' => ['label' => '3A', 'skala' => 'skala 3'],
    ],
];
