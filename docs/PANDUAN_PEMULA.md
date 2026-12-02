# PANDUAN_PEMULA — Dari Nol sampai Siap Dikerjakan dengan Copilot (Versi Lokal)

Panduan langkah demi langkah untuk Anda yang baru memakai VS Code, GitHub, dan Laravel.
Contoh perintah memakai **Windows**. Di Mac atau Linux, langkahnya sama; hanya cara memasang alat
yang berbeda. Tampilan menu bisa sedikit berbeda dari tulisan di sini, karena VS Code dan GitHub
sering diperbarui.

**Mode saat ini: dijalankan di komputer sendiri (lokal).** Belum ada hosting, domain, atau Docker.
Bagian F di akhir menjelaskan apa yang perlu disesuaikan nanti bila ingin online.

Cara membaca: kerjakan **berurutan**. Setiap langkah punya bagian **Berhasil jika** — jangan lanjut
sebelum bagian itu cocok.

Terminal di VS Code dibuka dengan **Ctrl + `** (tombol di bawah Esc). Perintah ditulis di terminal,
lalu tekan Enter.

---

## BAGIAN A — Persiapan alat

### Langkah 1. Siapkan akun
1. Buat akun GitHub (github.com) bila belum punya.
2. Ajukan **GitHub Education** (education.github.com) dan ikuti verifikasinya. Setelah disetujui,
   cek halaman benefit-nya untuk melihat fasilitas apa saja yang aktif, termasuk GitHub Copilot.
3. Buka github.com/settings/copilot dan pastikan Copilot aktif untuk akun Anda.

GitHub di sini hanya untuk **menyimpan kode dan riwayatnya** (cadangan dan pelacak perubahan), bukan
untuk menjalankan aplikasi.

**Berhasil jika:** di halaman pengaturan Copilot tertulis aktif.

### Langkah 2. Pasang VS Code dan Git
1. Pasang **Visual Studio Code** (code.visualstudio.com).
2. Pasang **Git** (git-scm.com), pilih pengaturan bawaan.
3. Buka VS Code, lalu buka terminal (Ctrl + `) dan ketik:
   ```
   git --version
   ```

**Berhasil jika:** muncul nomor versi Git.

### Langkah 3. Pasang Laragon (PHP, Composer, MySQL, Node.js)
1. Unduh **Laragon Full** (laragon.org) dan pasang.
2. Buka Laragon, klik **Start All**.
3. Tutup lalu buka ulang VS Code, buka terminal, dan cek satu per satu:
   ```
   php -v
   composer -V
   node -v
   npm -v
   ```
   Bila ada yang tidak dikenali, di Laragon pilih **Menu → Tools → Path → Add Laragon to Path**,
   lalu buka ulang VS Code.

**Berhasil jika:** keempat perintah menampilkan nomor versi (PHP 8.2 atau lebih baru).

### Langkah 4. Pasang ekstensi VS Code
Buka panel ekstensi (ikon kotak di sisi kiri, atau Ctrl + Shift + X), cari dan pasang:
- **GitHub Copilot** (dan **GitHub Copilot Chat** bila muncul sebagai ekstensi terpisah)
- **PHP Intelephense**
- **Laravel Blade Snippets**
- **DotENV**

### Langkah 5. Masuk ke GitHub dari VS Code
1. Klik ikon akun di kiri bawah VS Code → **Sign in with GitHub**.
2. Ikuti jendela browser yang terbuka.
3. Atur identitas Git (ganti dengan data Anda):
   ```
   git config --global user.name "Nama Anda"
   git config --global user.email "email-anda@contoh.com"
   ```

**Berhasil jika:** nama akun GitHub tampil di ikon akun, dan ikon Copilot muncul di bagian bawah VS Code.

---

## BAGIAN B — Membuat proyek

### Langkah 6. Buat repositori di GitHub
1. Di github.com klik **New repository**.
2. Nama: `psikotes-app`. Pilih **Private**.
3. **Jangan** centang README, .gitignore, atau license (biarkan kosong).
4. Klik **Create repository**, lalu salin alamat repositori (berbentuk `https://github.com/NAMA-ANDA/psikotes-app.git`).

### Langkah 7. Buat proyek Laravel
Di terminal VS Code, pindah ke folder tempat Anda menyimpan proyek (contoh `C:\proyek`), lalu:
```
cd C:\proyek
composer create-project laravel/laravel psikotes-app
cd psikotes-app
code .
```
Perintah `code .` membuka folder proyek di jendela VS Code baru. Proses pertama bisa beberapa menit.

