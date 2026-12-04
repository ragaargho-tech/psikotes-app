<?php

namespace App\Services\Laporan;

use App\Models\AuditLog;
use App\Models\TestParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\Settings;
use Throwable;

/**
 * Mencetak laporan psikogram: isi salinan template .docx, ubah ke PDF, simpan di disk privat.
 *
 * Berkas sementara (salinan template dan .docx terisi) ditaruh di folder acak pada disk privat dan selalu
 * dihapus setelah selesai, berhasil maupun gagal. Log kegagalan hanya memuat id peserta dan data teknis.
 */
class CetakLaporanService
{
    public function __construct(
        private DataLaporanService $data,
        private KonverterPdf $konverter,
    ) {}

    /**
     * @return string jalur PDF pada disk config('reports.disk')
     *
     * @throws LaporanGagalDibuat
     */
    public function cetak(TestParticipant $participant, User $user): string
    {
        $participant->loadMissing('report');

        if ($participant->status !== TestParticipant::STATUS_FINAL || $participant->report?->approved_at === null) {
            throw new LaporanGagalDibuat('Hanya laporan berstatus Final yang bisa dicetak.');
        }

        $disk = Storage::disk(config('reports.disk'));
        $folder = trim(config('reports.folder_sementara'), '/').'/'.Str::uuid();
        $tujuan = trim(config('reports.folder_hasil'), '/')."/laporan-{$participant->id}.pdf";

        $disk->makeDirectory($folder);
        $tempDirSebelumnya = Settings::getTempDir();

        try {
            // Salinan kerja template dibuat PhpWord di folder sementara milik cetakan ini, bukan di temp sistem.
            Settings::setTempDir($disk->path($folder));

            $docx = $disk->path($folder.'/laporan.docx');
            $this->isiTemplate($participant, $docx);

            $pdf = $this->konverter->ubahKePdf($docx, $disk->path($folder));
            $disk->put($tujuan, file_get_contents($pdf));
        } catch (KonversiPdfGagal $e) {
            Log::error('Cetak laporan: konversi PDF gagal.', ['peserta_id' => $participant->id, 'alasan' => $e->getMessage()] + $e->konteks());

            throw new LaporanGagalDibuat('PDF laporan gagal dibuat. '.$e->getMessage().' Coba lagi; bila tetap gagal, hubungi admin.', previous: $e);
        } catch (LaporanGagalDibuat $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Cetak laporan: galat tak terduga.', ['peserta_id' => $participant->id, 'galat' => $e::class]);

            throw new LaporanGagalDibuat('Laporan gagal dibuat karena galat sistem. Hubungi admin.', previous: $e);
        } finally {
            Settings::setTempDir($tempDirSebelumnya);
            $disk->deleteDirectory($folder);
        }

        AuditLog::create([
            'user_id' => $user->id,
            'aksi' => 'cetak_laporan',
            'tabel' => 'reports',
            'record_id' => $participant->report->id,
            'data_baru' => ['test_participant_id' => $participant->id],
        ]);

        return $tujuan;
    }

    /** Nama berkas unduhan: Laporan-Psikotes-nama-siswa.pdf. */
    public function namaUnduhan(TestParticipant $participant): string
    {
        $nama = Str::slug((string) $participant->student?->nama) ?: 'peserta-'.$participant->id;

        return "Laporan-Psikotes-{$nama}.pdf";
    }

    /** @throws LaporanGagalDibuat */
    private function isiTemplate(TestParticipant $participant, string $tujuan): void
    {
        $isi = $this->data->untuk($participant);

        $template = new TemplateLaporan(config('reports.template'));
        $template->isiTeks($isi['nilai']);
        foreach ($isi['daftar'] as $penanda => $butir) {
            $template->isiDaftar($penanda, $butir);
        }

        $sisa = $template->getVariables();
        if ($sisa !== []) {
            Log::error('Cetak laporan: template berisi penanda yang tidak dikenal.', ['penanda' => $sisa]);

            throw new LaporanGagalDibuat('Template laporan tidak cocok dengan aplikasi. Hubungi admin.');
        }

        $template->saveAs($tujuan);
    }
}
