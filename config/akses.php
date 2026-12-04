<?php

/*
|--------------------------------------------------------------------------
| Akses penuh admin (KHUSUS PENGEMBANGAN)
|--------------------------------------------------------------------------
|
| Bila true (dan APP_ENV adalah local/testing), admin lolos semua Gate dan
| Policy, termasuk aksi yang menurut aturan proyek hanya boleh dilakukan
| asesor (merevisi nilai dan menyetujui laporan). Tujuannya agar pengembang
| tidak perlu berganti akun saat membangun fitur.
|
| WAJIB dimatikan sebelum aplikasi diunggah ke internet. Lihat
| PROJECT_CONTEXT.md bagian 18 dan PROGRESS.md ("Pengingat sebelum online").
|
*/

return [
    'admin_akses_penuh' => (bool) env('ADMIN_AKSES_PENUH', false),
];