> Tips: bila memakai Laragon, menyimpan proyek di `C:\laragon\www` juga boleh. Namun untuk panduan
> ini kita menjalankan lewat `php artisan serve`, jadi folder bebas.

**Berhasil jika:** folder `psikotes-app` berisi folder `app`, `routes`, `resources`, dan file `artisan`.

### Langkah 8. Jalankan Laravel pertama kali
Di terminal (sudah berada di dalam folder `psikotes-app`):
```
php artisan serve
```
Buka alamat yang tampil, biasanya `http://127.0.0.1:8000`.

**Berhasil jika:** halaman sambutan Laravel tampil di browser. Hentikan server dengan **Ctrl + C**.

> Setiap kali ingin memakai aplikasi: (1) buka Laragon → **Start All**, (2) buka folder proyek di
> VS Code, (3) jalankan `php artisan serve`. Server hanya bisa diakses dari komputer Anda.

### Langkah 9. Hubungkan ke GitHub dan unggah pertama kali
```
git init
git branch -M main
git add .
git commit -m "Proyek Laravel awal"
git remote add origin https://github.com/NAMA-ANDA/psikotes-app.git
git push -u origin main
```
Ganti alamat dengan alamat repositori Anda. Bila diminta login, ikuti jendela yang muncul.

**Berhasil jika:** halaman repositori di GitHub kini berisi file proyek.

### Langkah 10. Atur database lokal
1. Pastikan Laragon masih **Start All** (MySQL menyala).
2. Buat database:
   ```
   mysql -u root -e "CREATE DATABASE psikotes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
3. Buka file `.env` di VS Code dan ubah bagian database menjadi:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=psikotes
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   (Laragon biasanya tanpa kata sandi untuk `root`. Itu **hanya** untuk komputer Anda sendiri dan
   akan diganti saat online.)
4. Pastikan baris berikut ada di `.env`:
   ```
   APP_ENV=local
   APP_DEBUG=true
   ```
5. Jalankan:
   ```
   php artisan migrate
   ```

**Berhasil jika:** muncul daftar tabel yang berhasil dibuat tanpa pesan merah.

> File `.env` berisi rahasia (kata sandi, kunci). Laravel sudah mengabaikannya dari Git. **Jangan
> pernah mengirim isi `.env` ke chat atau memasukkannya ke GitHub.**

---

## BAGIAN C — Memasukkan berkas acuan dan aturan

### Langkah 11. Buat folder dan salin berkas
Di VS Code (panel Explorer di kiri, klik kanan di ruang kosong → **New Folder**), buat:
```
.github
docs
docs/reference
docs/ui
```
Lalu salin berkas ke tempatnya (seret dari File Explorer Windows ke panel VS Code):

| Berkas | Letak |
|---|---|
| PROJECT_CONTEXT.md | akar proyek (sejajar dengan `artisan`) |
| PANDUAN_PEMULA.md dan PROMPT_COPILOT.md | `docs/` |
| Contoh_Tabulasi_DUMMY.xlsx | `docs/reference/` |
| Template_Laporan_Psikotes_DUMMY.docx | `docs/reference/` |
| EPPS.xlsx dan RIASEC.xlsx | `docs/reference/` |
| admin-template.html | `docs/ui/` |
| copilot-instructions.md | `.github/` |

Opsional: bila ingin tampilan mirip demo Skote, buka
`https://skote-v-light.react.themesbrand.com/dashboard` di browser, ambil tangkapan layar halaman
yang Anda suka, dan simpan di `docs/ui/screens/`. (Halaman itu tidak bisa dibaca otomatis oleh
Copilot karena memakai JavaScript.)

**Periksa dulu EPPS.xlsx dan RIASEC.xlsx.** Bila ada nama siswa asli di dalamnya, ganti dengan
nama dummy sebelum disalin.

### Langkah 12. Lindungi data nyata dari Git
Buka file `.gitignore` di akar proyek dan tambahkan di baris paling bawah:
```
# Data nyata siswa: jangan pernah di-commit
/data-nyata/
/cadangan/
*.real.xlsx
*.real.docx
*.sql
docs/reference/extracted/
```
Aturan ringkas:
- Data siswa sungguhan **tidak boleh** masuk repositori. Simpan di folder `data-nyata/` (diabaikan Git) atau di luar proyek.
- Berkas di `docs/reference/` hanya boleh berisi data **dummy**.
- Berkas cadangan database (`.sql`) disimpan di `cadangan/` dan tidak ikut Git.
- Selama belajar dan membangun, pakai data dummy. Data siswa nyata baru dimasukkan setelah aplikasi diuji.

