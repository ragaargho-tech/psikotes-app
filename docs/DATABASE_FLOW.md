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

## Hal yang masih terbuka

- Detail format ekspor Excel dan PDF (kolom dan tata letak) akan ditentukan saat Prompt I.
