# Cetak laporan psikogram (Prompt I)

Laporan dibuat dengan mengisi salinan template Word, lalu mengubahnya ke PDF memakai LibreOffice yang
terpasang langsung di Windows. Tidak memakai Docker dan tidak memakai HTML ke PDF.

## Alur

1. Asesor mengisi **kesimpulan** di layar telaah (TLD-8). Kesimpulan wajib ada sebelum tombol "Setujui".
2. Saat asesor menyetujui (final), data penutup **disalin ke `reports`**: psikolog pemeriksa, nama dan NIP
   kepala lab, serta kota. Psikolog diambil dari sesi tes; bila sesi belum punya psikolog, dipakai data psikolog
   milik akun asesor yang menyetujui. Tanggal laporan = tanggal persetujuan (`reports.approved_at`).
3. Kepala lab, asesor, atau admin menekan **Cetak PDF** di `/laporan` (atau di layar telaah setelah final).
4. `CetakLaporanService`:
   - menolak bila status bukan Final (juga dijaga `TestParticipantPolicy::cetakLaporan`);
   - membuat folder acak di disk privat (`storage/app/private/laporan/sementara/<uuid>`);
   - mengisi `resources/templates/laporan_psikogram.docx` dengan `TemplateLaporan` (turunan `TemplateProcessor`);
   - menolak bila masih ada penanda `${...}` yang tidak terisi (template tidak cocok);
   - memanggil `KonverterPdf` (implementasi `LibreOfficeKonverter`: `soffice --headless --convert-to pdf`);
   - menyimpan PDF ke `laporan/pdf/laporan-<id peserta>.pdf` di disk privat, lalu mengunduhkannya;
   - **selalu** menghapus folder sementara, berhasil maupun gagal;
   - mencatat `audit_logs` aksi `cetak_laporan` (hanya id).
5. Bila konversi gagal: log `Cetak laporan: konversi PDF gagal.` berisi id peserta, kode keluar, dan pesan galat
   LibreOffice (tanpa nama siswa). Pengguna melihat pesan "PDF laporan gagal dibuat ..." di halaman sebelumnya.

## Pengaturan

| Kunci `.env` | Isi | Bawaan |
|---|---|---|
| `LIBREOFFICE_PATH` | Letak `soffice` (Windows: jalur lengkap `soffice.exe`; Linux/Docker: `soffice`) | `soffice` |
| `LIBREOFFICE_TIMEOUT` | Batas waktu satu konversi (detik) | 120 |
| `REPORTS_DISK` | Disk penyimpanan (harus disk lokal, karena LibreOffice butuh jalur berkas) | `local` (privat) |

Semua dibaca lewat `config/reports.php`. Konversi diantrekan (kunci cache `laporan:libreoffice`) karena
LibreOffice memakai satu folder profil (`storage/app/private/laporan/profil-libreoffice`).

Data penutup yang berlaku untuk seluruh lab diisi di **Pengaturan lab** (`/pengaturan/lab`, admin dan kepala lab):
nama kepala lab, NIP, kota, dan tujuan tes bawaan. Tujuan tes per sesi disimpan di `test_sessions.tujuan`;
bila kosong dipakai tujuan tes bawaan.

## Isi laporan dan sumber datanya

