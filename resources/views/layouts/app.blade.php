@php
    $authUser = auth('web')->user();
    $isStaff = $authUser?->isStaff() ?? false;
    $homeRoute = $isStaff ? 'staff.dashboard' : 'dashboard';
    $roleLabel = $isStaff
        ? ($authUser->hasRole('admin') ? 'Admin / HR' : ($authUser->hasRole('sm') ? 'Senior Manager' : 'Manager'))
        : 'Kandidat';
    $navGroups = [];
    if ($authUser && $isStaff) {
        $isAdminNav = $authUser->hasRole('admin');
        $isManagerNav = $authUser->hasRole('manager');
        $isSmOnlyNav = ! $isAdminNav && ! $isManagerNav && $authUser->hasRole('sm');
        $queueLabel = $isAdminNav
            ? 'Antrean lamaran'
            : ($isSmOnlyNav ? 'Approval rekomendasi' : 'Tugas penilaian');
        $staffItems = [
            ['route' => 'staff.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('staff.dashboard')],
            ['route' => 'staff.index', 'label' => $queueLabel, 'icon' => 'inbox', 'active' => request()->routeIs('staff.index', 'staff.show')],
            ['route' => 'staff.vacancies.index', 'label' => 'Lowongan magang', 'icon' => 'briefcase', 'active' => request()->routeIs('staff.vacancies.*')],
        ];
        if ($isAdminNav || $isManagerNav) {
            $staffItems[] = ['route' => 'staff.requests.index', 'label' => 'Permintaan magang', 'icon' => 'clipboard', 'active' => request()->routeIs('staff.requests.*')];
        }
        if ($isAdminNav) {
            $staffItems[] = ['route' => 'staff.users.index', 'label' => 'Pengguna staf', 'icon' => 'users', 'active' => request()->routeIs('staff.users.*')];
        }
        $navGroups[] = ['label' => 'Ruang kerja', 'items' => $staffItems];
    } elseif ($authUser) {
        $navGroups[] = [
            'label' => 'Ruang kerja',
            'items' => [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('dashboard')],
                ['route' => 'applicant.profile.edit', 'label' => 'Profil & pendidikan', 'icon' => 'user', 'active' => request()->routeIs('applicant.profile.*')],
                ['route' => 'applications.index', 'label' => 'Lamaran saya', 'icon' => 'file-text', 'active' => request()->routeIs('applications.*', 'apply.create')],
                ['route' => 'vacancies.index', 'label' => 'Cari lowongan', 'icon' => 'briefcase', 'active' => request()->routeIs('vacancies.*', 'home')],
            ],
        ];
    }
    $mobileNavItems = collect($navGroups)->flatMap(fn (array $group) => $group['items']);
    $showGreeting = request()->routeIs('dashboard', 'staff.dashboard');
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
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-paper focus:px-4 focus:py-2.5 focus:text-sm focus:shadow">
        Lewati ke konten utama
    </a>

    <div class="flex min-h-screen">
        {{-- Sidebar --}}
        <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-r border-line bg-paper md:flex">
            <a href="{{ route($homeRoute) }}" class="flex h-14 shrink-0 items-center gap-2.5 border-b border-line px-4 no-underline transition-colors hover:bg-surface/60">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-primary text-[11px] font-bold tracking-tight text-white" aria-hidden="true">IN</span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-semibold tracking-tight text-ink">Ruang Magang</span>
                    <span class="block truncate text-[11px] text-muted">PT INKA (Persero)</span>
                </span>
            </a>

            <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-4">
                @foreach ($navGroups as $group)
                    <p class="sidebar-label">{{ $group['label'] }}</p>
                    <div class="mt-1 space-y-0.5">
                        @foreach ($group['items'] as $item)
                            <a href="{{ route($item['route']) }}"
                               @class(['sidebar-link', 'sidebar-link-active' => $item['active']])
                               @if ($item['active']) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" :size="17" class="shrink-0 opacity-85" />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-2.5 border-t border-line px-4 py-3">
                <x-avatar :name="$authUser?->name ?? ''" size="sm" />
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-semibold leading-tight text-ink">{{ $authUser?->name }}</span>
                    <span class="mt-0.5 block truncate text-[11px] leading-tight text-muted">{{ $roleLabel }}</span>
                </span>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top bar sejajar tinggi dengan header sidebar (h-14) --}}
            <header class="sticky top-0 z-20 border-b border-line bg-paper/95 backdrop-blur-sm">
                <div class="flex h-14 items-center gap-3 px-4 sm:px-6">
                    <a href="{{ route($homeRoute) }}" class="flex min-w-0 items-center gap-2 no-underline md:hidden">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-primary text-[11px] font-bold tracking-tight text-white" aria-hidden="true">IN</span>
                        <span class="truncate text-sm font-semibold tracking-tight text-ink">Ruang Magang</span>
                    </a>

                    <div class="ml-auto flex items-center gap-3">
                        <a href="{{ route('home') }}" class="hidden text-[13px] font-medium text-muted transition-colors hover:text-ink sm:inline">Portal publik</a>
                        <span class="hidden h-4 w-px bg-line sm:block" aria-hidden="true"></span>
                        <span class="hidden text-[13px] text-muted lg:inline">{{ $authUser?->email }}</span>
                        <span class="hidden h-4 w-px bg-line lg:block" aria-hidden="true"></span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-muted transition-colors hover:bg-primary-soft hover:text-primary">Keluar</button>
                        </form>
                    </div>
                </div>

                @if ($mobileNavItems->isNotEmpty())
                    <nav aria-label="Navigasi ruang kerja" class="flex gap-1 overflow-x-auto border-t border-line/80 px-4 py-2 md:hidden">
                        @foreach ($mobileNavItems as $item)
                            <a href="{{ route($item['route']) }}"
                               @class([
                                   'inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors',
                                   'bg-primary-soft font-semibold text-primary-hover' => $item['active'],
                                   'text-ink/80 hover:bg-surface hover:text-ink' => ! $item['active'],
                               ])
                               @if ($item['active']) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" :size="15" />
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                @endif
            </header>

            <main id="main" tabindex="-1" class="flex-1 bg-surface">
                {{-- Header halaman --}}
                <div class="mx-auto max-w-content px-4 pb-5 pt-6 sm:px-6">
                    @hasSection('back')
                        <div class="mb-3">@yield('back')</div>
                    @endif
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div class="min-w-0">
                            @if ($showGreeting)
                                <p class="text-xs font-medium text-muted">Halo, {{ $authUser?->name }} · {{ $roleLabel }}</p>
                            @endif
                            <h1 @class(['text-xl font-semibold leading-tight tracking-tight text-ink sm:text-2xl', 'mt-1' => $showGreeting])>@yield('title', 'Ruang Magang')</h1>
                            @hasSection('subtitle')
                                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-muted">@yield('subtitle')</p>
                            @endif
                        </div>
                        @hasSection('actions')
                            <div class="flex flex-wrap items-center gap-2.5">@yield('actions')</div>
                        @endif
                    </div>
                </div>

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
