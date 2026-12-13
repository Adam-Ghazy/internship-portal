<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ruang Magang') · {{ config('app.name', 'Ruang Magang') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-paper focus:px-4 focus:py-2.5 focus:text-sm focus:shadow">
        Lewati ke konten utama
    </a>

    @include('layouts.partials.header')

    <main id="main" tabindex="-1" class="flex-1">
        @yield('content')
    </main>

    @include('layouts.partials.footer')
</body>
</html>