| Penanda | Isi | Sumber |
|---|---|---|
| `nama`, `jenis_kelamin`, `tanggal_lahir` | Identitas | `students` |
| `nomor_peserta` | Nomor urut peserta di sesi | `test_participants.no_urut` |
| `usia` | "15 Tahun 2 Bulan" | tanggal lahir s.d. tanggal sesi tes |
| `tujuan_tes`, `tanggal_tes` | | `test_sessions.tujuan` (atau tujuan bawaan lab), `test_sessions.tanggal` |
| `iq` | IQ | `cfit_results.iq_manual` (IQ yang tersimpan, manual atau dari norma) |
| `iq_x1` … `iq_x7` | Tanda X di 7 kolom kecerdasan | kategori Kamus domain `iq` (7 pita, urutan 1–7) |
| `aspek1_1` … `aspek7_5` | Tanda X SR, R, C, T, ST untuk 7 aspek | `aspect_scores.label_akhir` (revisi asesor bila ada) |
| `gaya_belajar`, `gaya_gambaran` | Tipe dominan dan gambarannya | `learning_style_results` + Kamus `gaya_belajar` |
| `karakteristik`, `saran` | Daftar butir (satu baris Kamus = satu butir) | Kamus `gaya_belajar` |
| `minat1`…`minat3`, `minat1_gambaran`… | Tiga minat tertinggi dan gambarannya | `interest_results` + Kamus `riasec` |
| `minat_profil`, `contoh_profesi` | | `interest_results.gambaran_profil`, `contoh_profesi` |
| `kesimpulan` | Kesimpulan asesor | `reports.kesimpulan` |
| `psikolog_nama`, `psikolog_sipp` | | psikolog di `reports` (atau sesi) |
| `kota_tanggal` | "Malang, 30 Juli 2024" | `reports.kota` (atau pengaturan lab) + `approved_at` |
| `kepala_lab_nama`, `kepala_lab_nip` | | salinan di `reports` (atau pengaturan lab) |

Halaman `/laporan` menampilkan catatan bila ada data yang kosong, misalnya teks Kamus yang belum diisi
(saat ini saran gaya belajar Visual serta gambaran minat Realistic dan Enterprising) atau IQ dari norma sementara.
Laporan tetap bisa dicetak; bagian yang kosong tercetak kosong.

## Template

- Asli: `docs/reference/Template_Laporan_Psikotes_DUMMY.docx` (tidak diubah).
- Bertanda: `resources/templates/laporan_psikogram.docx`, dibuat ulang dengan
  `php scripts/buat_template_laporan.php docs/reference/Template_Laporan_Psikotes_DUMMY.docx resources/templates/laporan_psikogram.docx`.
- Yang diubah skrip hanya teks isian. Tabel, lebar kolom, tinggi baris, margin, dan seksi tetap. Stabilo kuning
  (penanda isian di template contoh) dihapus; warna merah tanda X tetap seperti template.
- Sel tanda X dibuat seragam (salinan paragraf sel yang berisi X) agar tinggi baris tidak berubah di mana pun X berada.

## Ukuran kertas, margin, dan jumlah halaman

- A4 (11.910 × 16.840 twip = 595 × 842 pt) dan margin 0,5 inci (720 twip) di kedua seksi: sama persis dengan
  template (diuji di `LaporanTest`).
- **Jumlah halaman template asli adalah 3**, bukan 4 seperti tertulis di spesifikasi awal. Metadata Word di berkas
  template mencatat `Pages = 3`, dan LibreOffice juga menghasilkan 3 halaman (halaman 1: identitas sampai awal gaya
  belajar; halaman 2: gaya belajar, minat, kesimpulan; halaman 3: keterangan dan tanda tangan).
- Seksi kedua (kesimpulan) bertipe *continuous*, jadi kesimpulan menyambung di halaman 2. Isi yang jauh lebih panjang
  dari contoh (kesimpulan, gambaran minat) bisa membuat laporan menjadi 4 halaman; tata letaknya tetap sama.
  Kesimpulan dibatasi 2.000 karakter (`reports.kesimpulan_maks`); contoh di template sekitar 800 karakter.

## Uji

- `php artisan test --filter=LaporanTest`: hanya final, peran, isi template, tanda X, revisi, kegagalan konversi,
  berkas sementara, pengaturan lab, kesimpulan, salinan data penutup. Memakai konverter palsu (tanpa LibreOffice).
- `php artisan test --group=libreoffice`: konversi sungguhan untuk satu siswa dummy, dibandingkan dengan konversi
  template asli (jumlah halaman dan ukuran kertas). Sekitar 10–20 detik; tidak ikut `php artisan test` biasa.
- Data dummy siap cetak: `php artisan db:seed --class=DummyLaporanSeeder` (hanya local/testing) membuat
  "Siswa Dummy Final" berstatus Final dan pengaturan lab dummy.

## Saat pindah ke server

Ganti `LIBREOFFICE_PATH` (mis. `soffice` di Linux/Docker) atau ganti kelas yang diikat ke `KonverterPdf` di
`AppServiceProvider`. Disk laporan harus disk lokal di server yang sama dengan LibreOffice.
