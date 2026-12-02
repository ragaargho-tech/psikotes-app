# PROGRESS — Aplikasi Pengolahan Hasil Psikotes Sekolah

Catatan progres kerja. Acuan isi fitur ada di `PROJECT_CONTEXT.md`, acuan cara kerja ada di
`copilot-instructions.md`, dan urutan prompt ada di `PROMPT_COPILOT.md`.

Terakhir diperbarui: 2026-12-02

---

## Status saat ini

- **Mode:** lokal dulu (Laragon, MySQL lokal, `php artisan serve` di `http://127.0.0.1:8000`).
- **Lokasi proyek:** `C:\laragon\www\psikotes-app` (folder default Laragon, bukan Google Drive).
- Tahap aktif: Versi 1, Prompt G selesai (form entri hasil CFIT, EPPS, gaya belajar, dan minat). Tes 57/57 lulus.
- **Kode aplikasi:** proyek Laravel 13 sudah dibuat dan `php artisan` berjalan. Belum ada fitur.
- **Paket:** `maatwebsite/excel` ^4.0 dan `phpoffice/phpword` ^1.4 sudah terpasang.
- **Database:** MySQL 8.4 Laragon. Database `psikotes` (utf8mb4) dan pengguna khusus `psikotes_app` (hak hanya ke `psikotes.*`) sudah dibuat. `.env` dan `.env.example` sudah memakai MySQL. Koneksi lewat `php artisan db:show` berhasil, tabel masih 0.
- **Repositori Git:** belum ada.
- **Lingkungan PHP:** ekstensi `zip` tidak aktif di `php.ini` Laragon. Composer dijalankan dengan `php -d extension=php_zip.dll`. `php.ini` belum diubah.
- **LibreOffice:** terpasang di `C:\Program Files\LibreOffice\program\soffice.exe` (versi 26.8.3.1). Path dicatat di `.env` dan `.env.example` sebagai `LIBREOFFICE_PATH` (dibutuhkan Prompt I).
- **Migrasi:** 23 migrasi sudah dijalankan di database `psikotes` (3 bawaan Laravel, 20 tabel Prompt C). Data referensi sudah diisi lewat `ReferenceDataSeeder`: 12 kategori (7 IQ, 5 EPPS), 15 variabel EPPS, 9 teks (gaya belajar dan RIASEC), 9 psikolog dummy. `norms_cfit` sengaja kosong.
- **Model:** 20 model Eloquent di `app/Models/`. Skema dijelaskan di `docs/DATABASE_FLOW.md`.
- **Tes:** `php artisan test` lulus 5/5 (`tests/Feature/DatabaseSchemaTest.php`, SQLite in-memory).
- **Halaman:** `/` merespons 200 (masih halaman `welcome` bawaan). Layout dashboard sudah ada di `/dashboard` (Prompt E).

## Berkas yang ada di folder kerja

| Berkas | Keterangan |
|---|---|
| `PROJECT_CONTEXT.md` | Rangkuman kebutuhan, aturan hitung, dan keputusan |
| `copilot-instructions.md` | Aturan kerja dan standar Laravel (sebaiknya nanti dipindah ke `.github/`) |
| `PROMPT_COPILOT.md` | Prompt kerja per tahap (A sampai J) |
| `PANDUAN_PEMULA.md` | Panduan untuk pemula |
| `Contoh_Tabulasi_DUMMY.xlsx` | Acuan tabulasi (sheet MASTER, Kamus, Matrix, SIMULASI) |
| `Template_Laporan_Psikotes_DUMMY.docx` | Template laporan psikogram |
| `EPPS.xlsx` | Mesin skoring EPPS |
| `RIASEC.xlsx` | Mesin skoring minat RIASEC |
| `admin-template.html` | Acuan tampilan dashboard |
| `Acuan Layout.txt` | Catatan layout |

Catatan: berkas acuan sudah dirapikan ke `docs/`, `docs/reference/`, `docs/ui/`, dan `.github/`.
Salinan di Google Drive tidak diubah. Daftar di atas menunjukkan nama berkas asalnya.

## Riwayat progres

