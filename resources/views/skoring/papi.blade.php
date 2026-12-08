<x-layouts.app>
    <x-slot:header>Isi PAPI Kostick: {{ $participant->student?->nama }}</x-slot:header>
    <x-slot:breadcrumb>Beranda / Entri hasil / {{ $participant->student?->nama }} / PAPI Kostick</x-slot:breadcrumb>

    @include('skoring.partials.papi-isi')

    <script src="{{ asset('js/papi.js') }}"></script>
    <script>
        papiInit(document.querySelector('[data-papi]'));
    </script>
</x-layouts.app>
