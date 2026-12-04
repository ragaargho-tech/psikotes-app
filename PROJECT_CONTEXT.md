# PROJECT_CONTEXT — Aplikasi Pengolahan Hasil Psikotes Sekolah

Rangkuman perencanaan (Desember 2026) agar pekerjaan bisa dilanjutkan di VS Code bersama GitHub
Copilot atau asisten lain. Letakkan file ini di akar repositori dan minta asisten membacanya
sebelum menulis kode.

**Mode kerja saat ini: LOKAL DULU.** Aplikasi dibangun dan dijalankan di komputer sendiri
(Laragon, `http://127.0.0.1:8000`). Belum ada hosting, domain, atau Docker. Namun kode **harus ditulis
siap-online** (lihat bagian 9 dan 12) supaya nanti pindah ke internet tinggal menyesuaikan
pengaturan, bukan menulis ulang.

---

## 0. Urutan membaca dan prioritas aturan (untuk asisten)

Urutan membaca:
1. `.github/copilot-instructions.md` — **cara bekerja**: standar keterbacaan, keamanan, cara menjalankan perintah.
2. `PROJECT_CONTEXT.md` (file ini) — **apa yang dibangun**: kebutuhan, aturan hitung, keputusan.
3. `docs/reference/` — sumber aturan dan data contoh (xlsx dan docx; bila tidak terbaca langsung, pakai hasil ekstraksi di `docs/reference/extracted/`).
4. `docs/ui/admin-template.html` — acuan tampilan (lihat bagian 15).
5. `docs/PROMPT_COPILOT.md` — daftar prompt kerja per tahap.

Bila aturan bertabrakan, pakai prioritas ini:
1. Keamanan dan privasi data selalu menang (berlaku juga di komputer lokal).
2. copilot-instructions.md menentukan cara kerja dan gaya kode.
3. PROJECT_CONTEXT.md menentukan isi fitur dan aturan hitung.
4. Berkas di docs/reference menjadi sumber angka dan norma.
5. Jika informasi tidak ada atau bertentangan, **berhenti dan tanya**. Jangan menebak norma, angka, atau aturan skoring.

---

## 1. Tujuan

Aplikasi web untuk mengolah hasil psikotes siswa sekolah menengah. Fokus awal: menilai potensi siswa
untuk sebuah sekolah.

Alur singkat:
1. Operator memasukkan hasil tes yang dikerjakan secara offline.
2. Sistem menghitung skor dan psikogram.
3. Asesor menelaah sebaran data, memeriksa dugaan ketidakjujuran, dan bila perlu merevisi nilai.
4. Sistem mencetak psikogram untuk dilaporkan ke sekolah, dengan format template lab yang tidak diubah.

Lab pemilik aplikasi **menyatakan sudah memiliki semua izin** untuk memakai alat tes dan norma yang
dimasukkan ke aplikasi (CFIT, EPPS, RIASEC, gaya belajar, dan lainnya).

## 2. Peran pengguna

| Peran | Hak |
|---|---|
| Admin | Kelola pengguna, data master (sekolah, psikolog, kamus), pengaturan |
| Operator | Entri data siswa dan hasil tes, perbaiki salah ketik sebelum diserahkan |
| Skorer | Mengisi hasil skoring manual (IQ CFIT, Kraepelin) |
| Asesor (psikolog) | Menelaah, merevisi nilai dengan alasan, menulis kesimpulan, menyetujui |
| Kepala Lab | Namanya tercantum di laporan |

Sekolah hanya menerima laporan cetak (tanpa akun di tahap awal).

## 3. Alur status

Draf → Siap ditelaah → Ditelaah → Final (terkunci). Membuka kembali data final hanya oleh asesor
dengan catatan. Nilai asli dari operator dan hasil rumus **tidak pernah ditimpa**; revisi asesor
disimpan terpisah (siapa, kapan, nilai lama, nilai baru, alasan). Laporan memakai nilai akhir.

