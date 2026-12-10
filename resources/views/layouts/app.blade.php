@php
    $authUser = auth('web')->user();
    $isStaff = $authUser?->isStaff() ?? false;
    $isAdminNav = $isStaff && $authUser->hasRole('admin');
    $roleLabels = [];
    foreach (['admin' => 'Admin / HR', 'manager' => 'Manager', 'sm' => 'Senior Manager'] as $role => $label) {
        if ($isStaff && $authUser->hasRole($role)) $roleLabels[] = $label;
    }
    $roleLabel = $isStaff ? implode(' · ', $roleLabels) : 'Pelamar';
    $navGroups = [];
    if ($authUser && $isStaff) {
        $staffItems = [
            ['route' => 'dashboard', 'label' => 'Penugasan saya', 'icon' => 'users', 'active' => request()->routeIs('dashboard')],
            ['route' => 'staff.dashboard', 'label' => 'Panel staf', 'icon' => 'monitor', 'active' => request()->routeIs('staff.dashboard')],
            ['route' => 'staff.index', 'label' => $isAdminNav ? 'Antrean lamaran' : 'Tugas penilaian', 'icon' => 'inbox', 'active' => request()->routeIs('staff.index', 'staff.show')],
        ];
        if ($isAdminNav) $staffItems[] = ['route' => 'staff.users.index', 'label' => 'Pengguna staf', 'icon' => 'users', 'active' => request()->routeIs('staff.users.*')];
        $navGroups[] = ['label' => 'Seleksi magang', 'items' => $staffItems];
    } elseif ($authUser) {
        $navGroups[] = ['label' => 'Ruang pelamar', 'items' => [
            ['route' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'monitor', 'active' => request()->routeIs('dashboard')],
            ['route' => 'applications.index', 'label' => 'Lamaran saya', 'icon' => 'file-text', 'active' => request()->routeIs('applications.*', 'apply.create')],
            ['route' => 'home', 'label' => 'Cari lowongan', 'icon' => 'inbox', 'active' => request()->routeIs('home', 'vacancies.show')],
        ]];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ruang Magang') · {{ config('app.name', 'Ruang Magang') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-paper focus:px-4 focus:py-3">Lewati ke konten utama</a>
    <div class="flex min-h-screen">
        <aside class="sticky top-0 hidden h-screen w-56 shrink-0 flex-col border-r border-line bg-paper md:flex">
            <a href="{{ route('dashboard') }}" class="workspace-brand flex h-16 shrink-0 items-center gap-3 border-b border-line px-5">
                <span class="border-l-4 border-primary pl-2 text-lg font-bold tracking-tight text-primary">INKA</span>
                <span class="text-sm font-semibold leading-tight">Ruang<br>Magang</span>
            </a>
            <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-5">@include('layouts.partials.workspace-nav')</nav>
            <div class="border-t border-line p-4">
                <p class="break-words text-sm font-semibold">{{ $authUser?->name }}</p>
                <p class="mt-1 text-xs leading-5 text-muted">{{ $roleLabel }}</p>
            </div>
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-line bg-paper">
                <div class="flex min-h-16 flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6">
                    <a href="{{ route('dashboard') }}" class="text-sm font-semibold md:hidden"><span class="mr-2 font-bold text-primary">INKA</span>Ruang Magang</a>
                    <p class="hidden text-xs font-semibold uppercase tracking-wider text-muted md:block">Portal magang · {{ $roleLabel }}</p>
                    <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="min-h-11 px-2 text-sm font-semibold text-primary hover:text-primary-hover">Keluar</button></form>
                </div>
                <details id="workspace-menu" class="border-t border-line md:hidden">
                    <summary class="cursor-pointer px-4 py-3 text-sm font-semibold">Menu ruang kerja <span class="ml-2 font-normal text-muted">{{ $roleLabel }}</span></summary>
                    <nav aria-label="Navigasi mobile" class="px-3 pb-2 pt-3">@include('layouts.partials.workspace-nav')</nav>
                </details>
            </header>
            <main id="main" tabindex="-1" class="min-w-0 flex-1 bg-surface">
                <div class="mx-auto max-w-content px-4 pb-5 pt-6 sm:px-6">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div class="min-w-0">
                            <p class="break-words text-sm text-muted">{{ $authUser?->name }} · {{ $roleLabel }}</p>
                            <h1 class="mt-1 text-2xl font-semibold leading-tight text-ink">@yield('title', 'Ruang Magang')</h1>
                            @hasSection('subtitle')<p class="mt-2 max-w-prose text-sm leading-6 text-muted">@yield('subtitle')</p>@endif
                        </div>
                        @hasSection('actions')<div class="flex flex-wrap items-center gap-3">@yield('actions')</div>@endif
                    </div>
                </div>
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
