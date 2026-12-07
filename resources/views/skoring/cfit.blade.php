<x-layouts.app>
    <x-slot:header>Isi CFIT: {{ $siswa?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / {{ $siswa?->nama }} / CFIT</x-slot:breadcrumb>

    @include('skoring.partials.toast-cfit', ['notifikasi' => $notifikasi])

    <div class="app-card mb-4">
        <p class="app-muted m-0 text-sm">Kunci jawaban CFIT belum tersedia di sistem, jadi RS, total, IQ, dan kategori belum dihitung.</p>
    </div>

    @include('skoring.partials.cfit-isi')

    <script src="{{ asset('js/cfit.js') }}"></script>
    <script>
        cfitInit(document.querySelector('[data-cfit]'));
    </script>
</x-layouts.app>
