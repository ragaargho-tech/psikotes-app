# Kode area layout

Kode ini menempel pada tiap bagian layar (atribut `data-area` di berkas Blade). Nyalakan tombol **#** di bilah atas (di sebelah
tombol terang/gelap) untuk menampilkannya di layar, lalu sebut kodenya saat meminta perubahan, misalnya
"ubah tombol di **TLD-5**". Pilihan nyala/mati diingat di browser.

Format: awalan halaman + nomor. Aturan: tambahkan kode baru ke daftar ini setiap kali ada bagian layar baru. Perubahan tampilan
di sebuah kode memerlukan persetujuan dengan menyebut kodenya (lihat `.github/copilot-instructions.md` bagian 2).

## Kerangka (semua halaman yang memakai layout)

| Kode | Bagian |
|---|---|
| SDB-1 | Menu samping (sidebar) |
| SDB-2 | Logo/nama di menu samping |
| SDB-3 | Daftar menu |
| TOP-1 | Bilah atas |
| TOP-2 | Tombol buka/ciutkan menu |
| TOP-3 | Kotak pencarian |
| TOP-4 | Tombol layar penuh |
| TOP-5 | Notifikasi |
| TOP-6 | Tombol kode layout (#) |
| TOP-7 | Tombol tema terang/gelap |
| TOP-8 | Menu pengguna |
| HDR-1 | Judul halaman dan jejak navigasi |
| MAIN-1 | Area isi halaman |
| FTR-1 | Kaki halaman |

## Halaman

| Kode | Halaman | Bagian |
|---|---|---|
| DSH-1 | Dashboard | Kartu sambutan |
| DSH-2 sampai DSH-4 | Dashboard | Kartu angka: siswa, sesi tes, menunggu skoring |
| DSH-5 | Dashboard | Grafik hasil tes per bulan (contoh) |
| DSH-6 | Dashboard | Progres skoring (contoh) |
| DSH-7 | Dashboard | Aktivitas |
| DSH-8 | Dashboard | Menu cepat |
| DSH-9 | Dashboard | Tabel hasil tes terbaru |
| PSR-1 | Data siswa | Formulir tambah siswa |
| PSR-2 | Data siswa | Daftar siswa |
| SKL-1 | Entri hasil (daftar) | Daftar peserta draf |
| SKR-1 | Entri hasil (isi) | CFIT: pilihan skala, subtes, IQ manual, kartu hasil |
| SKR-2 | Entri hasil (isi) | EPPS |
| SKR-3 | Entri hasil (isi) | Gaya belajar |
| SKR-4 | Entri hasil (isi) | Minat (RIASEC) |
| SKR-AKSI | Entri hasil (isi) | Tombol "Serahkan untuk ditelaah" |
| TLH-1 | Telaah (daftar) | Filter |
| TLH-2 | Telaah (daftar) | Kartu jumlah per status |
| TLH-3 | Telaah (daftar) | Sebaran per kelas |
| TLH-4 | Telaah (daftar) | Daftar peserta |
| TLD-1 | Telaah (detail) | Identitas, status, tombol "Tandai sudah ditelaah" |
| TLD-2 | Telaah (detail) | Hasil asli dari skorer (hanya baca) |
| TLD-3 | Telaah (detail) | Penanda isian janggal |
| TLD-4 | Telaah (detail) | Tabel psikogram: rumus, revisi, akhir |
| TLD-5 | Telaah (detail) | Form revisi nilai |
| TLD-6 | Telaah (detail) | Riwayat revisi |
| TLD-7 | Telaah (detail) | Persetujuan, tombol cetak PDF (setelah final), dan buka kembali data final |
| TLD-8 | Telaah (detail) | Form kesimpulan laporan |
| LAP-1 | Laporan | Pencarian nama siswa |
| LAP-2 | Laporan | Daftar laporan final, catatan data kosong, tombol cetak PDF |
| PDN-1 | Panduan alat tes | Pengantar dan daftar isi |
| PDN-2 | Panduan alat tes | CFIT |
| PDN-3 | Panduan alat tes | EPPS |
| PDN-4 | Panduan alat tes | Gaya belajar |
| PDN-5 | Panduan alat tes | Minat (RIASEC) |
| PDN-6 | Panduan alat tes | Kraepelin |
| PDN-7 | Panduan alat tes | Alur penilaian dan revisi |
| PDN-8 | Panduan alat tes | Istilah |
| PGN-1 | Pengaturan warna | Kartu pilihan warna |
| PGL-1 | Pengaturan lab | Data penutup laporan dan tujuan tes bawaan |
| PRF-1 sampai PRF-3 | Profil | Data profil, kata sandi, hapus akun |

## Belum diberi kode

Halaman login dan registrasi (tata letak terpisah), halaman `/admin` (masih placeholder), serta kotak dialog
dan menu tarik-turun yang terbuka sesaat.