## 4. Berkas acuan yang dianalisis

| Berkas | Isi |
|---|---|
| Contoh_Tabulasi.xlsx (versi dummy: Contoh_Tabulasi_DUMMY.xlsx) | Sheet MASTER (sumber utama), Kamus, Matrix, SIMULASI (diduga versi lama; MASTER dianggap acuan) |
| Template_Laporan_Psikotes_Sekolah_Anak.docx (versi dummy: Template_Laporan_Psikotes_DUMMY.docx) | Format laporan |
| EPPS.xlsx | Mesin skoring EPPS (jawaban A/B → skor mentah → persentil → kategori) |
| RIASEC.xlsx | Mesin skoring minat RIASEC (108 butir Ya/Tidak) |
| admin-template.html | Prototipe tampilan dashboard (kode orisinal, bukan salinan Skote) |

Catatan privasi: berkas asli memuat nama siswa, NISN, nama psikolog, SIPP, dan tautan Drive. Versi
DUMMY sudah mengganti semuanya. Walau aplikasi hanya berjalan lokal, repositori GitHub tetap
**private** dan data nyata tidak boleh ikut ter-commit (`.gitignore`, lihat bagian 12).

## 5. Struktur MASTER (apa yang dientri, apa yang dihitung)

**Dientri operator/skorer**
- Identitas: no urut, NIS, NISN, nama, jenis kelamin (L/P), sekolah, kelas, tanggal lahir, usia, ruang, sesi, tester, skorer, asesor.
- CFIT: skor mentah 4 subtes. Total dihitung. **IQ diketik manual** (tabel norma belum tersedia).
- EPPS: 15 kategori (Sangat Rendah … Sangat Tinggi) dan Konsistensi.
- Gaya belajar: jumlah Visual, Auditori, Kinestetik (total 30).
- Minat: 3 minat teratas, konsistensi, gambaran profil, contoh profesi.
- Kesimpulan asesor dan pilihan psikolog pemeriksa.

**Dihitung rumus**
- Kategori IQ, tipe gaya belajar dan teks gambaran/karakteristik/saran, gambaran minat (dari Kamus).
- Konversi EPPS ke skala 1–5, tujuh aspek psikogram, dan tanda X pada SR/R/C/T/ST.
- SIPP psikolog (dari Kamus).

Kolom "Psikogram (Rumus)" dan "Psikogram (Analisa Asesor)" terpisah; asesor bisa menimpa nilai rumus.

## 6. Aturan perhitungan

### 6.1 CFIT (diperbarui 2026-12-03)
- **Skala dapat dipilih** per peserta: CFIT Skala 2 atau Skala 3. Jumlah soal tiap subtes, kelompok usia, dan norma disimpan sebagai data per skala (`cfit_scales`, `norms_cfit`), dimuat dari `database/seeders/data/cfit_norma.json`.
- **Skala 3** (aktif): subtes 1–4 berisi 13, 14, 13, 10 soal (skor mentah 0–13, 0–14, 0–13, 0–10; total 0–50). Usia minimal 13 tahun. Kelompok usia: 13, 14, 15, 16, dan 17+ (dewasa).
- **Skala 2** (belum aktif): menunggu data jumlah soal, kelompok usia, dan norma dari pengguna. Tidak ada angka yang ditulis dari ingatan.
- Total skor mentah = jumlah 4 subtes. Input negatif atau melebihi jumlah soal subtes ditolak.
- **IQ dari tabel norma** (usia saat tes dari tanggal lahir siswa dan tanggal sesi; total RS → IQ). IQ yang diketik skorer tetap boleh dan selalu menang (ditandai "manual").
- **Norma Skala 3 saat ini adalah placeholder** (rumus Z-score: `IQ = round(100 + 15 × ((totalRS − mean) ÷ 6,5))`, mean 21/22/23/24/25 untuk usia 13/14/15/16/17+). Ini **bukan** norma resmi. Setiap hasil dari norma sementara diberi tanda di formulir dan penanda untuk asesor. **Wajib diganti dengan tabel manual resmi sebelum data nyata dipakai** (lihat bagian 18).
- Klasifikasi IQ untuk modul CFIT: ≥170 Genius; 140–169 Very Superior; 120–139 Superior; 110–119 High Average; 90–109 Average; 80–89 Low Average; 70–79 Borderline; ≤69 Intellectual Disability. Tersimpan di `categories` domain `cfit`.
- Pita kategori lama di bawah (domain `iq`, dari Kamus Excel dan kolom IQ pada template laporan) tetap dipakai untuk sebaran per kelas dan penentuan kolom tanda X di laporan, karena format template tidak boleh berubah: ≤69 Intellectual Deficient; 70–79 Borderline; 80–89 Di bawah rata-rata; 90–109 Rata-rata; 110–119 Di atas rata-rata; 120–129 Superior; ≥130 Sangat superior. **Dua daftar kategori ini berbeda; keputusan mana yang dipakai di laporan menunggu pengguna.**
- Catatan lama: Skala 2 sebelumnya disebut untuk usia 8–13 tahun dan dewasa rata-rata, Skala 3 untuk 14 tahun ke atas. Spesifikasi terbaru memakai usia minimal 13 tahun untuk Skala 3.

