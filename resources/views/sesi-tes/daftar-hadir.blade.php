<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar hadir {{ $sekolah?->nama }}</title>
    <style>
        @page { size: A4; margin: 18mm 20mm; }
        body { margin: 0; font-family: "Times New Roman", Times, serif; font-size: 12pt; color: #000; background: #eef0f5; }
        .lembar { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 18mm 20mm; background: #fff; box-sizing: border-box; }
        .kop { text-align: center; white-space: pre-line; line-height: 1.35; font-size: 11pt; }
        .garis { border: 0; border-top: 3px solid #000; margin: 10px 0 14px; }
        .judul { text-align: center; font-weight: bold; text-decoration: underline; margin: 0 0 14px; }
        .meta { border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 1px 0; vertical-align: top; }
        .meta td:first-child { width: 80px; }
        .meta td:nth-child(2) { width: 12px; }
        table.hadir { width: 100%; border-collapse: collapse; font-size: 11pt; }
        table.hadir th, table.hadir td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
        table.hadir th { text-align: center; }
        table.hadir td.tengah { text-align: center; }
        table.hadir td.ttd { width: 30%; }
        table.hadir tr { page-break-inside: avoid; }
        .tanda-tangan { margin-top: 28px; margin-left: auto; width: 60%; text-align: left; line-height: 1.5; page-break-inside: avoid; }
        .tanda-tangan .ruang { height: 64px; }
        .bilah { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; font-family: system-ui, sans-serif; font-size: 14px; }
        .bilah a, .bilah button { padding: 8px 14px; border: 1px solid #556ee6; border-radius: 4px; background: #556ee6; color: #fff; font: inherit; cursor: pointer; text-decoration: none; }
        .bilah a.kedua { background: #fff; color: #556ee6; }
        @media print {
            body { background: #fff; }
            .lembar { margin: 0; padding: 0; width: auto; min-height: 0; }
            .bilah { display: none; }
        }
    </style>
</head>
<body>
    <div class="bilah">
        <a href="{{ url()->previous() }}" class="kedua">Kembali</a>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="lembar">
        @if (! empty($data['kop']))
            <div class="kop">{{ $data['kop'] }}</div>
        @endif
        <hr class="garis">

        <p class="judul">DAFTAR HADIR</p>

        <table class="meta">
            <tr><td>Tanggal</td><td>:</td><td>{{ ! empty($data['tanggal']) ? \Carbon\Carbon::parse($data['tanggal'])->locale('id')->translatedFormat('l, j F Y') : '' }}</td></tr>
            <tr><td>Sesi</td><td>:</td><td>{{ ! empty($data['sesi']) ? 'Sesi '.$data['sesi'] : '' }}</td></tr>
            <tr><td>Tempat</td><td>:</td><td>{{ $data['tempat'] ?? '' }}</td></tr>
            <tr><td>Acara</td><td>:</td><td>{{ $data['acara'] ?? '' }}</td></tr>
            <tr><td>Institusi</td><td>:</td><td>{{ $sekolah?->nama }}</td></tr>
        </table>

        <table class="hadir">
            <thead>
                <tr>
                    <th style="width: 48px;">No Urut</th>
                    <th style="width: 110px;">NISN</th>
                    <th>Nama Siswa</th>
                    <th style="width: 44px;">JK</th>
                    <th style="width: 90px;">Kelas</th>
                    <th class="ttd">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($siswa as $indeks => $item)
                    <tr>
                        <td class="tengah">{{ $indeks + 1 }}</td>
                        <td>{{ $item->nisn ?: '-' }}</td>
                        <td>{{ $item->nama }}</td>
                        <td class="tengah">{{ $item->jenis_kelamin }}</td>
                        <td>{{ $item->classRoom?->nama ?? '-' }}</td>
                        <td class="ttd">&nbsp;</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="tengah">Belum ada siswa pada institusi atau kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="tanda-tangan">
            <div>{{ $data['jabatan'] ?? 'Kepala Lab' }},</div>
            <div class="ruang"></div>
            <div>{{ $lab->kepala_lab_nama ?: '................................' }}</div>
            @if ($lab->kepala_lab_nip)
                <div>NIP {{ $lab->kepala_lab_nip }}</div>
            @endif
        </div>
    </div>
</body>
</html>
