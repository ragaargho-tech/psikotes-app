# Alur Database

Catatan skema untuk Prompt C. Migrasi ada di `database/migrations/2026_12_02_100001` sampai `100020`.
Data referensi (kategori, variabel EPPS, teks, psikolog dummy) ada di `database/seeders/data/referensi.json`
dan dimuat oleh `ReferenceDataSeeder`.

## Alur data

1. **Sekolah** (`schools`) memiliki **kelas** (`classes`) dan **siswa** (`students`).
2. **Sesi tes** (`test_sessions`) dibuat per sekolah, tanggal, ruang, dan sesi. Asesor (`psychologist_id`)
   ditentukan di sini. Tester dan skorer disimpan sebagai teks.
3. **Peserta** (`test_participants`) menghubungkan siswa ke sesi. Status alur ada di sini:
   `draf` → `siap_ditelaah` → `ditelaah` → `final`. Satu siswa hanya boleh sekali per sesi (unik).
   Catatan Kraepelin disimpan di `kraepelin_catatan` (keputusan tampil atau tidak masih terbuka).
4. **Hasil per tes** (relasi satu-ke-satu dengan peserta):
   - `cfit_results`: subtes 1–4 dan `iq_manual` (IQ diketik manual, Versi 1).
   - `epps_results` dan `epps_scores`: kode norma (1–4) dan skor per variabel (kategori + skala 1–5).
   - `learning_style_results`: skor visual, auditori, dan kinestetik.
   - `interest_results`: tiga minat RIASEC, konsistensi, gambaran profil, dan contoh profesi.
5. **Skor aspek** (`aspect_scores`) menyimpan tiga nilai: rumus, revisi, dan akhir, masing-masing dengan label.
   Kelompok dan kode dipakai untuk membedakan aspek.
6. **Revisi** (`revisions`) hanya ditambah. Setiap perubahan nilai aspek dicatat di sini beserta alasan dan user.
7. **Laporan** (`reports`) menyimpan nama kepala lab, kesimpulan, psikolog penyusun, dan data persetujuan
   (`approved_by`, `approved_at`).

## Tabel referensi (data-driven)

- `categories`: kategori IQ (`domain = iq`) dan EPPS (`domain = epps`) dengan batas bawah dan atas.
  Batas atas kosong berarti tidak terbatas.
- `epps_variables`: 15 variabel EPPS beserta jenis skala (`normal` atau `tengah`).
- `lookup_texts`: teks gaya belajar (`gaya_belajar`) dan RIASEC (`riasec`).
- `norms`: norma EPPS (belum diisi, menunggu Prompt F).
- `norms_cfit`: norma CFIT. **Sengaja kosong**, karena IQ diketik manual.

## Tabel pendukung

- `psychologists`: psikolog, opsional terhubung ke `users`. Data psikolog di seeder hanya dummy dan hanya
  dimuat di lingkungan `local` atau `testing`.
- `audit_logs`: jejak perubahan (`data_lama` dan `data_baru` dalam JSON).

## Keputusan yang berbeda dari rancangan awal

- `status` ada di `test_participants`, bukan di `reports`, karena status berlaku per siswa per sesi.
- `roles` tidak dibuat di sini. Ditangani oleh spatie/laravel-permission di Prompt D.
- `test_participants` ditambahkan sebagai tabel tersendiri (disetujui pengguna pada rancangan).
- `aspect_scores` memisahkan rumus, revisi, dan akhir menjadi kolom terpisah agar riwayat perhitungan tidak hilang.

## Tabel peran dan akses (Prompt D)