### 2026-12-02
- Membaca `PROJECT_CONTEXT.md`, `copilot-instructions.md`, dan `PROMPT_COPILOT.md`.
- `PROGRESS.md` belum ada, lalu dibuat file ini.
- Keputusan dari pengguna: kategori EPPS, IQ CFIT diketik manual, logo pakai gambar default, struktur folder dirapikan, paket dipasang, Laragon dipakai, proyek di folder Laragon (bukan Drive), data dummy saja.
- Laravel 13 dibuat di `C:\laragon\www\psikotes-app` (Composer butuh `php_zip.dll`, dijalankan lewat `-d extension=`).
- Paket `maatwebsite/excel` dan `phpoffice/phpword` dipasang.
- Berkas acuan disalin (bukan dipindah) dari Google Drive ke `docs/`, `docs/reference/`, `docs/ui/`, dan `.github/copilot-instructions.md`. Salinan di Drive masih ada.
- `.env` dan `.env.example` dipindah dari SQLite ke MySQL (database `psikotes`, pengguna `psikotes_app`). Koneksi berhasil lewat `php artisan db:show`. Belum ada tabel.
- Belum ada kode fitur.

### Prompt B (lanjutan)
- Perintah `reference:extract` dibuat (`app/Console/Commands/ExtractReferenceFiles.php`). Hasil di `docs/reference/extracted/`.

### Prompt C
- Migrasi 20 tabel, model, `ReferenceDataSeeder` (dipanggil dari `DatabaseSeeder`), tes, dan `docs/DATABASE_FLOW.md`.
- Migrasi dijalankan dengan `migrate` (tidak menghapus data). Seed referensi dijalankan dua kali dan hasilnya tetap sama.
- Teks Kamus yang masih kosong (perlu isi dari lab): RIASEC Realistic, RIASEC Enterprising, dan saran gaya belajar Visual.
- Keputusan desain yang berbeda dari rancangan awal ada di `docs/DATABASE_FLOW.md`.

## Checklist Versi 1

- [ ] Prompt A: membaca semua berkas dan membuat ringkasan (sebagian sudah dibaca, belum dilaporkan secara formal)
- [x] Prompt B (sebagian): paket `maatwebsite/excel` dan `phpoffice/phpword` sudah dipasang
- [x] Prompt B (sisa): perintah `reference:extract` sudah jalan. Hasil di `docs/reference/extracted/` (9 sheet JSON dan `teks.md` untuk template Word; sheet tersembunyi `referensi` ikut terbaca). `extracted/` masuk `.gitignore`.
- [x] Prompt C: migrasi (20 tabel), model, seeder referensi, tes, dan `docs/DATABASE_FLOW.md`. Disetujui pengguna ("setuju. lanjutkan").
- [x] Prompt D: login (Breeze, Blade), peran (spatie/laravel-permission: admin, operator, skorer, asesor, kepala_lab), akun dummy (`DummyUserSeeder`, hanya local/testing), pembatasan rute per peran, dan tes akses (`tests/Feature/RoleAccessTest.php`).
  - Kata sandi dummy ada di `.env` (`DUMMY_PASSWORD`), tidak di Git. Halaman `/login` lokal menampilkan tombol "Isi sebagai <peran>" (autofill).
  - Rute placeholder: `/admin`, `/peserta`, `/skoring`, `/telaah`, `/laporan`. Halaman sebenarnya dibangun di prompt G–I.