### 6.2 EPPS
- Skor mentah per variabel dari jawaban A/B (225 butir; 15 butir ulang untuk konsistensi). Total skor mentah harus 210, kalau tidak: "Cek Kembali Jawaban".
- Skor mentah → persentil memakai norma kelompok (kode 1 mahasiswa laki-laki, 2 mahasiswa perempuan, 3 dewasa umum pria, 4 dewasa umum wanita).
- Persentil → kategori: ≤3 Sangat Rendah; ≤16 Rendah; ≤84 Sedang; ≤96 Tinggi; di atasnya Sangat Tinggi.
- Konversi kategori → skala 1–5:
  - Normal (SR=1, R=2, C=3, T=4, ST=5): Achievement, Order, Autonomy, Affiliation, Intraception, Abasement, Nurturance, Endurance.
  - Nilai tengah terbaik (SR=2, R=3, C=4, T=3, ST=2): Deference, Exhibition, Succorance, Dominance, Change, Heterosexual, Aggression.
- Aspek psikogram (rata-rata, dibulatkan ke atas pada 0,5; 2,5 → 3):

| Aspek | Rumus |
|---|---|
| Komitmen terhadap tugas | (Achievement + Order + Endurance) / 3 |
| Motivasi | Achievement |
| Teamwork | (Affiliation + Aggression) / 2 |
| Perhatian terhadap detail | Order |
| Kestabilan emosi | Aggression |
| Penyesuaian diri | (Change + Aggression + Succorance + Deference) / 4 |
| Kepercayaan diri | (Exhibition + Dominance + Heterosexual) / 3 |

- Hasil 1–5 dipetakan ke SR, R, C, T, ST pada laporan.
- Aturan konsistensi EPPS ("Cukup Jujur" / "Pembohong") ada di EPPS.xlsx (baris konsistensi pada sheet Hasil) dan **harus diekstrak persis** saat implementasi.
- Catatan: norma yang dipakai adalah mahasiswa/dewasa, bukan siswa SMP/SMA. Sebaiknya laporan menyebut norma yang dipakai.

### 6.3 Gaya belajar (keputusan)
- Total harus 30.
- Tipe = skor tertinggi. Bila seri: urutan **Visual, lalu Auditori, lalu Kinestetik**.
- Teks gambaran, karakteristik, dan saran diambil dari kamus tipe.

### 6.4 Minat RIASEC
- 108 butir Ya/Tidak; tiap butir punya kode tipe (R, I, A, S, E, C). Skor tipe = jumlah "Ya". Skor valid hanya bila 108 butir terjawab.
- Tiga teratas menurut peringkat; seri diurutkan R, I, A, S, E, C.
- Konsistensi (Tinggi/Sedang/Rendah) dari pasangan dua huruf pertama (30 pasangan, sheet tersembunyi "referensi"). Tafsir kombinasi 3 huruf dipakai bila konsistensi Tinggi atau Sedang.
- Gambaran profil dan contoh profesi dari tabel kombinasi di RIASEC.xlsx.

