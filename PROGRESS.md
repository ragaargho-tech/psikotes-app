# PROGRESS — Aplikasi Pengolahan Hasil Psikotes Sekolah

Catatan progres kerja. Acuan isi fitur ada di `PROJECT_CONTEXT.md`, acuan cara kerja ada di
`copilot-instructions.md`, dan urutan prompt ada di `PROMPT_COPILOT.md`.

Terakhir diperbarui: 2026-12-04

---

## Status saat ini

- **Mode:** lokal dulu (Laragon, MySQL lokal, `php artisan serve` di `http://127.0.0.1:8000`).
- **Lokasi proyek:** `C:\laragon\www\psikotes-app` (folder default Laragon, bukan Google Drive).
- Tahap aktif: Versi 1. Prompt I selesai (cetak laporan PDF lewat LibreOffice). CFIT Skala 2 selesai (2026-12-04). Menu "Sesi tes" belum dibuat; lihat "Masalah yang perlu ditangani".
- **Kode aplikasi:** proyek Laravel 13 sudah dibuat dan `php artisan` berjalan. Belum ada fitur.
- **Paket:** `maatwebsite/excel` ^4.0 dan `phpoffice/phpword` ^1.4 sudah terpasang.
- **Database:** MySQL 8.4 Laragon. Database `psikotes` (utf8mb4) dan pengguna khusus `psikotes_app` (hak hanya ke `psikotes.*`) sudah dibuat. `.env` dan `.env.example` sudah memakai MySQL. Koneksi lewat `php artisan db:show` berhasil, tabel masih 0.
- **Repositori Git:** belum ada.
- **Lingkungan PHP:** ekstensi `zip` tidak aktif di `php.ini` Laragon. Composer dijalankan dengan `php -d extension=php_zip.dll`. `php.ini` belum diubah.
- **LibreOffice:** terpasang di `C:\Program Files\LibreOffice\program\soffice.exe` (versi 26.8.3.1). Path dicatat di `.env` dan `.env.example` sebagai `LIBREOFFICE_PATH` (dibutuhkan Prompt I).
- **Migrasi:** 23 migrasi sudah dijalankan di database `psikotes` (3 bawaan Laravel, 20 tabel Prompt C). Data referensi sudah diisi lewat `ReferenceDataSeeder`: 12 kategori (7 IQ, 5 EPPS), 15 variabel EPPS, 9 teks (gaya belajar dan RIASEC), 9 psikolog dummy. `norms_cfit` sengaja kosong.
- **Model:** 20 model Eloquent di `app/Models/`. Skema dijelaskan di `docs/DATABASE_FLOW.md`.
- **Tes:** `php artisan test` lulus 198/198 (2026-12-04, SQLite in-memory). Tes LibreOffice (`--group=libreoffice`) dijalankan terpisah.
- **Halaman:** `/` merespons 200 (masih halaman `welcome` bawaan). Layout dashboard sudah ada di `/dashboard` (Prompt E).

## Pengingat sebelum online (WAJIB)

**Saat ini (pengembangan lokal):** admin sengaja dibuat bisa membuka dan melakukan semua fitur peran lain
(operator, skorer, asesor, kepala lab), supaya pengembang tidak berganti akun. Dua lapis:
- Layar: `/telaah` dan `/laporan` terbuka untuk `admin` di `routes/web.php`, menunya di `config/sidebar.php`.
- Aksi: saklar `ADMIN_AKSES_PENUH` (`config/akses.php`) membuat admin lolos semua Gate/Policy lewat
  `Gate::before` di `AppServiceProvider`, hanya bila `APP_ENV` = `local` atau `testing`.

**Aturan sebenarnya (harus berlaku saat online):** *hanya asesor yang boleh merevisi nilai dan menyetujui
laporan.*

**Yang harus dikerjakan saat Anda memerintahkan "unggah ke internet":**
1. Matikan saklar: hapus `ADMIN_AKSES_PENUH` dari `.env` dan `.env.example` (atau set `false`), hapus `Gate::before`
   dan `config/akses.php`.
2. Tambahkan tes bahwa admin ditolak untuk revisi nilai dan persetujuan laporan (tes lama
   `test_admin_lolos_gate_khusus_asesor_saat_akses_penuh_aktif` di `RoleAccessTest` ikut dihapus/diubah).
3. Putuskan apakah admin tetap boleh membuka layar telaah/laporan hanya untuk melihat.
4. Catatan untuk Prompt H: `Gate::before` tidak berlaku untuk middleware `role:` Spatie. Rute baru yang
   dilindungi `role:asesor` harus memakai `can:` atau menyertakan `admin` selama masa pengembangan.