- [x] Prompt E: layout dashboard (Blade + Vite, tanpa CDN): sidebar dikelompokkan dan difilter per peran (`config/sidebar.php`), topbar, tema terang/gelap, ikon Lucide, dashboard mirip demo Skote dengan grafik ApexCharts (dimuat hanya di halaman yang punya `data-chart`). Rute `/dashboard` tidak lagi memakai `verified` karena akun dummy tidak memiliki verifikasi email.
- [x] Pengaturan warna per pengguna: warna aksen dan warna sidebar dipilih di SISTEM > Pengaturan (`/pengaturan/warna`), disimpan di kolom `warna_aksen` dan `warna_sidebar` tabel `users`. Pilihan ada di `config/theme_colors.php`. Tes tambahan di `RoleAccessTest`.
- [x] Prompt F: perhitungan EPPS (konversi kategori ke skala 1–5, tujuh aspek psikogram dengan pembulatan, tingkat SR–ST) dan gaya belajar (total 30, seri Visual → Auditori → Kinestetik). Layanan di `app/Services/Psikotes/`, konsistensi EPPS (5 kategori dari Excel, tabel norma per kode kelompok I4 dari `EPPS\Hasil.json`), uji unit 12 dan total 49/49 lulus. Dicocokkan dengan MASTER (3 siswa dummy): 15 skala variabel, kategori gaya belajar, dan tingkat SR–ST akhir cocok. Skor aspek mentah di MASTER tidak dibulatkan (mis. 3,5), sedangkan spesifikasi membulatkan ke atas (3,5 → 4); tingkat akhir di MASTER mengikuti pembulatan spesifikasi.
- [x] Prompt G: form entri hasil (CFIT, EPPS kategori, gaya belajar, minat). Rute `/peserta` (input siswa) dan `/skoring` (entri hasil per peserta draf). Validasi FormRequest dengan pesan Indonesia, Policy per peran, dan audit log tanpa nama atau NISN. Tes `HasilInputTest` (7 tes) dan `RoleAccessTest` lolos.
  - Asumsi yang perlu dikonfirmasi: batas maksimum skor subtes CFIT 0–50 (sementara); pilihan konsistensi minat Tinggi/Sedang/Rendah (sementara, sesuai catatan Hasil.json "harus tinggi atau sedang"); konsistensi EPPS diisi skor match (0–16) dan kode kelompok norma (1–4), lalu aplikasi menghitung kategori 5 tingkat.
  - Belum dibuat: UI sesi tes (menu "Sesi tes" masih nonaktif). Peserta dummy dibuat lewat `DummyEntrySeeder` (hanya local/testing).
  - Migrasi baru: `epps_results.skor_match` dan `konsistensi_kategori`.
  - Perbaikan saat tes: nama variabel EPPS `Heterosexuality` di `referensi.json` diganti menjadi `Heterosexual` sesuai Excel (`EPPS\Hasil.json`) dan `EppsCalculator`.
- [ ] Prompt H: telaah dan revisi asesor
- [ ] Prompt I: cetak laporan PDF lewat LibreOffice (lokal)

## Keputusan yang sudah diambil

- Stack lokal: Laravel (Blade) + MySQL Laragon.
- Versi 1 memakai **entri kategori EPPS** (bukan jawaban butir; jawaban butir di Versi 2).
- **IQ CFIT diketik manual** (tabel norma belum ada; `norms_cfit` dibuat kosong).
- **Logo:** pakai gambar default (placeholder) sampai lab menyediakan logo.
- Struktur folder dirapikan sesuai `PROJECT_CONTEXT.md` bagian 16.
- Lokasi proyek: folder default Laragon (`C:\laragon\www\psikotes-app`), bukan Google Drive.
- **Data dummy saja** untuk pengembangan, seeder, dan uji.
- Cetak laporan: isi template `.docx` lalu konversi ke PDF dengan LibreOffice (bukan HTML ke PDF).
- Path LibreOffice disimpan di `.env` (`LIBREOFFICE_PATH`) dan dibaca lewat `config()`.
- Data siswa nyata tidak boleh masuk Git.

## Keputusan terbuka (dari `PROJECT_CONTEXT.md` bagian 13)

1. ~~Versi 1 memakai entri kategori atau jawaban butir~~ → **dijawab: kategori**.
2. ~~Norma CFIT~~ → **dijawab: IQ manual**.
3. ~~Kraepelin: tampil di laporan atau hanya data pendukung asesor~~ → **dijawab: hanya untuk asesor**.
4. Aturan konsistensi EPPS: di `EPPS.xlsx` (sel BO28) ada 5 kategori (Sangat Pembohong, Pembohong, Cukup Jujur, Jujur, Sangat Jujur), skor dihitung dari 16 pasangan butir dan dikonversi lewat tabel norma yang dipilih sel I4. Spesifikasi hanya menyebut dua kategori. **Dijawab pengguna: pakai 5 kategori dari Excel.** Kode I4 (`Jawaban!I12`, label "Kode") adalah kode kelompok norma 1–4, bukan kode variasi alat tes. Diterapkan di `EppsCalculator::konsistensi()`, dicocokkan dengan contoh Excel (skor 11, kelompok 1 → 46, Cukup Jujur).
5. ~~Ekspor hasil EPPS~~ → **dijawab: Excel atau PDF**.
6. Logo dan identitas lab untuk laporan (sementara gambar default).
7. ~~Stack tahap online~~ → tetap Laravel (disarankan, belum final untuk online).
8. Pembuatan PDF (disarankan isi template `.docx` lalu konversi).
9. Akses dari lebih dari satu komputer sebelum online.
10. Target online dan pengelola server.