### 6.5 Kraepelin
Dihitung manual oleh operator/skorer; aplikasi hanya menyimpan hasil. Belum ada bagian di template laporan.

## 7. Laporan psikogram

- Template: **A4, margin 0,5 inci di keempat sisi, font tertanam, tanpa header/footer/gambar**. Tata letak tidak boleh berubah. Logo diisi lab sendiri nanti.
- Jumlah halaman: spesifikasi awal menyebut 4, tetapi template `Template_Laporan_Psikotes_DUMMY.docx` sebenarnya **3 halaman** (metadata Word `Pages = 3`, dan LibreOffice juga 3). Laporan dibandingkan dengan template asli; isi yang jauh lebih panjang dari contoh bisa menjadi 4 halaman. Rincian di `docs/LAPORAN.md`.
- Pemetaan: identitas; A tingkat kecerdasan (IQ + kategori, tanda X pada 7 kolom); B/C aspek (tanda X pada SR–ST); D gaya belajar; E minat; kesimpulan (asesor); penutup (psikolog + SIPP, Kepala Lab + NIP, kota/tanggal).
- Ada placeholder "Ananda XXX" dan "20XX" di template.
- **Cara cetak (lokal):** isi salinan .docx dengan `phpoffice/phpword` (TemplateProcessor), lalu ubah ke PDF memakai **LibreOffice yang dipasang langsung di Windows** (perintah `soffice --headless --convert-to pdf`). Tanpa Docker pada tahap lokal.
- Letak program LibreOffice **tidak ditulis di kode**; simpan di `.env` (`LIBREOFFICE_PATH`) dan baca lewat `config()`. Saat online, nilainya tinggal diganti (misalnya `soffice` di server Linux/Docker).
- Alternatif HTML ke PDF berisiko menggeser tata letak; tidak dipakai.

## 8. Temuan masalah di Excel yang jangan ditiru

- Rumus SIPP (kolom EL) memakai rentang yang bergeser tiap baris; hasil bisa salah.
- Beberapa psikolog di Kamus belum punya SIPP.
- Ejaan yang dipakai di teks dan tampilan: "Exhibition", "Aggression", "Borderline" (ejaan benar). Salinan ekstraksi Excel di `docs/reference/extracted/` tidak diubah. Kategori "Rendah" di form dipilih dari daftar, bukan diketik.
- Contoh template tidak konsisten: judul IQ 101, kesimpulan menyebut 106.
- Nilai EPPS 1–5 disimpan sebagai teks di Excel; di aplikasi simpan sebagai angka.

## 9. Keputusan stack dan lingkungan

**Tahap sekarang (lokal)**
- **Laravel** (Blade) + **MySQL dari Laragon**. Satu proyek untuk login, peran, database, form, validasi, laporan.
- Alamat: `http://127.0.0.1:8000` lewat `php artisan serve`.
- Paket: Laravel Breeze (login), spatie/laravel-permission (peran), maatwebsite/excel (impor/ekspor), phpoffice/phpword (isi template Word).
- File unggahan (tanda tangan, logo) disimpan di **disk lokal privat** (`storage/app/private`), tetapi diakses lewat `Storage::disk(...)` dengan nama disk dari `config`/`.env` (`FILESYSTEM_DISK`). Jangan menulis jalur seperti `C:\...` di kode.
- Antrean, cache, sesi: pakai bawaan sederhana (database/file) selama lokal.
- Akses hanya dari komputer sendiri. Bila lab ingin mencoba dari beberapa komputer dalam satu jaringan kantor, itu keputusan terpisah (lihat bagian 13 nomor 9) dan butuh pengaturan keamanan tambahan.

