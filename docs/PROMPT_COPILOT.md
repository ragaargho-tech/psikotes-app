# PROMPT_COPILOT — Prompt Kerja per Tahap (Versi Lokal)

Cara memakai: buka Copilot Chat di VS Code, pilih mode **Agent**, salin satu prompt (isi di dalam
kotak kutipan), kirim, periksa hasilnya, lalu jalankan `php artisan test` sebelum commit.
Kerjakan **berurutan**, satu prompt satu tahap.

Bila Copilot tidak otomatis membaca file, ketik juga `#file:PROJECT_CONTEXT.md` di awal prompt
(atau seret file ke kotak chat).

**Mode saat ini: lokal dulu** (Laragon, MySQL lokal, `php artisan serve`). Kode tetap harus siap
dipindah ke internet nanti (lihat bagian 8 di `.github/copilot-instructions.md`). Prompt J
(pindah ke online) **jangan dijalankan sekarang**.

---

## Prompt A — Membaca semua berkas (jalankan pertama, tanpa menulis kode)

> Kamu bekerja sebagai asisten pemrograman di repositori ini. **Jangan menulis, mengubah, atau
> menghapus berkas apa pun, dan jangan menjalankan perintah, pada tahap ini.** Tugasmu hanya membaca
> dan melapor.
>
> Baca berurutan:
> 1. `.github/copilot-instructions.md` (cara kerja: izin, keamanan, keterbacaan, standar lokal dan kesiapan online). Jika file ini tidak ada, katakan dengan jelas dan lanjutkan ke langkah berikut.
> 2. `PROJECT_CONTEXT.md` sampai habis (apa yang dibangun, aturan hitung, keputusan, keputusan terbuka, mode lokal dulu).
> 3. Isi folder `docs/` dan `docs/reference/`. Untuk setiap berkas, catat apakah kamu bisa membaca isinya langsung (teks) atau tidak (xlsx, docx).
> 4. `docs/ui/admin-template.html` (acuan tampilan). Catat bahwa demo Skote React di internet tidak bisa kamu baca; kamu hanya memakai berkas ini dan tangkapan layar di `docs/ui/screens/` bila ada.
> 5. `docs/PROMPT_COPILOT.md` (daftar tahap kerja).
>
> Prioritas bila aturan bertabrakan: (1) keamanan dan privasi data, (2) copilot-instructions.md untuk cara kerja, (3) PROJECT_CONTEXT.md untuk isi fitur, (4) berkas di docs/reference untuk angka dan norma. Bila informasi tidak ada atau bertentangan, **berhenti dan tanya**. Jangan menebak norma, angka, atau aturan skoring.
>
> Setelah selesai membaca, jawab dengan format ini:
> a) Ringkasan proyek dalam 8 poin (sebutkan bahwa kita bekerja lokal dulu).
> b) Aturan kerja yang kamu ambil dari copilot-instructions.md (atau "file tidak ditemukan").
> c) Tabel berkas: nama, bisa dibaca langsung (ya/tidak), catatan.
> d) Hal yang tidak jelas atau bertabrakan antar berkas.
> e) Usulan langkah berikutnya (maksimal 5 butir), tanpa mengerjakannya.

**Periksa jawabannya.** Jangan lanjut sebelum ringkasannya benar.

---

## Prompt B — Memasang paket dan membuat perintah ekstraksi berkas acuan

> Baca `.github/copilot-instructions.md` dan `PROJECT_CONTEXT.md` lebih dulu. Tugas: membuat cara agar isi berkas `.xlsx` dan `.docx` di `docs/reference/` bisa dibaca sebagai teks.
>
> 1. Jelaskan rencanamu dulu dalam 5 baris, lalu tunggu persetujuanku sebelum menjalankan perintah.
> 2. Pasang paket yang dibutuhkan lewat Composer: `maatwebsite/excel` dan `phpoffice/phpword` (jangan memasang paket lain tanpa bertanya).
> 3. Buat perintah artisan `reference:extract` yang:
>    - Membaca setiap `.xlsx` di `docs/reference/` dan menulis, per sheet, file JSON ke `docs/reference/extracted/<nama-berkas>/<nama-sheet>.json` berisi alamat sel, nilai, dan **rumus** (bila ada). Sheet tersembunyi ikut dibaca.
>    - Membaca setiap `.docx` dan menulis teks paragraf per urutan serta pengaturan halaman (ukuran kertas dan margin) ke file `.md`.
>    - **Tidak mengubah berkas sumber.**
>    - Memakai jalur relatif lewat `base_path()`, bukan jalur Windows tertulis tetap.
> 4. Jalankan perintah itu setelah aku setuju, lalu laporkan sheet mana saja yang berhasil dibaca dan jumlah rumus per sheet.
> 5. Pastikan `docs/reference/extracted/` ada di `.gitignore`.
>
> Selesai jika: folder `extracted/` berisi hasil untuk keempat berkas acuan dan laporan ringkasnya benar. Bila ada sheet yang gagal dibaca, jelaskan penyebabnya, jangan diabaikan.

