<?php

/*
 * Membuat resources/templates/laporan_psikogram.docx dari template laporan asli dengan menyisipkan penanda ${...}.
 * Hanya teks isian yang diganti; tabel, lebar kolom, tinggi baris, margin, dan seksi tidak diubah.
 * Stabilo kuning (penanda isian di template contoh) dihapus. Daftar penanda: docs/LAPORAN.md.
 *
 * Pakai: php scripts/buat_template_laporan.php docs/reference/Template_Laporan_Psikotes_DUMMY.docx resources/templates/laporan_psikogram.docx
 * Bila lab mengganti template, periksa lagi nomor tabel/baris/sel di bawah (urutannya mengikuti template DUMMY).
 */

[$_, $asal, $tujuan] = $argv;
const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
$zip = new ZipArchive;
$zip->open($asal);
$xml = $zip->getFromName('word/document.xml');
$zip->close();
$d = new DOMDocument;
$d->loadXML($xml);
$x = new DOMXPath($d);
$x->registerNamespace('w', W);

// 1. Hapus stabilo kuning (penanda isian di template contoh).
foreach (iterator_to_array($x->query('//w:highlight[@w:val="yellow"]')) as $h) {
    $h->parentNode->removeChild($h);
}

function sel(int $t, int $r, int $c): DOMElement
{
    global $x;

    return $x->query('(//w:tbl)['.($t + 1).']/w:tr['.($r + 1).']/w:tc['.($c + 1).']')->item(0) ?? throw new Exception("sel $t $r $c");
}
function paragraf(DOMElement $tc, int $i): DOMElement
{
    global $x;

    return $x->query('w:p', $tc)->item($i) ?? throw new Exception('p');
}
/** Ganti isi paragraf dengan satu run berteks $teks, memakai rPr run pertama (atau rPr tertentu). */
function isi(DOMElement $p, string $teks, ?DOMElement $rPr = null): void
{
    global $x, $d;
    $runs = iterator_to_array($x->query('w:r', $p));
    $rPr ??= $runs ? $x->query('w:rPr', $runs[0])->item(0) : null;
    $rPr = $rPr?->cloneNode(true);
    foreach ($runs as $r) {
        $p->removeChild($r);
    }
    foreach (iterator_to_array($x->query('w:proofErr|w:bookmarkStart|w:bookmarkEnd', $p)) as $n) {
        $p->removeChild($n);
    }
    $r = $d->createElementNS(W, 'w:r');
    if ($rPr) {
        $r->appendChild($rPr);
    }
    $t = $d->createElementNS(W, 'w:t', $teks);
    $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
    $r->appendChild($t);
    $p->appendChild($r);
}
function hanyaParagrafPertama(DOMElement $tc, int $sisakan = 1): void
{
    global $x;
    foreach (array_slice(iterator_to_array($x->query('w:p', $tc)), $sisakan) as $p) {
        $tc->removeChild($p);
    }
}
/** Semua sel tanda dijadikan salinan paragraf sel yang berisi X agar tinggi baris tetap sama di mana pun X berada. */
function selTanda(int $t, int $r, array $kolom, string $awalan): void
{
    global $x;
    $contoh = null;
    foreach ($kolom as $c) {
        $p = paragraf(sel($t, $r, $c), 0);
        if (trim($p->textContent) === 'X') {
            $contoh = $p;
        }
    }
    if (! $contoh) {
        throw new Exception("X tidak ada di baris $r");
    }
    foreach ($kolom as $i => $c) {
        $tc = sel($t, $r, $c);
        $baru = $contoh->cloneNode(true);
        $tc->replaceChild($baru, paragraf($tc, 0));
        isi($baru, '${'.$awalan.($i + 1).'}');
    }
}

// 2. Identitas.
isi(paragraf(sel(0, 1, 1), 0), '${nama}');
isi(paragraf(sel(0, 1, 2), 0), '${jenis_kelamin}');
isi(paragraf(sel(0, 2, 1), 0), '${nomor_peserta}');
isi(paragraf(sel(0, 3, 1), 0), '${tanggal_lahir}');
isi(paragraf(sel(0, 3, 2), 0), '${usia}');
isi(paragraf(sel(0, 4, 1), 0), '${tujuan_tes}');
isi(paragraf(sel(0, 5, 1), 0), '${tanggal_tes}');

// 3. IQ dan tanda X (7 kolom), aspek B/C (7 baris x 5 kolom).
$pIq = $x->query('w:p[contains(., "IQ =")]', sel(1, 1, 0))->item(0) ?? throw new Exception('IQ');
isi($pIq, 'IQ =${iq}');
selTanda(1, 2, [1, 2, 3, 4, 5, 6, 7], 'iq_x');
foreach ([3, 4, 5, 6, 8, 9, 10] as $i => $baris) {
    selTanda(2, $baris, [2, 3, 4, 5, 6], 'aspek'.($i + 1).'_');
}

// 4. Gaya belajar.
isi(paragraf(sel(3, 1, 0), 0), '${gaya_belajar}');
isi(paragraf(sel(3, 1, 1), 0), '${gaya_gambaran}');
isi(paragraf(sel(3, 2, 1), 1), '${karakteristik}');
hanyaParagrafPertama(sel(3, 2, 1), 2);
isi(paragraf(sel(3, 3, 1), 1), '${saran}');
hanyaParagrafPertama(sel(3, 3, 1), 2);

// 5. Minat.
foreach ([1, 2, 3] as $i) {
    isi(paragraf(sel(3, 5, $i), 0), '${minat'.$i.'}');
    isi(paragraf(sel(3, 6, $i), 0), '${minat'.$i.'_gambaran}');
}
isi(paragraf(sel(3, 7, 0), 0), '${minat_profil}');
isi(paragraf(sel(3, 8, 1), 0), '${contoh_profesi}');

// 6. Kesimpulan: satu run hitam 12 pt.
$pKes = $x->query('//w:body/w:p[contains(., "Berdasarkan hasil pemeriksaan")]')->item(0);
isi($pKes, '${kesimpulan}', $x->query('w:r[1]/w:rPr', $pKes)->item(0));

// 7. Penutup.
$psi = sel(4, 0, 0);
$kep = sel(4, 0, 1);
isi(paragraf($psi, 8), '${psikolog_nama}');
isi(paragraf($psi, 9), '${psikolog_sipp}');
isi(paragraf($kep, 0), '${kota_tanggal}');
isi(paragraf($kep, 8), '${kepala_lab_nama}');
isi(paragraf($kep, 9), '${kepala_lab_nip}');

copy($asal, $tujuan);
$zip = new ZipArchive;
$zip->open($tujuan);
$zip->addFromString('word/document.xml', $d->saveXML());
$zip->close();
preg_match_all('/\$\{[^}]+\}/', $d->saveXML(), $m);
echo count($m[0])." penanda\n";
