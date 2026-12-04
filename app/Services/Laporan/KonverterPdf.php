<?php

namespace App\Services\Laporan;

/**
 * Mengubah berkas .docx menjadi PDF. Dibungkus antarmuka agar mesin konversi mudah diganti
 * (mis. LibreOffice di Docker saat online) dan bisa dipalsukan dalam uji.
 */
interface KonverterPdf
{
    /**
     * @param  string  $berkasDocx  jalur absolut berkas .docx
     * @param  string  $folderKeluar  jalur absolut folder tempat PDF ditulis
     * @return string jalur absolut PDF yang dihasilkan
     *
     * @throws KonversiPdfGagal
     */
    public function ubahKePdf(string $berkasDocx, string $folderKeluar): string;
}
