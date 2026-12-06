{{-- Keterangan jumlah hasil di bawah tabel berhalaman: "Menampilkan 1–8 dari 8 hasil". Angkanya dari paginator, jadi selalu konsisten. --}}
@props(['daftar'])

@if ($daftar->total() > 0)
    <p class="app-muted m-0 text-sm" data-info-hasil>Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }} hasil.</p>
@endif
