<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <script>
            (function () {
                var tema = localStorage.getItem('theme');
                if (tema) {
                    document.documentElement.setAttribute('data-theme', tema);
                }
                if (localStorage.getItem('showArea') === '1') {
                    document.documentElement.classList.add('show-area');
                }
            })();
        </script>


        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @auth
            <style>
                :root { --primary: {{ auth()->user()->accentColor() }}; }
                :root[data-theme="dark"] { --primary: {{ auth()->user()->accentColorGelap() }}; }
                :root, :root[data-theme="dark"] { --sidebar: {{ auth()->user()->sidebarColor() }}; }
            </style>
        @endauth
    </head>
    <body {{ $attributes }}>
        @include('partials.sidebar')
        <div class="app-mask" id="sidebar-mask"></div>

        <div class="app-main">
            @include('partials.topbar')

            <main class="app-page" data-area="MAIN-1">
                @isset($header)
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2" data-area="HDR-1">
                        <h1 class="app-page-title m-0">{{ $header }}</h1>
                        @isset($breadcrumb)
                            {{-- Klik navigasi = kembali ke laman sebelumnya (riwayat browser; bila tidak ada, ke tautan sebelumnya). --}}
                            <nav class="app-muted text-sm">
                                <a href="{{ url()->previous() }}" class="app-breadcrumb-kembali"
                                   title="Kembali ke laman sebelumnya"
                                   onclick="if (history.length > 1) { history.back(); return false; }">{{ $breadcrumb }}</a>
                            </nav>
                        @endisset
                    </div>
                @endisset

                {{ $slot }}
            </main>

            <footer class="app-footer" data-area="FTR-1">
                <span>© {{ date('Y') }} {{ config('app.name', 'Laravel') }}</span>
                <span>Sistem pengolahan data psikotes</span>
            </footer>
        </div>
    </body>
</html>