**Nanti saat online (belum dikerjakan; tinggal disesuaikan)**
- Hosting Laravel: Laravel Cloud, Railway, Render, atau VPS + Forge, region **Singapura**. Vercel kurang cocok untuk Laravel (stateless). Alternatif lain: Next.js + Supabase (akan menulis ulang aplikasi). Harga dari ulasan pihak ketiga; cek halaman resmi.
- Database: pindah ke MySQL/Postgres terkelola atau di VPS, jangan pakai `root` tanpa kata sandi.
- File unggahan: pindah ke penyimpanan objek (Supabase Storage, Cloudflare R2, atau S3) cukup dengan mengganti disk.
- PDF: LibreOffice headless di dalam Docker/server.
- Wajib ditambah: HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, kata sandi kuat, pencadangan terenkripsi, pembatasan percobaan login, penjadwal dan antrean sungguhan.
- Daftar periksa lengkap: lihat bagian 18 dan Prompt J di `docs/PROMPT_COPILOT.md`.

## 10. Tahapan

| Versi | Isi |
|---|---|
| 1 | Login dan peran, data sekolah/siswa/sesi, entri hasil (CFIT, EPPS kategori, gaya belajar, minat), perhitungan psikogram, telaah dan revisi asesor, cetak laporan PDF (semua berjalan lokal) |
| 2 | Entri jawaban butir EPPS (225) dan RIASEC (108) dengan skoring otomatis (diuji terhadap EPPS.xlsx dan RIASEC.xlsx), penanda data janggal, impor Excel, log aktivitas lengkap |
| 3 | Rekap per kelas, grafik sebaran, ekspor, alat tes tambahan |
| Online | Persiapan dan pemindahan ke internet (bagian 18), dikerjakan setelah Versi 1 stabil di lokal |

## 11. Rancangan tabel (ringkas)

users, roles · schools · classes · students · test_sessions · cfit_results · epps_results · learning_style_results · interest_results · aspect_scores (nilai rumus, revisi, akhir) · revisions · reports (kesimpulan, psikolog, status) · psychologists · lookup_texts (kamus) · norms (norma yang bisa diubah) · norms_cfit (kosong dulu) · audit_logs.

Aturan, norma, dan teks kamus disimpan sebagai data (bukan di kode).

## 12. Keamanan dan kerahasiaan (tetap berlaku di lokal)

Data psikologis siswa di bawah umur sensitif, **walau aplikasi belum online**:
- Login per orang dan hak akses per peran sejak awal (jangan ditunda sampai online).
- Data siswa nyata jangan masuk Git. Simpan di `data-nyata/` (diabaikan Git) atau di luar proyek. Berkas di `docs/reference/` hanya data dummy.
- Selama pengembangan pakai **data dummy**. Data nyata baru dimasukkan setelah aplikasi diuji dan komputer terlindungi (kata sandi Windows, disk terenkripsi bila memungkinkan).
- Cadangkan database secara berkala (mysqldump) ke tempat aman; berkas cadangan tidak masuk Git.
- Log akses dan log perubahan (audit_logs) tetap dibuat.
- Data final terkunci.
- Persetujuan sekolah/orang tua dan kepatuhan pada perlindungan data pribadi serta kode etik psikologi diurus lab.
- Aturan **siap-online** untuk kode: tidak ada rahasia/alamat tetap di kode (semua dari `.env` lewat `config()`), tidak ada jalur Windows di kode, penyimpanan lewat `Storage`, URL dibuat dengan `route()`/`url()` (bukan `http://127.0.0.1:8000` tertulis tetap).

## 13. Keputusan terbuka