### Langkah 13. Tentang file `.github/copilot-instructions.md`
Ini file aturan kerja Copilot. Copilot membacanya otomatis untuk repositori ini. Versi yang Anda
punya sudah mencakup: pembagian izin (boleh otomatis vs wajib konfirmasi), struktur folder Laravel,
keamanan, performa, keterbacaan, dan **bagian 8: standar lokal dan kesiapan online**. Salin ke
`.github/` (Langkah 11).

Pastikan Copilot membacanya: di Copilot Chat, tanyakan "Aturan apa saja dari copilot-instructions.md
yang kamu pakai?". Bila tidak tahu, ketik `#file:.github/copilot-instructions.md` di awal prompt.

### Langkah 14. Simpan ke GitHub
Di terminal:
```
git add .
git commit -m "Tambah dokumen proyek dan berkas acuan"
git push
```

**Berhasil jika:** folder `docs` dan file `PROJECT_CONTEXT.md` terlihat di GitHub.

---

## BAGIAN D — Mulai bekerja dengan Copilot

### Langkah 15. Buka Copilot Chat dan pilih mode
1. Buka panel chat Copilot (ikon Copilot di bagian atas VS Code, atau **Ctrl + Alt + I**).
2. Di kotak chat, pilih mode **Agent** (agar Copilot bisa membaca banyak berkas di proyek).
3. Di sini Copilot bisa meminta izin menjalankan perintah. **Baca dulu perintahnya** sebelum menekan Continue/Allow.

### Langkah 16. Jalankan Prompt A (membaca semua berkas)
1. Buka `docs/PROMPT_COPILOT.md`.
2. Salin **Prompt A** ke kotak chat, lalu kirim.
3. Periksa jawabannya: apakah ringkasan proyek benar (termasuk "lokal dulu"), apakah aturan kerja dari file instruksi tertulis, dan berkas mana yang tidak terbaca.
4. Bila ada yang keliru, koreksi di chat. Jangan lanjut ke prompt berikutnya sebelum ringkasannya benar.

> Catatan: Copilot biasanya tidak bisa membaca isi `.xlsx` dan `.docx` langsung. Karena itu Prompt B
> meminta Copilot membuat perintah untuk mengubah isinya menjadi teks. Aturan penting sudah
> tertulis di PROJECT_CONTEXT.md, jadi Anda tidak terhalang.

### Langkah 17. Kerjakan prompt satu per satu
Urutannya ada di `docs/PROMPT_COPILOT.md` (Prompt B sampai I). Aturannya:
- Satu prompt, satu tahap. Jangan digabung.
- Setelah Copilot selesai, **lihat perubahannya** (ikon cabang di kiri, menu Source Control).
- Jalankan pengujian: `php artisan test`.
- Bila beres, simpan (Langkah 18).
- Prompt J (pindah ke online) **jangan dijalankan dulu**; itu untuk nanti.

---

## BAGIAN E — Kebiasaan kerja sehari-hari

### Langkah 18. Siklus untuk setiap fitur
```
git switch -c fitur/nama-fitur      # buat cabang baru untuk fitur ini
# ... kerjakan bersama Copilot ...
php artisan test                    # semua uji harus hijau
git add .
git commit -m "Pesan singkat tentang apa yang dikerjakan"
git push -u origin fitur/nama-fitur
```
Lalu di GitHub buat **Pull Request**, baca perubahannya sekali lagi, dan klik **Merge**. Setelah itu:
```
git switch main
git pull
```

Alasan memakai cabang: bila hasil Copilot kurang baik, cabang itu bisa dibuang tanpa merusak versi yang sudah benar.

### Langkah 19. Aturan aman untuk pemula
Lakukan:
- Baca dulu apa yang diubah Copilot sebelum menerimanya.
- Commit kecil dan sering.
- Jalankan `php artisan test` sebelum commit.
- Simpan data siswa nyata di luar Git.
- **Cadangkan database** secara berkala (lihat di bawah) dan simpan di tempat lain (flashdisk/drive pribadi), karena data hanya ada di komputer Anda.
- Minta Copilot menjelaskan bagian yang tidak Anda pahami.

