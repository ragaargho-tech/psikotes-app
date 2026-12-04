<?php

namespace App\Services\Laporan;

use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Pengisi template laporan. Menambah dua hal pada TemplateProcessor:
 * teks selalu di-escape (aman untuk karakter &, <, >), dan daftar butir (karakteristik, saran)
 * dibuat dengan menyalin paragraf berpenanda sehingga format butir di template tetap dipakai.
 */
class TemplateLaporan extends TemplateProcessor
{
    /** @param  array<string, string>  $nilai  nama penanda => teks */
    public function isiTeks(array $nilai): void
    {
        foreach ($nilai as $penanda => $teks) {
            $this->tempDocumentMainPart = $this->setValueForPart(
                static::ensureMacroCompleted($penanda),
                $this->replaceCarriageReturns($this->escape($teks)),
                $this->tempDocumentMainPart,
                self::MAXIMUM_REPLACEMENTS_DEFAULT,
            );
        }
    }

    /**
     * Mengganti paragraf berisi ${penanda} dengan satu paragraf per butir. Daftar kosong menghapus paragrafnya.
     *
     * @param  array<int, string>  $butir
     */
    public function isiDaftar(string $penanda, array $butir): void
    {
        $letak = $this->findContainingXmlBlockForMacro(static::ensureMacroCompleted($penanda));
        if ($letak === false) {
            return;
        }

        // Identitas paragraf Word (w14:paraId) tidak boleh kembar pada salinan.
        $paragraf = preg_replace('/ w14:(paraId|textId)="[^"]*"/', '', $this->getSlice($letak['start'], $letak['end']));

        $salinan = array_map(
            fn (string $teks) => str_replace(static::ensureMacroCompleted($penanda), $this->escape($teks), $paragraf),
            $butir,
        );

        $this->tempDocumentMainPart = $this->getSlice(0, $letak['start']).implode('', $salinan).$this->getSlice($letak['end']);
    }

    private function escape(string $teks): string
    {
        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