Ini juga ada di `PROJECT_CONTEXT.md` bagian 18.

### Norma CFIT sementara (WAJIB diganti sebelum data nyata)

Norma CFIT Skala 3 yang dipakai sekarang adalah **placeholder** hasil rumus Z-score (bukan tabel resmi), supaya
modul bisa dikembangkan. Hasil IQ dari norma ini diberi tanda "norma sementara" di formulir dan menjadi penanda
untuk asesor. **Sebelum data siswa nyata dimasukkan atau aplikasi diunggah ke internet:**
1. Ganti angka di `database/seeders/data/cfit_norma.json` dengan tabel manual resmi, ubah `"sumber"` menjadi `"resmi"`.
2. Jalankan `php artisan db:seed --class=CfitNormSeeder`.
3. Periksa bahwa tidak ada lagi hasil dengan `iq_sumber = norma_placeholder` pada data nyata.
4. Isi dan aktifkan Skala 2 bila akan dipakai.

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
- [x] Prompt H: telaah dan revisi asesor. Alur draf → siap ditelaah → ditelaah → final (dan buka kembali dengan catatan) di `TelaahService`, hak akses di `TestParticipantPolicy`, layar di `/telaah` (daftar, filter, sebaran per kelas) dan `/telaah/{peserta}` (hasil asli, penanda, psikogram rumus/revisi/akhir, form revisi, riwayat, persetujuan). Tombol "Serahkan untuk ditelaah" di form entri hasil. Tes `TelaahTest` mencakup skenario 6 sampai 9; total 85/85 lulus. Rancangan dan padanan Excel ada di `docs/DATABASE_FLOW.md`.
  - Keputusan pengguna: hanya 7 aspek psikogram yang bisa direvisi (nilai bulat 1–5); kesimpulan asesor ditunda ke Prompt I; penanda janggal sementara manual dari isian skorer (konstanta di `PenandaJanggalService`).
  - Kode Area Blueprint: TLH-1…4 (daftar telaah), TLD-1…7 (detail peserta), SKR-AKSI (tombol serahkan). Dipasang sebagai atribut `data-area` pada tiap bagian.
  - Catatan: label kategori IQ "Rata - rata" (dengan spasi) mengikuti sheet Kamus; bisa dirapikan lewat layar kamus nanti.
- [x] Perubahan CFIT (2026-12-03): modul skoring CFIT lengkap dan **pilihan skala 2 atau 3**. `CfitScoringService` (validasi per subtes, total RS, kelompok usia, `getIQFromNormTable`, klasifikasi, usia dari tanggal lahir), data skala dan norma di `database/seeders/data/cfit_norma.json` dimuat `CfitNormSeeder` ke `cfit_scales`, `norms_cfit`, dan `categories` domain `cfit`. Migrasi: `usia_tes` dan `iq_sumber` pada `cfit_results`, `sumber` pada `norms_cfit`, tabel `cfit_scales`, kolom `skala` pada `cfit_results`.
  - **Skala 3 aktif** dengan **norma sementara (placeholder)** dari rumus Z-score pengguna. **Skala 2 belum aktif: menunggu data dari pengguna** (jumlah soal per subtes, kelompok usia, norma atau rumus sementara).
  - IQ otomatis dari norma bila kolom IQ manual dikosongkan; IQ manual selalu menang. Hasil dari norma sementara diberi tanda di formulir dan menjadi penanda untuk asesor.
  - Batas subtes Skala 3 (13, 14, 13, 10) menggantikan batas sementara 0–50 dari Prompt G (asumsi itu terjawab).
  - Yang diperbarui di formulir (SKR-1): pilihan skala, info usia, batas subtes dinamis, kartu hasil skoring dengan pratinjau langsung (diperiksa di browser, tanpa galat JavaScript).
  - Dua daftar kategori IQ kini ada: klasifikasi CFIT baru (domain `cfit`, 8 kategori) dan pita lama dari Kamus (domain `iq`, dipakai sebaran per kelas dan kolom template laporan). **Keputusan pemakaian di laporan menunggu pengguna.**