---

## Prompt C — Rancangan database (migrasi, model, seeder)

> Baca `PROJECT_CONTEXT.md` bagian 5, 6, dan 11 serta hasil ekstraksi di `docs/reference/extracted/`.
> Buat migrasi, model Eloquent beserta relasinya, dan seeder untuk tabel pada bagian 11.
>
> Ketentuan:
> - Skor, norma, dan teks kamus disimpan sebagai **data** (tabel `norms` dan `lookup_texts`), bukan ditulis di kode.
> - Nilai EPPS skala 1–5 disimpan sebagai **angka**, bukan teks.
> - Nilai rumus, nilai revisi asesor, dan nilai akhir disimpan terpisah (`aspect_scores`), riwayat revisi di `revisions`.
> - Seeder mengisi kategori IQ, kategori EPPS, daftar psikolog dummy, dan teks kamus dari berkas di `docs/reference` (data dummy saja).
> - Tabel `norms_cfit` dibuat **kosong** (kelompok usia, total skor mentah, IQ); jangan mengisinya dari ingatan.
> - Tambahkan index pada kolom yang sering dicari (misalnya `students.nis`, `test_sessions.date`).
> - Migrasi dan seeder harus jalan di MySQL lokal dan tidak memakai fitur yang hanya ada di satu versi MySQL tertentu.
> - Jelaskan rancangan dulu, lalu tunggu persetujuanku sebelum menulis berkas.
> - Catat skema di `docs/DATABASE_FLOW.md`.
>
> Selesai jika: `php artisan migrate:fresh --seed` berjalan di database **pengembangan lokal** (yang masih kosong/dummy) tanpa error dan `php artisan test` lolos.

---

## Prompt D — Login dan peran

> Baca `PROJECT_CONTEXT.md` bagian 2, 3, dan 12. Pasang `laravel/breeze` (Blade) untuk login dan `spatie/laravel-permission` untuk peran. Buat peran: admin, operator, skorer, asesor, kepala_lab. Buat halaman yang dibatasi per peran:
> - Operator tidak boleh membuka layar telaah asesor.
> - Hanya asesor yang boleh merevisi nilai dan menyetujui laporan.
>
> Buat seeder satu akun dummy per peran. Seeder akun dummy **hanya boleh berjalan bila `APP_ENV` adalah `local` atau `testing`**; kata sandi dummy hanya untuk pengembangan dan jangan ditulis di dokumen yang di-commit. Pasang pembatasan percobaan login (rate limiting). Tulis uji otomatis yang membuktikan pembatasan akses di atas. Jelaskan rencana dulu, tunggu persetujuanku sebelum menjalankan perintah.
>
> Selesai jika: login berfungsi, uji akses lolos, dan setiap rute sensitif dilindungi.

---

## Prompt E — Layout dashboard

> Baca `docs/ui/admin-template.html` dan tangkapan layar di `docs/ui/screens/` (bila ada). Referensi gaya: demo Skote React versi terang (`https://skote-v-light.react.themesbrand.com/dashboard`); kamu tidak bisa membukanya, jadi pakai hanya berkas di repositori. Ubah menjadi layout Blade: sidebar gelap yang bisa diciutkan dengan menu bergrup, topbar, dropdown, dan mode terang/gelap. Pecah menjadi komponen Blade (`layouts/app`, `partials/sidebar`, `partials/topbar`). Pindahkan CSS dan JavaScript ke `resources/css` dan `resources/js`, dibundel dengan Vite. **Jangan memuat font, ikon, atau pustaka dari CDN**; pasang lewat npm agar bekerja tanpa internet. Pertahankan tampilan dan perilaku interaksinya; kode ditulis ulang, jangan menyalin aset dari template komersial. Isi menu dengan menu aplikasi ini (Dashboard, Siswa, Sesi tes, Entri hasil, Telaah, Laporan, Pengaturan), tampilkan menu sesuai peran. Sebutkan Kode Area Blueprint bila perlu persetujuan perubahan layar.
>
> Selesai jika: halaman dashboard tampil dengan layout baru (`npm run build` berhasil) dan menu berubah sesuai peran.