- Tabel dari `spatie/laravel-permission`: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`. Migrasi `2026_12_02_152253_create_permission_tables`.
- Peran: admin, operator, skorer, asesor, kepala_lab (`RoleSeeder`).
- Akun dummy per peran dibuat `DummyUserSeeder` hanya di local/testing.

## Keputusan dari pengguna

- Kamus (`categories`, `lookup_texts`) diisi oleh operator admin lab lewat aplikasi. Kolom teksnya dibuat nullable,
  jadi tempatnya sudah siap walau isinya masih kosong. Layar pengelolaannya dibuat di tahap dashboard dan admin.
- Kraepelin hanya tampil untuk asesor. Tidak masuk laporan PDF/Excel.
- Ekspor hasil: Excel atau PDF.
- Tabel `sessions` sudah dibuat oleh migrasi bawaan `0001_01_01_000000_create_users_table`, jadi tidak perlu tabel tambahan
  untuk `SESSION_DRIVER=database`.

## Skoring CFIT dan pilihan skala (diperbarui 2026-12-03)

Migrasi `2026_12_03_200001` dan `2026_12_03_200002`. Layanan: `CfitScoringService`. Sumber data norma: `database/seeders/data/cfit_norma.json`
(dimuat `CfitNormSeeder`, aman dijalankan berulang). Penjelasan lengkap untuk pengguna ada di halaman `/panduan`.

| Tabel / kolom | Isi |
|---|---|
| `cfit_scales` | Satu baris per skala (`skala 2`, `skala 3`): label, `aktif`, dan `batas_subtes` (jumlah soal tiap subtes). Skala tanpa data: `aktif = false` |
| `norms_cfit` | Norma per skala: `usia_min`, `usia_max` (dewasa = 99), `total_rs` 0 sampai total soal, `iq`, dan `sumber` (`placeholder` atau `resmi`) |
| `categories` domain `cfit` | Klasifikasi IQ modul CFIT (8 kategori). Domain `iq` (dari Kamus Excel) tetap dipakai sebaran per kelas dan kolom template laporan |
| `cfit_results.skala` | Skala yang dipilih saat diskor (bawaan `skala 3`) |
| `cfit_results.usia_tes` | Usia penuh saat tes, dari tanggal lahir siswa dan tanggal sesi |
| `cfit_results.iq_manual` | **IQ akhir yang dipakai** (diketik atau dari norma). Nama kolom dipertahankan agar kode lain tidak berubah |
| `cfit_results.iq_sumber` | `manual`, `norma_placeholder`, atau `norma_resmi`. Kosong pada data lama dianggap manual |

Alur simpan (`HasilInputService`): validasi skor per subtes sesuai skala (`SimpanHasilRequest`) → total RS → usia → bila IQ manual kosong, IQ dicari
di `norms_cfit` menurut skala, kelompok usia, dan total RS → bila norma belum bisa dipakai (usia kosong, di bawah batas, skala belum aktif), skorer
diminta mengisi IQ manual. IQ dari norma `placeholder` menghasilkan penanda `iq_norma_sementara` di layar telaah.

Mengganti norma atau mengaktifkan Skala 2: edit `cfit_norma.json`, lalu `php artisan db:seed --class=CfitNormSeeder`.

## Hal yang masih terbuka

- Detail format ekspor Excel dan PDF (kolom dan tata letak) akan ditentukan saat Prompt I.
- Data CFIT Skala 2 (jumlah soal per subtes, kelompok usia, norma) menunggu dari pengguna.
- Daftar kategori IQ mana yang dipakai di laporan (klasifikasi CFIT baru atau pita lama dari Kamus).

## Alur telaah dan revisi asesor (Prompt H)

Tidak ada migrasi baru; Prompt H memakai tabel `test_participants`, `aspect_scores`, `revisions`, `reports`, dan `audit_logs`.

**Status peserta** (`test_participants.status`) dan siapa yang boleh memindahkannya (`TelaahService`, dijaga `TestParticipantPolicy`):

| Dari → ke | Siapa | Syarat |
|---|---|---|
| draf → siap_ditelaah | operator, skorer | CFIT, EPPS (15 kategori), gaya belajar, dan minat sudah tersimpan. Nilai rumus 7 aspek dihitung dan disimpan |
| siap_ditelaah → ditelaah | asesor | – |
| ditelaah → final | asesor | Kesimpulan (`reports.kesimpulan`) wajib sudah diisi. Mengisi `approved_by`, `approved_at`, psikolog (dari sesi, atau psikolog milik asesor), dan salinan data penutup dari `lab_settings` (Prompt I) |
| final → ditelaah | asesor | Catatan wajib (disimpan di `audit_logs.data_baru.catatan`); persetujuan dicabut |

Setiap aksi berjalan dalam `DB::transaction()`, mengunci baris peserta (`lockForUpdate`), dan memeriksa **versi** (waktu `updated_at` saat halaman dibuka) agar dua pengguna tidak saling menimpa.

**Nilai psikogram** (`aspect_scores`, `kelompok = psikogram`, `kode` = nama aspek), mengikuti sheet MASTER:

| Kolom | Arti | Padanan Excel |
|---|---|---|
| `nilai_rumus`, `label_rumus` | Rata-rata skala EPPS **tidak dibulatkan** (mis. 3,50) dan tingkat SR/R/C/T/ST. Tidak pernah diubah revisi | "Psikogram (Rumus)" |
| `nilai_revisi`, `label_revisi` | Nilai asesor (bilangan bulat 1–5). Kosong bila tidak direvisi | "Psikogram (Analisa Asesor)" |
| `nilai_akhir`, `label_akhir` | Revisi bila ada, selain itu rumus. **Laporan memakai kolom ini** | "Psikogram Final Asesor" |

Tingkat dari nilai dibulatkan ke atas pada 0,5 (`ROUND(x,0)` di Excel; 2,5 menjadi 3).

**Revisi** hanya pada status siap_ditelaah dan ditelaah, hanya pada tujuh aspek. Alasan wajib (minimal 5 karakter). Satu revisi menambah satu baris `revisions` (asesor, aspek, nilai lama dan baru berikut tingkatnya, alasan, waktu) dan satu baris `audit_logs` tanpa nama atau NISN siswa.

**Penanda isian janggal** (`PenandaJanggalService`) dibuat manual: hanya membaca isian skorer, tanpa aturan hitung baru. Nilai yang ditandai ada di dua konstanta layanan itu: konsistensi EPPS Pembohong atau Sangat Pembohong, konsistensi minat Rendah, jumlah gaya belajar bukan 30, dan hasil yang belum diisi (termasuk IQ). Contoh di `Contoh_Tabulasi_DUMMY` memakai nilai konsistensi yang sama.

**Sebaran per kelas** (`SebaranKelasService`) memakai query agregat: jumlah per status, sebaran kategori IQ, dan rata-rata nilai akhir tiap aspek. Siswa tanpa kelas dikelompokkan sebagai "Tanpa kelas".

## Cetak laporan (Prompt I)

Migrasi `2026_12_04_100001_create_lab_settings_table`:

| Tabel / kolom | Isi |
|---|---|
| `lab_settings` (satu baris) | `kepala_lab_nama`, `kepala_lab_nip`, `kota`, `tujuan_tes_bawaan`. Diubah di `/pengaturan/lab` (admin, kepala lab) |
| `test_sessions.tujuan` | Tujuan tes per sesi (mis. "Psikotes SMK"). Kosong = tujuan tes bawaan lab |
| `reports.kepala_lab_nip`, `reports.kota` | Salinan saat disetujui (bersama `kepala_lab_nama` yang sudah ada), agar laporan final tidak berubah bila pengaturan lab diganti |

`reports.kesimpulan` diisi asesor lewat `TelaahService::simpanKesimpulan` (status siap_ditelaah atau ditelaah, dicek versi,
audit log hanya mencatat bahwa kesimpulan diubah dan panjangnya, tanpa isi). Alur cetak, sumber tiap isian laporan,
dan catatan jumlah halaman ada di `docs/LAPORAN.md`.
