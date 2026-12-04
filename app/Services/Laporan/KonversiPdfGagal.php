<?php

namespace App\Services\Laporan;

use RuntimeException;
use Throwable;

/** Konversi .docx ke PDF gagal. Konteks hanya berisi data teknis (tanpa data pribadi) untuk log. */
class KonversiPdfGagal extends RuntimeException
{
    /** @param  array<string, mixed>  $konteks */
    public function __construct(string $message, private array $konteks = [], ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    /** @return array<string, mixed> */
    public function konteks(): array
    {
        return $this->konteks;
    }
}