1. Versi 1 memakai entri kategori, atau langsung entri jawaban butir EPPS dan RIASEC (rekomendasi: kategori dulu, jawaban butir di versi 2).
2. Norma CFIT: lab akan menyerahkan tabel atau IQ tetap manual.
3. Kraepelin: tampil di laporan atau hanya data pendukung asesor.
4. Aturan konsistensi EPPS: ekstrak dari EPPS.xlsx.
5. Apakah software EPPS bisa mengekspor hasil (Excel/CSV/PDF) untuk impor otomatis.
6. Logo dan identitas lab untuk laporan.
7. Stack untuk tahap online: tetap Laravel (disarankan) atau Next.js + Supabase. Saat lokal diputuskan: **Laravel**.
8. Pembuatan PDF: isi template .docx lalu konversi (disarankan) atau HTML ke PDF.
9. Apakah lab perlu mengakses dari lebih dari satu komputer sebelum online (jaringan kantor) atau cukup satu komputer.
10. Kapan target online dan siapa yang mengelola server.

## 14. Skenario uji (gunakan data dummy)

1. Entri lengkap menghasilkan laporan sama dengan hitungan Excel.
2. Total gaya belajar bukan 30 ditolak.
3. Gaya belajar seri (12, 12, 6) dan (10, 10, 10) menghasilkan Visual.
4. Teamwork 2,5 dibulatkan menjadi 3 (C).
5. Konsistensi EPPS rendah memberi penanda untuk asesor.
6. Operator tidak bisa membuka layar asesor.
7. Revisi tanpa alasan ditolak; revisi dengan alasan tercatat dan dipakai laporan.
8. Laporan final tidak bisa dibuka kembali tanpa catatan.
9. Dua operator mengedit data yang sama: ada peringatan konflik.
10. PDF: A4, margin 0,5 inci, jumlah halaman sama dengan template asli (3), identik dengan template.
11. (V2) RIASEC dengan 107 butir tidak menghasilkan skor.
12. (V2) EPPS dengan total skor mentah bukan 210 memberi peringatan.
13. (V2) Hasil aplikasi sama dengan EPPS.xlsx dan RIASEC.xlsx untuk 10 siswa dummy.
14. Tidak ada jalur Windows, alamat `127.0.0.1`, atau rahasia tertulis tetap di kode (pencarian teks pada folder `app`, `routes`, `resources`, `config`).

## 15. Tampilan

- **Referensi layout:** demo Skote React (versi terang): `https://skote-v-light.react.themesbrand.com/dashboard`. Halaman itu aplikasi JavaScript, jadi asisten tidak bisa membacanya otomatis; **buka sendiri di browser** dan jadikan pembanding visual. Acuan yang dibaca asisten tetap `docs/ui/admin-template.html`.
- Ciri yang ditiru: sidebar gelap yang bisa diciutkan dengan menu bergrup, topbar (pencarian, notifikasi, profil), kartu statistik, grafik, tabel, mode terang/gelap.
- Dikerjakan dengan **kode orisinal**; jangan menyalin kode, gambar, atau aset template komersial. Ubah prototipe menjadi tampilan Blade (Laravel).
- Bila ingin tampilan lebih mirip Skote, taruh tangkapan layar halaman yang diinginkan di `docs/ui/screens/` agar asisten bisa memakainya sebagai acuan.
- Aset (font, ikon, grafik) dipasang lewat npm/Vite dan dibundel lokal, jangan memuat dari CDN agar aplikasi tetap jalan tanpa internet.

## 16. Langkah lanjut di VS Code

1. Ambil manfaat GitHub Education (Student Developer Pack, termasuk Copilot jika memenuhi syarat; cek ketentuan terbaru).
2. Buat repositori **private**, misalnya `psikotes-app` (hanya untuk menyimpan kode dan riwayat, bukan hosting).
3. Struktur awal:
   ```
   psikotes-app/
   ├─ .github/copilot-instructions.md
   ├─ PROJECT_CONTEXT.md                ← file ini
   ├─ docs/PANDUAN_PEMULA.md
   ├─ docs/PROMPT_COPILOT.md
   ├─ docs/reference/                   ← Contoh_Tabulasi_DUMMY.xlsx, Template_Laporan_Psikotes_DUMMY.docx, EPPS.xlsx, RIASEC.xlsx
   └─ docs/ui/admin-template.html
   ```
