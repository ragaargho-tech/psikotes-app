<?php

/*
|--------------------------------------------------------------------------
| Cetak laporan psikogram
|--------------------------------------------------------------------------
|
| Laporan dibuat dengan mengisi salinan template .docx lalu mengubahnya ke PDF
| memakai LibreOffice (soffice --headless --convert-to pdf). Letak program
| tidak ditulis di kode: isi LIBREOFFICE_PATH di .env. Saat pindah ke server
| Linux/Docker, cukup ganti nilainya (mis. "soffice").
|
*/

return [
    'libreoffice_path' => env('LIBREOFFICE_PATH', 'soffice'),

    // Batas waktu satu konversi (detik). Konversi pertama biasanya paling lama.
    'timeout' => (int) env('LIBREOFFICE_TIMEOUT', 120),

    // Template bertanda ${...} (salinan Template_Laporan_Psikotes_DUMMY.docx). Lihat docs/LAPORAN.md.
    'template' => resource_path('templates/laporan_psikogram.docx'),

    // Disk privat untuk berkas sementara dan hasil PDF (bukan disk public).
    'disk' => env('REPORTS_DISK', 'local'),
    'folder_sementara' => 'laporan/sementara',
    'folder_hasil' => 'laporan/pdf',

    // Panjang maksimum kesimpulan asesor (karakter). Template contoh berisi sekitar 800 karakter.
    'kesimpulan_maks' => 2000,
];
