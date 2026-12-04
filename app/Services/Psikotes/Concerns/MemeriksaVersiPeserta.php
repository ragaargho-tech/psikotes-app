<?php

namespace App\Services\Psikotes\Concerns;

use App\Models\TestParticipant;
use Illuminate\Validation\ValidationException;

trait MemeriksaVersiPeserta
{
    /**
     * Menolak perubahan bila data peserta sudah diubah pengguna lain sejak halaman dibuka.
     *
     * Versi adalah waktu ubah terakhir (updated_at) saat halaman dimuat. Setiap perubahan hasil,
     * status, atau revisi memperbarui waktu itu, sehingga halaman yang usang terdeteksi.
     *
     * @throws ValidationException
     */
    private function cekVersi(TestParticipant $participant, string $versi): void
    {
        if ($participant->updated_at?->format('Y-m-d H:i:s') !== $versi) {
            throw ValidationException::withMessages([
                'versi' => 'Data ini baru diubah pengguna lain. Halaman sudah berisi data terbaru; periksa lagi isian Anda, lalu simpan ulang.',
            ]);
        }
    }
}