## Hal yang perlu dikerjakan pengguna

- Isi teks Kamus (RIASEC Realistic dan Enterprising, saran gaya belajar Visual) diisi oleh operator admin lab lewat aplikasi, bukan oleh pengembang.
- Tabel `sessions` untuk `SESSION_DRIVER=database` sudah ada (dari migrasi bawaan users). Tidak perlu tindakan.
- Tidak ada lagi tindakan untuk database: `psikotes` dan `psikotes_app` sudah dibuat. Kata sandi hanya ada di `.env` (jangan dikirim ke chat).
- Berkas acuan di Google Drive boleh dihapus setelah Anda yakin salinan di proyek sudah benar.

## Bagian yang masih tampilan saja (belum berfungsi)

Cek bagian ini saja saat meninjau; bagian lain sudah berfungsi.

- Halaman login (`resources/views/auth/login.blade.php`):
  - Tombol "Facebook" dan "Google" (bagian "Sign in with"): hanya tampilan, belum terhubung ke layanan login.
  - Ilustrasi di bagian biru atas kartu: SVG sederhana buatan sendiri, bukan gambar Skote.
- Rute placeholder (`routes/web.php`): `/admin`, `/telaah`, `/laporan` hanya mengembalikan teks. Halaman sebenarnya dibangun di Prompt H–I. (`/peserta` dan `/skoring` sudah berfungsi di Prompt G.)
- Panel akun dummy di login: hanya tampil di local/testing.
- Layout dashboard (Prompt E):
  - Pencarian di topbar: kotak input saja, belum mencari apa pun.
  - Ikon notifikasi: menu kosong ("Belum ada notifikasi"), belum ada sumber notifikasi.
  - Kartu "Hasil tes per bulan" dan "Progres skoring": grafik berisi angka contoh, bukan data nyata. Diberi label "Contoh tampilan".
  - Tabel "Hasil tes terbaru" dan daftar "Aktivitas": kosong.
  - Item "Sesi tes" di sidebar: tampil nonaktif, belum ada halamannya.
  - Tombol layar penuh dan ganti tema: berfungsi; tema disimpan di browser.
  - Pilihan warna hanya berlaku untuk akun yang login (per pengguna). Warna sidebar tetap sama di tema terang dan gelap.
  - Halaman Breeze (profil, dan formulir di dalamnya) masih kartu putih dan belum mengikuti mode gelap sepenuhnya.

## Masalah yang perlu ditangani

- Pola Excel yang tidak boleh ditiru: rumus SIPP di kolom EL bergeser per baris (`PROJECT_CONTEXT.md` bagian 8).
- Ejaan di teks dan tampilan memakai "Exhibition", "Aggression", dan "Borderline" (ejaan benar). Salinan hasil ekstraksi Excel di `docs/reference/extracted/` tetap apa adanya karena dibuat otomatis dari Excel asli.
- Kategori EPPS (misalnya "Rendah") di form dipilih dari daftar, bukan diketik, agar ejaan tidak salah.
- Norma EPPS yang dipakai adalah mahasiswa/dewasa, bukan siswa SMP/SMA. Laporan sebaiknya menyebut norma yang dipakai.

### Prompt G
- Form entri hasil untuk peserta draf: CFIT 4 subtes (total otomatis, IQ manual, kategori IQ otomatis), EPPS 15 kategori dari daftar, konsistensi EPPS, gaya belajar (Visual, Auditori, Kinestetik, total harus 30), dan minat RIASEC (3 teratas, konsistensi, gambaran, contoh profesi).
- Penyimpanan dalam transaksi dan dicek versi (`updated_at`) agar data lama tidak menimpa data baru.
- Tes: 57/57 lulus (`vendor\bin\phpunit`).

## Langkah berikutnya

1. Konfirmasi asumsi Prompt G (batas CFIT 0–50, pilihan konsistensi minat, dan waktu membuat UI sesi tes).
2. Prompt H: telaah dan revisi asesor, serta skenario 6–9.
3. Prompt I: cetak PDF lewat LibreOffice (perlu persetujuan sebelum menjalankan perintah).
4. Prompt J: belum dimulai.

## Catatan untuk nanti: beralih ke online

Lihat `PROJECT_CONTEXT.md` bagian 18. Dikerjakan setelah Versi 1 stabil di lokal.
