<?php

namespace App\Services\Laporan;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Konversi .docx ke PDF dengan LibreOffice: soffice --headless --convert-to pdf.
 *
 * Letak program dibaca dari config('reports.libreoffice_path') (LIBREOFFICE_PATH di .env), jadi tidak ada
 * jalur Windows di kode. LibreOffice memakai folder profil sendiri dan hanya boleh dijalankan satu per satu
 * pada profil yang sama, sehingga konversi diantrekan dengan kunci cache.
 */
class LibreOfficeKonverter implements KonverterPdf
{
    public function __construct(
        private string $program,
        private int $batasWaktu,
        private string $folderProfil,
    ) {}

    public function ubahKePdf(string $berkasDocx, string $folderKeluar): string
    {
        $this->pastikanProgramAda();

        $proses = new Process([
            $this->program,
            '-env:UserInstallation='.$this->uriBerkas($this->folderProfil),
            '--headless',
            '--norestore',
            '--nolockcheck',
            '--convert-to',
            'pdf',
            '--outdir',
            $folderKeluar,
            $berkasDocx,
        ], null, [
            // `php artisan serve` (dan sebagian web server) tidak meneruskan TEMP/TMP. Tanpa keduanya
            // LibreOffice di Windows berhenti mendadak (kode 0xC0000409), jadi folder sementaranya diberikan di sini.
            'TEMP' => $folderKeluar,
            'TMP' => $folderKeluar,
        ]);
        $proses->setTimeout($this->batasWaktu);

        try {
            Cache::lock('laporan:libreoffice', $this->batasWaktu + 10)
                ->block($this->batasWaktu, fn () => $proses->run());
        } catch (ProcessTimedOutException $e) {
            throw new KonversiPdfGagal('LibreOffice melewati batas waktu.', ['batas_waktu' => $this->batasWaktu], $e);
        } catch (LockTimeoutException $e) {
            throw new KonversiPdfGagal('Antrean konversi PDF terlalu lama.', ['batas_waktu' => $this->batasWaktu], $e);
        }

        $pdf = rtrim($folderKeluar, '/\\').DIRECTORY_SEPARATOR.pathinfo($berkasDocx, PATHINFO_FILENAME).'.pdf';

        if (! $proses->isSuccessful() || ! is_file($pdf) || filesize($pdf) === 0) {
            throw new KonversiPdfGagal('LibreOffice tidak menghasilkan PDF.', [
                'kode_keluar' => $proses->getExitCode(),
                'galat' => Str::limit(trim($proses->getErrorOutput()), 500),
            ]);
        }

        return $pdf;
    }

    /** Jalur lengkap yang tidak ada berarti LIBREOFFICE_PATH salah. Nama saja (mis. "soffice") dicari di PATH. */
    private function pastikanProgramAda(): void
    {
        $jalurLengkap = str_contains($this->program, '/') || str_contains($this->program, '\\');

        if ($jalurLengkap && ! is_file($this->program)) {
            throw new KonversiPdfGagal('Program LibreOffice tidak ditemukan. Periksa LIBREOFFICE_PATH di .env.');
        }
    }

    /** Folder profil LibreOffice ditulis sebagai URI berkas (file:///...). */
    private function uriBerkas(string $jalur): string
    {
        return 'file:///'.ltrim(str_replace('\\', '/', $jalur), '/');
    }
}