---

## Prompt F — Perhitungan EPPS beserta uji unit

> Baca `PROJECT_CONTEXT.md` bagian 6.2 dan 6.3, serta hasil ekstraksi dari `EPPS.xlsx` dan `Contoh_Tabulasi_DUMMY.xlsx` di `docs/reference/extracted/`. Buat layanan (class) PHP yang menghitung:
> 1. Konversi kategori EPPS ke skala 1–5 (aturan normal dan aturan nilai tengah terbaik).
> 2. Tujuh aspek psikogram dan pembulatan (2,5 menjadi 3).
> 3. Tingkat SR, R, C, T, ST.
> 4. Pemilihan tipe gaya belajar (skor tertinggi; bila seri, Visual lalu Auditori lalu Kinestetik; total harus 30).
>
> Tulis uji unit yang mencakup skenario 3, 4, dan 5 di `PROJECT_CONTEXT.md` bagian 14, ditambah perbandingan dengan nilai dari sheet MASTER (data dummy). **Aturan konsistensi EPPS** ("Cukup Jujur" atau "Pembohong"): ekstrak persis dari `EPPS.xlsx`; bila tidak terbaca atau meragukan, berhenti dan tanya.
>
> Selesai jika: semua uji lolos dan setiap aturan punya minimal satu uji.

---

## Prompt G — Form entri hasil (CFIT, EPPS kategori, gaya belajar, minat)

> Buat modul entri hasil per siswa untuk peran operator dan skorer. Ketentuan:
> - CFIT: skor mentah 4 subtes, total otomatis, IQ diisi manual (field angka). Kategori IQ otomatis dari aturan di bagian 6.1.
> - EPPS: 15 kategori dan Konsistensi dari daftar pilihan tetap (Sangat Rendah, Rendah, Sedang, Tinggi, Sangat Tinggi).
> - Gaya belajar: tiga angka; tolak bila total bukan 30.
> - Minat: tiga minat teratas, konsistensi, gambaran, dan contoh profesi (pilihan dibatasi daftar RIASEC).
> - Validasi sisi server (FormRequest) untuk semua isian; pesan kesalahan dalam Bahasa Indonesia.
> - Otorisasi lewat Policy per peran.
> - Catat siapa yang mengisi dan kapan (audit log), tanpa menulis nama atau NISN siswa ke berkas log.
> - Peringatan konflik bila dua operator mengedit data yang sama (skenario 9).
>
> Selesai jika: operator bisa menyimpan hasil lengkap satu siswa (data dummy), isian tidak valid ditolak, dan ada uji untuk validasi.

---

## Prompt H — Telaah dan revisi asesor

> Baca `PROJECT_CONTEXT.md` bagian 3 dan 6 (revisi asesor). Buat layar telaah untuk asesor: sebaran data per kelas, penanda isian janggal (Konsistensi rendah, total tidak valid), dan form revisi nilai. Revisi wajib mengisi alasan, menyimpan nilai lama, nilai baru, siapa, dan kapan di `revisions`, tanpa menimpa nilai asli. Status berubah Draf → Siap ditelaah → Ditelaah → Final. Data final terkunci; membukanya kembali hanya oleh asesor dengan catatan. Tulis uji untuk skenario 6 sampai 9 di bagian 14. Daftar data per kelas memakai paginasi.
>
> Selesai jika: uji lolos dan nilai asli tidak pernah berubah setelah revisi.

---

## Prompt I — Cetak laporan psikogram (lokal)

