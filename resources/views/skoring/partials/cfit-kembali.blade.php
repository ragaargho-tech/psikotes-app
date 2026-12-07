{{-- Tombol Kembali: di pop-up menutup dialog, di laman penuh kembali ke daftar skor. --}}
@if ($dariDaftar)
    <button type="button" class="siswa-btn siswa-btn-kedua" data-tutup-cfit>Kembali</button>
@else
    <a href="{{ route('skoring.index', $filter) }}" class="siswa-btn siswa-btn-kedua">Kembali</a>
@endif