4. Alat: VS Code, Git, Laragon Full (PHP 8.2+, Composer, MySQL, Node.js LTS), LibreOffice (untuk PDF, dipasang saat Prompt I).
5. Pasang Laravel dan paket (contoh):
   ```
   composer create-project laravel/laravel psikotes-app
   composer require laravel/breeze --dev && php artisan breeze:install blade
   composer require spatie/laravel-permission maatwebsite/excel phpoffice/phpword
   ```
6. Urutan kerja: tabel dan seeder (kamus dan norma) → login dan peran → layout dashboard → entri CFIT/gaya belajar → perhitungan aspek (dengan uji otomatis dari bagian 14) → telaah asesor → cetak laporan.

## 17. Prompt untuk melanjutkan

Tempel ke Copilot Chat atau Claude Code:

> Baca PROJECT_CONTEXT.md. Kita membangun aplikasi pengolahan hasil psikotes sekolah dengan Laravel,
> untuk dijalankan **lokal dulu** (Laragon, MySQL lokal) tetapi dengan kode yang siap dipindah ke
> internet nanti. Mulai dari Versi 1. Buat migrasi dan model untuk tabel di bagian 11, seeder untuk
> kamus dan daftar kategori, lalu layanan perhitungan aspek EPPS (bagian 6.2) beserta uji unit yang
> mencakup skenario 3 dan 4 di bagian 14. Jangan mengubah format laporan (bagian 7) dan jangan
> menulis norma atau angka tabel dari ingatan; ambil dari berkas di docs/reference. Semua
> pengaturan lingkungan lewat `.env` dan `config()`.

## 18. Catatan untuk nanti: beralih ke online

Dikerjakan setelah Versi 1 berjalan baik di lokal. Ringkasan (rincian di Prompt J):
- [ ] Pilih hosting dan region (Singapura), siapkan domain dan HTTPS.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` diisi alamat sebenarnya, `APP_KEY` baru.
- [ ] Database server: pengguna khusus dengan kata sandi kuat (bukan `root`).
- [ ] Ganti disk file ke penyimpanan objek privat; ujicoba unggah dan unduh.
- [ ] **Kembalikan aturan hak akses ke aturan proyek: hanya asesor yang boleh merevisi nilai dan menyetujui laporan.** Saat pengembangan admin dibuat lolos semua Gate/Policy (`ADMIN_AKSES_PENUH=true`, lihat `config/akses.php`). Matikan: hapus atau set `false` di `.env`, hapus `Gate::before` di `AppServiceProvider`, lalu pastikan ada tes yang membuktikan admin ditolak untuk revisi dan persetujuan. Admin tetap boleh membuka layar telaah dan laporan hanya untuk melihat, bila itu keputusan akhir.
- [ ] **Ganti norma CFIT sementara dengan tabel manual resmi.** Selama sumbernya "placeholder", IQ dari norma hanyalah perkiraan. Edit `database/seeders/data/cfit_norma.json` (angka tiap skala dan kelompok usia, ubah "sumber" menjadi "resmi"), jalankan `php artisan db:seed --class=CfitNormSeeder`, dan pastikan tidak ada lagi hasil bertanda norma sementara pada data nyata. Isi juga data Skala 2 bila akan dipakai.
- [ ] Pasang LibreOffice di server (Docker), ubah `LIBREOFFICE_PATH`, ujicoba PDF identik template.
- [ ] Batasi percobaan login (rate limiting), sesi aman (`SESSION_SECURE_COOKIE=true`), pertimbangkan 2FA untuk asesor dan admin.
- [ ] Pencadangan otomatis terenkripsi dan uji pemulihan.
- [ ] Jalankan antrean dan penjadwal sebagai layanan.
- [ ] Tinjau ulang persetujuan data dan kebijakan privasi bersama lab.
- [ ] Jangan pindahkan data nyata sebelum semua butir di atas selesai.