> Baca `docs/reference/extracted/` untuk template laporan (ukuran kertas, margin, teks) dan `PROJECT_CONTEXT.md` bagian 7. Buat fitur cetak psikogram dengan cara: isi salinan `Template_Laporan_Psikotes_*.docx` memakai `phpoffice/phpword` (TemplateProcessor), lalu ubah ke PDF memakai **LibreOffice yang dipasang langsung di Windows** (`soffice --headless --convert-to pdf`). **Tanpa Docker pada tahap ini.**
>
> Ketentuan:
> - Jelaskan lebih dulu cara memasang LibreOffice dan minta persetujuanku sebelum menjalankan perintah apa pun.
> - Letak `soffice` dibaca dari `config('reports.libreoffice_path')` yang berasal dari `.env` (`LIBREOFFICE_PATH`); tambahkan ke `.env.example` tanpa nilai rahasia. Bungkus pemanggilan dalam satu class agar nanti mudah diganti di server.
> - Berkas sementara dan hasil PDF disimpan lewat `Storage` di disk privat, bukan jalur absolut Windows, dan berkas sementara dihapus setelah selesai.
> - **Format harus identik dengan template**: A4, margin 0,5 inci, 4 halaman, tanpa mengubah tata letak. Isi hanya bagian data (identitas, tanda X, gaya belajar, minat, kesimpulan, psikolog, tanggal).
> - Cetak hanya untuk laporan berstatus Final, dan sertakan data dummy untuk uji.
> - Bila konversi gagal, catat log (tanpa data pribadi) dan tampilkan pesan yang jelas.
>
> Selesai jika: PDF yang dihasilkan untuk satu siswa dummy sama dengan template (A4, margin, jumlah halaman) dan hanya laporan Final yang bisa dicetak.

---

## Prompt J — Persiapan pindah ke online (JANGAN dijalankan sekarang)

Pakai setelah Versi 1 stabil di lokal dan lab sudah memutuskan hosting.

> Baca `PROJECT_CONTEXT.md` bagian 9, 12, dan 18 serta `.github/copilot-instructions.md` bagian 4 dan 8. Kita akan memindahkan aplikasi dari lokal ke hosting [ISI: nama hosting/VPS pilihanku]. **Jangan menjalankan perintah, mengubah berkas, atau memindahkan data apa pun sebelum aku setuju.** Tugasmu bertahap:
> 1. Audit kesiapan: cari di `app`, `routes`, `resources`, `config`, dan `database` semua jalur Windows, `127.0.0.1`/`localhost`, rahasia tertulis, pemakaian disk `public` untuk berkas pribadi, aset dari CDN, dan fitur yang hanya jalan di Windows. Laporkan temuan berurutan dari yang paling berat.
> 2. Susun daftar nilai `.env` produksi (tanpa nilai rahasia) dan perbedaannya dengan `.env` lokal.
> 3. Usulkan rencana: database, penyimpanan berkas (ganti disk), LibreOffice di server/Docker (`Dockerfile` bila perlu), antrean dan penjadwal, HTTPS, pencadangan terenkripsi, rate limiting, cookie aman, 2FA untuk admin dan asesor.
> 4. Usulkan langkah pemindahan data yang aman (data dummy dulu, data nyata terakhir) dan rencana pemulihan bila gagal.
> 5. Berikan daftar periksa akhir sebelum aplikasi dibuka untuk pengguna.
>
> Tunggu persetujuanku di setiap butir sebelum mengerjakannya.

---

## Prompt cadangan

**Review keamanan sebelum merge**

> Tinjau perubahan di cabang ini terhadap protokol keamanan di `.github/copilot-instructions.md` dan `PROJECT_CONTEXT.md` bagian 12. Periksa: rahasia atau kata sandi di kode, data siswa asli, validasi input, otorisasi per peran, query yang rawan injeksi, berkas yang tidak boleh masuk Git, serta jalur Windows atau `127.0.0.1` yang tertulis tetap. Laporkan temuan berurutan dari yang paling berat, jangan mengubah apa pun sebelum aku setuju.

**Menjelaskan kode untuk pemula**

> Jelaskan berkas/fungsi yang kupilih seolah kepada pemula: apa tujuannya, alurnya langkah demi langkah, dan apa yang terjadi bila bagian tertentu diubah. Jangan mengubah kode.

**Perbaiki error**

> Ini pesan error dari terminal (tanpa rahasia): [tempel di sini]. Jelaskan penyebabnya dengan bahasa sederhana, lalu usulkan perbaikan terkecil. Tunggu persetujuanku sebelum mengubah berkas.

**Cadangan database lokal**

> Bantu aku membuat cadangan database lokal `psikotes` dengan `mysqldump` ke folder `cadangan/` (pastikan folder itu ada di `.gitignore`), beserta cara memulihkannya. Jelaskan perintahnya dulu, jangan jalankan sebelum aku setuju.

**Menutup sesi kerja**

> Ringkas apa yang selesai hari ini, apa yang belum, keputusan baru yang kuambil, dan langkah berikutnya. Tulis sebagai catatan singkat yang bisa kutempel di bagian bawah `PROJECT_CONTEXT.md`.
