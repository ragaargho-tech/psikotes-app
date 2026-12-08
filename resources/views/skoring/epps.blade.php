<x-layouts.app>
    <x-slot:header>Isi EPPS: {{ $participant->student?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / {{ $participant->student?->nama }} / EPPS</x-slot:breadcrumb>

    @include('skoring.partials.epps-isi')

    <script src="{{ asset('js/epps.js') }}"></script>
    <script>
        eppsInit(document.querySelector('[data-epps]'));
    </script>
</x-layouts.app>
