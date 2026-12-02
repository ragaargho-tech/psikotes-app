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
            })();
        </script>

        @auth
            <style>
                :root { --primary: {{ auth()->user()->accentColor() }}; }
                :root, :root[data-theme="dark"] { --sidebar: {{ auth()->user()->sidebarColor() }}; }
            </style>
        @endauth

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @include('partials.sidebar')
        <div class="app-mask" id="sidebar-mask"></div>

        <div class="app-main">
            @include('partials.topbar')

            <main class="app-page">
                @isset($header)
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h1 class="app-page-title m-0">{{ $header }}</h1>
                        @isset($breadcrumb)
                            <nav class="app-muted text-sm">{{ $breadcrumb }}</nav>
                        @endisset
                    </div>
                @endisset

                {{ $slot }}
            </main>

            <footer class="app-footer">
                <span>© {{ date('Y') }} {{ config('app.name', 'Laravel') }}</span>
                <span>Sistem pengolahan data psikotes</span>
            </footer>
        </div>
    </body>
</html>