- [x] Panduan alat tes (`/panduan`, menu BANTUAN): penjelasan cara program menjalankan CFIT, EPPS, gaya belajar, RIASEC, Kraepelin, alur penilaian, dan istilah. Angka dan tabel diambil dari data dan kode program (selalu sinkron). Bagian yang belum diprogram ditandai "belum tersedia".
- [x] Tombol **kode layout** di bilah atas, di sebelah tombol terang/gelap: menampilkan kode area (mis. TLH-1) di tiap bagian layar. Pilihan diingat di browser. Daftar kode di `docs/KODE_AREA.md`.
- [x] Prompt I (2026-12-04): cetak laporan psikogram. Rincian di `docs/LAPORAN.md`.
  - Template bertanda `resources/templates/laporan_psikogram.docx` (68 penanda) dibuat dari template DUMMY dengan `scripts/buat_template_laporan.php`; tata letak tidak diubah, stabilo kuning dihapus.
  - `CetakLaporanService` + `TemplateLaporan` (PhpWord) + `LibreOfficeKonverter` (antarmuka `KonverterPdf`), jalur dari `config('reports.libreoffice_path')`. Berkas sementara di disk privat dan selalu dihapus; PDF di `laporan/pdf/`. Gagal konversi dicatat di log tanpa data pribadi.
  - Layar `/laporan` (LAP-1, LAP-2), form kesimpulan asesor (TLD-8), tombol cetak di TLD-7, dan `/pengaturan/lab` (PGL-1, admin dan kepala lab).
  - Keputusan pengguna: tanda X kecerdasan memakai 7 pita Kamus (domain `iq`); data penutup di pengaturan lab dan tujuan tes per sesi; IQ dari norma sementara **boleh dicetak** (hanya diberi catatan di `/laporan`).
  - Setujui (final) kini **wajib kesimpulan**, dan menyalin psikolog, kepala lab, NIP, serta kota ke `reports`.
  - Jumlah halaman template asli ternyata **3** (bukan 4 seperti spesifikasi). PDF siswa dummy: A4, margin 0,5 inci, 3 halaman, sama dengan template (`php artisan test --group=libreoffice`).
  - Tes: `LaporanTest` 15/15 lulus; uji LibreOffice 1/1 lulus; alur telaah (salinan `TelaahTest` tanpa seeder norma) 53/53 lulus bersama `RoleAccessTest` dan `DatabaseSchemaTest`.
  - Migrasi baru `2026_12_04_100001_create_lab_settings_table` **belum dijalankan di MySQL** (Laragon sedang mati saat itu). Jalankan `php artisan migrate`, lalu bila perlu `php artisan db:seed --class=DummyLaporanSeeder`.

### 2026-12-04 (lanjutan)
- **Prompt I, perbaikan:** cetak PDF gagal saat aplikasi dijalankan lewat `php artisan serve` (kode keluar 0xC0000409), karena TEMP dan TMP tidak diteruskan ke LibreOffice. `LibreOfficeKonverter` sekarang memberi folder sementaranya sendiri. Sudah diuji lewat login dan unduhan PDF di server lokal.
- **CFIT Skala 2 selesai:** usia dihitung dalam bulan penuh (`usia_bulan_tes` pada `cfit_results`). Kelompok norma dicocokkan lewat `usia_bulan_min` dan `usia_bulan_max`. `CfitNormSeeder` mengikuti `cfit_norma.json`, menolak kelompok yang tumpang tindih, dan membuang kelompok yang sudah tidak ada di berkas. Skala 2 dan Skala 3 aktif, keduanya masih norma **placeholder**. Migrasi `2026_12_03_300001` diperbaiki (`usia_bulan_tes` dinaikkan ke smallInteger). 85 tes yang sebelumnya gagal kini lulus.
- **Institusi** (`/institusi`, menu DATA): tambah, ubah, dan hapus dengan popup konfirmasi (komponen `x-konfirmasi-hapus`, area DLG-1). Cari berdasarkan nama atau alamat (INS-2). Jenis institusi Sekolah atau Perorangan. Tambah kelas dengan angkatan (INS-1K, muncul saat mengubah institusi). Institusi yang masih punya siswa atau sesi tes tidak bisa dihapus.
- **Siswa** (`/peserta`): ikon ubah dan hapus di PSR-2, dengan popup konfirmasi. Filter sekolah dan kelas (PSR-F) mengisi nilai awal PSR-1 dan membatasi PSR-2. Cari berdasarkan nama atau NISN. Isian NIS dihapus, sekarang hanya NISN. Filter tetap terpilih setelah simpan. Siswa yang sudah terdaftar di sesi tes tidak bisa dihapus.
- **Skor** (sebelumnya "Entri hasil"; judul halaman belum diubah): filter jenis institusi, nama institusi, dan kelas (HDR-F). Daftar peserta draf (SKL-1) hanya tampil setelah minimal satu filter dipilih.
- Migrasi yang sudah dijalankan di MySQL lokal: `2026_12_04_100001` (`lab_settings`), `2026_12_04_100002` (angkatan kelas), `2026_12_04_100003` (jenis institusi), dan `2026_12_03_300001` (CFIT).
- Belum ada yang di-commit atau diunggah. `docs/KODE_AREA.md` dan `docs/DATABASE_FLOW.md` belum diperbarui untuk perubahan ini (kode area PSR-F, HDR-F, INS-1K, DLG-1, dan kolom baru).