Jangan:
- Menempel isi `.env`, kata sandi, atau data siswa asli ke chat.
- Menyetujui perintah terminal yang tidak Anda mengerti (terutama yang berisi `rm`, `del`, `drop`, `force`, atau `reset --hard`).
- Menjalankan `php artisan migrate:fresh` pada database yang sudah berisi data penting.
- Membuat repositori menjadi Public.
- Menulis norma atau angka tabel tes dari ingatan; selalu ambil dari berkas di `docs/reference`.
- Menaruh alamat `127.0.0.1` atau jalur `C:\...` tertulis tetap di kode (nanti repot saat online).

Cara mencadangkan database (jalankan di terminal; berkas hasilnya jangan di-commit):
```
mkdir cadangan
mysqldump -u root psikotes > cadangan/psikotes-2026-12-02.sql
```
Ganti tanggal sesuai hari ini. Untuk memulihkan: `mysql -u root psikotes < cadangan/NAMA-BERKAS.sql`.

### Langkah 20. Bila terjadi error
| Gejala | Yang dicoba |
|---|---|
| `php`, `composer`, atau `node` tidak dikenali | Tambahkan Laragon ke Path (Langkah 3), buka ulang VS Code |
| Halaman Laravel tidak muncul | Pastikan `php artisan serve` masih berjalan; coba alamat `http://127.0.0.1:8000` |
| `SQLSTATE ... Connection refused` | Pastikan Laragon **Start All**; periksa isi `.env` bagian database |
| `Access denied for user` | Periksa `DB_USERNAME` dan `DB_PASSWORD` di `.env` |
| Port sudah dipakai | Jalankan `php artisan serve --port=8001` |
| Tampilan tanpa gaya (CSS/JS tidak termuat) | Jalankan `npm install` lalu `npm run dev` di terminal kedua dan biarkan berjalan |
| Pembuatan PDF gagal | Periksa LibreOffice sudah terpasang dan `LIBREOFFICE_PATH` di `.env` benar |
| Git meminta login terus | Pastikan sudah Sign in with GitHub di VS Code (Langkah 5) |
| Copilot diam atau tidak muncul | Cek status akun Copilot di github.com/settings/copilot, lalu buka ulang VS Code |

Untuk error lain: salin **pesan error saja** (tanpa rahasia) ke Copilot Chat dan tanyakan penyebab
serta cara memperbaikinya.

### Langkah 21. Daftar periksa sebelum menutup VS Code
- [ ] Semua uji lolos (`php artisan test`)
- [ ] Perubahan sudah di-commit dan di-push
- [ ] Tidak ada data siswa nyata atau rahasia di dalam proyek
- [ ] Cadangan database terbaru sudah dibuat (bila ada data penting)
- [ ] Catatan hari ini ditulis (apa selesai, apa berikutnya) di bagian bawah `PROJECT_CONTEXT.md`

---

## BAGIAN F — Nanti, bila ingin online

Jangan dikerjakan sekarang. Bagian ini hanya gambaran agar Anda tahu apa yang akan berubah.

Yang **tidak berubah** (karena kode ditulis siap-online): aturan hitung, tampilan, database
rancangan, fitur, peran.

Yang **perlu disesuaikan**:
1. **Hosting dan domain:** pilih tempat (Laravel Cloud, Railway, Render, atau VPS), wilayah Singapura, aktifkan HTTPS.
2. **Pengaturan `.env` produksi:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` alamat sebenarnya, kunci aplikasi baru.
3. **Database:** pengguna khusus dengan kata sandi kuat (bukan `root` tanpa sandi).
4. **Penyimpanan berkas:** ganti ke penyimpanan objek privat (cukup mengubah disk).
5. **PDF:** pasang LibreOffice di server (biasanya lewat Docker), ubah `LIBREOFFICE_PATH`.
6. **Keamanan tambahan:** batas percobaan login, cookie aman, pencadangan otomatis terenkripsi, 2FA untuk asesor dan admin.
7. **Data nyata** baru dipindahkan setelah semua langkah di atas selesai dan diuji.

Saat itu tiba, gunakan **Prompt J** di `docs/PROMPT_COPILOT.md`, dan daftar periksa lengkap di
`PROJECT_CONTEXT.md` bagian 18.
