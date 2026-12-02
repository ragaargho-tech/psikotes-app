<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpWord\Element\Cell as WordCell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use Throwable;

class ExtractReferenceFiles extends Command
{
    protected $signature = 'reference:extract';

    protected $description = 'Membaca berkas acuan (.xlsx dan .docx) di docs/reference menjadi teks untuk dibaca pengembang';

    /** Folder sumber dan folder hasil; berkas sumber tidak pernah ditulis ulang. */
    private string $sourceDir;

    private string $outputDir;

    public function handle(): int
    {
        $this->sourceDir = base_path('docs/reference');
        $this->outputDir = $this->sourceDir.DIRECTORY_SEPARATOR.'extracted';
        File::ensureDirectoryExists($this->outputDir);

        $gagal = 0;

        foreach (File::files($this->sourceDir) as $berkas) {
            $ekstensi = strtolower($berkas->getExtension());

            try {
                match ($ekstensi) {
                    'xlsx' => $this->ekstrakExcel($berkas->getPathname(), $berkas->getFilenameWithoutExtension()),
                    'docx' => $this->ekstrakWord($berkas->getPathname(), $berkas->getFilenameWithoutExtension()),
                    default => null,
                };
            } catch (Throwable $e) {
                $gagal++;
                $this->error("GAGAL {$berkas->getFilename()}: {$e->getMessage()}");
            }
        }

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function ekstrakExcel(string $path, string $namaBerkas): void
    {
        $spreadsheet = SpreadsheetIOFactory::load($path);
        $folder = $this->outputDir.DIRECTORY_SEPARATOR.$namaBerkas;
        File::ensureDirectoryExists($folder);

        $this->info("Excel: {$namaBerkas}");

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $hasil = $this->bacaSheet($sheet);
            $namaFile = $this->namaAmanBerkas($sheet->getTitle()).'.json';

            File::put(
                $folder.DIRECTORY_SEPARATOR.$namaFile,
                json_encode($hasil, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            );

            $this->line(sprintf(
                '  - %s [%s]: %d sel, %d rumus',
                $sheet->getTitle(),
                $hasil['status'],
                count($hasil['sel']),
                $hasil['jumlah_rumus']
            ));
        }
    }

    /**
     * Mengambil alamat sel, nilai, dan rumus. Nilai hasil rumus diambil dari cache berkas
     * (getOldCalculatedValue) agar tidak menghitung ulang dan tidak mengubah apa pun.
     *
     * @return array{nama: string, status: string, jumlah_rumus: int, sel: array<int, array<string, mixed>>}
     */
    private function bacaSheet(Worksheet $sheet): array
    {
        $sel = [];
        $jumlahRumus = 0;

        foreach ($sheet->getCoordinates() as $kode) {
            /** @var Cell $cell */
            $cell = $sheet->getCell($kode);
            $nilai = $cell->getValue();

            if ($nilai === null || $nilai === '') {
                continue;
            }

            $entri = ['alamat' => $kode];

            if ($cell->isFormula()) {
                $jumlahRumus++;
                $entri['rumus'] = (string) $nilai;
                $entri['nilai'] = $cell->getOldCalculatedValue();
            } else {
                $entri['nilai'] = $nilai;
            }

            $sel[] = $entri;
        }

        return [
            'nama' => $sheet->getTitle(),
            // Sheet tersembunyi tetap dibaca; statusnya dicatat agar mudah dilacak.
            'status' => $sheet->getSheetState(),
            'jumlah_rumus' => $jumlahRumus,
            'sel' => $sel,
        ];
    }

    private function ekstrakWord(string $path, string $namaBerkas): void
    {
        $dokumen = WordIOFactory::load($path);
        $folder = $this->outputDir.DIRECTORY_SEPARATOR.$namaBerkas;
        File::ensureDirectoryExists($folder);

        $baris = ['# Ekstraksi: '.basename($path), ''];

        foreach ($dokumen->getSections() as $indeks => $section) {
            $baris = array_merge($baris, $this->infoHalaman($section, $indeks + 1), ['']);
            $baris[] = '## Teks';
            $baris[] = '';
            $baris = array_merge($baris, $this->teksDari($section->getElements()));
        }

        File::put($folder.DIRECTORY_SEPARATOR.'teks.md', implode("\n", $baris)."\n");
        $this->info("Word: {$namaBerkas} (teks.md ditulis)");
    }

    /**
     * Ukuran dan margin di PhpWord dalam twip (1 inci = 1440 twip).
     *
     * @return array<int, string>
     */
    private function infoHalaman(Section $section, int $nomor): array
    {
        $gaya = $section->getStyle();
        $inci = fn (?int $twip): string => $twip === null ? '-' : number_format($twip / 1440, 2, ',', '').' inci';

        return [
            "## Pengaturan halaman (seksi {$nomor})",
            '- Lebar: '.$inci($gaya->getPageSizeW()),
            '- Tinggi: '.$inci($gaya->getPageSizeH()),
            '- Margin atas: '.$inci($gaya->getMarginTop()),
            '- Margin bawah: '.$inci($gaya->getMarginBottom()),
            '- Margin kiri: '.$inci($gaya->getMarginLeft()),
            '- Margin kanan: '.$inci($gaya->getMarginRight()),
        ];
    }

    /**
     * Menelusuri elemen dokumen (paragraf, teks, tabel) dan mengembalikan setiap paragraf sebagai baris.
     *
     * @param  iterable<mixed>  $elemen
     * @return array<int, string>
     */
    private function teksDari(iterable $elemen): array
    {
        $hasil = [];

        foreach ($elemen as $item) {
            if ($item instanceof Table) {
                foreach ($item->getRows() as $baris) {
                    foreach ($baris->getCells() as $sel) {
                        /** @var WordCell $sel */
                        $hasil = array_merge($hasil, $this->teksDari($sel->getElements()));
                    }
                    $hasil[] = '';
                }

                continue;
            }

            if ($item instanceof Text) {
                $hasil[] = $item->getText();

                continue;
            }

            if (method_exists($item, 'getElements')) {
                $isi = trim(implode('', $this->teksDari($item->getElements())));
                if ($isi !== '') {
                    $hasil[] = $isi;
                }
            }
        }

        return $hasil;
    }

    /** Nama berkas aman di Windows dan Linux (tanpa karakter terlarang). */
    private function namaAmanBerkas(string $nama): string
    {
        return preg_replace('/[^A-Za-z0-9_\- ]+/', '_', $nama) ?: 'sheet';
    }
}