## Keputusan yang sudah diambil

- Stack lokal: Laravel (Blade) + MySQL Laragon.
- Versi 1 memakai **entri kategori EPPS** (bukan jawaban butir; jawaban butir di Versi 2).
- **IQ CFIT:** dihitung dari tabel norma menurut skala dan usia (norma Skala 3 masih **sementara/placeholder**), dan tetap boleh diketik manual (manual selalu menang). Sebelumnya IQ hanya manual.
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
- Rute placeholder (`routes/web.php`): `/admin` hanya mengembalikan teks. (`/peserta`, `/skoring`, `/telaah`, dan `/laporan` sudah berfungsi.)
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

- ~~**Tes CFIT gagal (ditemukan 2026-12-04)**~~: **selesai 2026-12-04** (lihat riwayat di atas).
- **Sesi tes belum bisa dipakai.** Menu "Sesi tes" masih nonaktif, dan tidak ada cara di aplikasi untuk mendaftarkan siswa ke sesi tes (`test_participants`) selain seeder dummy. Akibatnya, halaman Skor hanya menampilkan siswa yang didaftarkan lewat seeder. Contoh: SMAN 1 Malang punya 2 siswa tetapi belum ada peserta, sehingga Skor menampilkan "Belum ada peserta draf". Menunggu keputusan pengguna: halaman Sesi tes, atau tombol sementara di halaman Siswa.
- Template laporan tertulis "Borderlaine (70-79)" (salah ketik). Dibiarkan karena format harus identik dengan template; perbaiki di template bila lab setuju, lalu jalankan ulang `scripts/buat_template_laporan.php`.
- Pola Excel yang tidak boleh ditiru: rumus SIPP di kolom EL bergeser per baris (`PROJECT_CONTEXT.md` bagian 8).
- Ejaan di teks dan tampilan memakai "Exhibition", "Aggression", dan "Borderline" (ejaan benar). Salinan hasil ekstraksi Excel di `docs/reference/extracted/` tetap apa adanya karena dibuat otomatis dari Excel asli.
- Kategori EPPS (misalnya "Rendah") di form dipilih dari daftar, bukan diketik, agar ejaan tidak salah.
- Norma EPPS yang dipakai adalah mahasiswa/dewasa, bukan siswa SMP/SMA. Laporan sebaiknya menyebut norma yang dipakai.

### Prompt G
- Form entri hasil untuk peserta draf: CFIT 4 subtes (total otomatis, IQ manual, kategori IQ otomatis), EPPS 15 kategori dari daftar, konsistensi EPPS, gaya belajar (Visual, Auditori, Kinestetik, total harus 30), dan minat RIASEC (3 teratas, konsistensi, gambaran, contoh profesi).
- Penyimpanan dalam transaksi dan dicek versi (`updated_at`) agar data lama tidak menimpa data baru.
- Tes: 57/57 lulus (`vendor\bin\phpunit`).

## Langkah berikutnya

1. Putuskan cara mendaftarkan siswa ke sesi tes (lihat "Masalah yang perlu ditangani").
2. Kirim data CFIT Skala 2 dan Skala 3 yang resmi untuk mengganti norma placeholder (lihat "Norma CFIT sementara").
3. Isi teks Kamus yang masih kosong (saran gaya belajar Visual, gambaran minat Realistic dan Enterprising) agar laporan tidak berisi bagian kosong.
4. Konfirmasi asumsi Prompt G yang tersisa (pilihan konsistensi minat). Batas CFIT sudah terjawab.
5. Putuskan apakah asesor hanya melihat sesi miliknya (belum dibatasi per `psychologist_id`) dan apakah admin tetap boleh melihat layar telaah saat online (lihat "Pengingat sebelum online").
6. Prompt J: belum dimulai. Dijalankan hanya setelah Anda memerintahkan.
7. Perbarui `docs/KODE_AREA.md` dan `docs/DATABASE_FLOW.md` bila Anda minta.

## Catatan untuk nanti: beralih ke online

Lihat `PROJECT_CONTEXT.md` bagian 18. Dikerjakan setelah Versi 1 stabil di lokal.
