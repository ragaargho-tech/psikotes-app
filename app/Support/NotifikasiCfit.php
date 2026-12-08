<?php

namespace App\Support;

/**
 * Notifikasi sekejap (toast) untuk laman CFIT dan daftar skor, dari flash session setelah simpan atau impor.
 */
class NotifikasiCfit
{
    /**
     * @return array{jenis: string, judul: string, teks: string, hasil: string}|null  jenis: success atau warning
     */
    public static function dari(): ?array
    {
        $status = session('status');

        if ($status === 'cfit-diimpor') {
            return ['jenis' => 'success', 'judul' => 'Impor berhasil', 'teks' => 'Jawaban CFIT berhasil diimpor dari template.', 'hasil' => ''];
        }

        if ($status === 'epps-tersimpan') {
            $butirKosong = (int) session('belum_diisi', 0);

            return ['jenis' => 'warning', 'judul' => 'Tersimpan, belum lengkap', 'teks' => "Jawaban EPPS berhasil disimpan. Masih ada {$butirKosong} butir belum diisi.", 'hasil' => ''];
        }

        if ($status === 'papi-tersimpan') {
            $butirKosong = (int) session('belum_diisi', 0);

            return ['jenis' => 'warning', 'judul' => 'Tersimpan, belum lengkap', 'teks' => "Jawaban PAPI Kostick berhasil disimpan. Masih ada {$butirKosong} butir belum diisi.", 'hasil' => ''];
        }

        if ($status === 'papi-lengkap') {
            return ['jenis' => 'success', 'judul' => 'Tersimpan', 'teks' => 'Jawaban PAPI Kostick lengkap dan tersimpan.', 'hasil' => ''];
        }

        if ($status === 'jawaban-direset') {
            return ['jenis' => 'warning', 'judul' => 'Direset', 'teks' => 'Semua jawaban CFIT, EPPS, dan PAPI Kostick peserta ini dihapus.', 'hasil' => ''];
        }

        if ($status === 'cfit-direset') {
            return ['jenis' => 'warning', 'judul' => 'Direset', 'teks' => 'Semua jawaban dan hasil CFIT peserta ini dihapus.', 'hasil' => ''];
        }

        if ($status === 'cfit-hasil-tersimpan') {
            return ['jenis' => 'success', 'judul' => 'Tersimpan', 'teks' => 'Hasil CFIT berhasil disimpan.', 'hasil' => ''];
        }

        if ($status !== 'cfit-tersimpan') {
            return null;
        }

        $butirKosong = (int) session('belum_diisi', 0);
        $hasil = match (session('hasil_cfit')) {
            'tersimpan' => 'Skor subtes dan IQ tersimpan.',
            'iq' => 'Skor subtes tersimpan. IQ belum bisa dihitung otomatis (norma belum tersedia); isi IQ di Isi hasil.',
            'kunci' => 'Skor belum dihitung: kunci jenis soal ini belum diisi (Pengaturan Norma > Kunci soal).',
            'jawaban' => 'Skor belum dihitung: masih ada butir jawaban yang kosong.',
            default => '',
        };

        return [
            'jenis' => $butirKosong > 0 ? 'warning' : 'success',
            'judul' => $butirKosong > 0 ? 'Tersimpan, belum lengkap' : 'Tersimpan',
            'teks' => 'Jawaban CFIT berhasil disimpan.'.($butirKosong > 0 ? " Masih ada {$butirKosong} butir belum diisi." : ''),
            'hasil' => $hasil,
        ];
    }
}
