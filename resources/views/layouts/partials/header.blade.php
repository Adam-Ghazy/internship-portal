@php
    $isHome = request()->routeIs('home');
    $isCatalog = request()->routeIs('vacancies.*');
    $isFlow = request()->routeIs('selection-flow');
    $authUser = auth('web')->user();
    $isStaff = $authUser?->isStaff() ?? false;
@endphp
<header class="sticky top-0 z-30 border-b border-line bg-paper/95 backdrop-blur-sm">
    <div class="mx-auto flex h-16 max-w-content items-center justify-between gap-4 px-5 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-7">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-ink no-underline">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-bold tracking-tight text-white" aria-hidden="true">IN</span>
                <span class="min-w-0 leading-tight">
                    <span class="block text-[15px] font-semibold tracking-tight text-ink">Ruang Magang</span>
                    <span class="block text-[11px] font-medium text-muted">PT INKA (Persero)</span>
                </span>
            </a>

            <nav aria-label="Navigasi utama" class="hidden h-16 items-center gap-6 md:flex">
                <a
                    href="{{ route('vacancies.index') }}"
                    @if ($isCatalog) aria-current="page" @endif
                    class="inline-flex h-full items-center border-b-2 text-sm transition-colors {{ $isCatalog ? 'border-primary font-semibold text-primary' : 'border-transparent font-medium text-ink/80 hover:text-ink' }}"
                >
                    Posisi magang
                </a>

                <a
                    href="{{ route('selection-flow') }}"
                    @if ($isFlow) aria-current="page" @endif
                    class="inline-flex h-full items-center border-b-2 text-sm transition-colors {{ $isFlow ? 'border-primary font-semibold text-primary' : 'border-transparent font-medium text-ink/80 hover:text-ink' }}"
                >
                    Alur seleksi
                </a>

                @if ($authUser && ! $isStaff)
                    <a
                        href="{{ route('applications.index') }}"
                        class="inline-flex h-full items-center border-b-2 border-transparent text-sm font-medium text-ink/80 transition-colors hover:text-ink"
                    >
                        Lamaran saya
                    </a>
                @endif
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @auth('web')
                <x-button :href="$isStaff ? route('staff.dashboard') : route('dashboard')" variant="primary" size="sm">
                    {{ $isStaff ? 'Dashboard staf' : 'Dashboard' }}
                </x-button>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-muted transition-colors hover:bg-primary-soft hover:text-primary">
                        Keluar
                    </button>
                </form>
            @else
                <x-button :href="route('login')" variant="ghost" size="sm">Masuk</x-button>
                <x-button :href="route('register')" variant="primary" size="sm">Daftar</x-button>
            @endauth
        </div>
    </div>

    {{-- Navigasi ringkas untuk layar kecil --}}
    <nav aria-label="Navigasi portal" class="flex items-center gap-5 overflow-x-auto border-t border-line/80 px-5 md:hidden">
        <a
            href="{{ route('vacancies.index') }}"
            @if ($isCatalog) aria-current="page" @endif
            class="shrink-0 border-b-2 py-2.5 text-[13px] transition-colors {{ $isCatalog ? 'border-primary font-semibold text-primary' : 'border-transparent font-medium text-muted hover:text-ink' }}"
        >
            Posisi magang
        </a>
        <a
            href="{{ route('selection-flow') }}"
            @if ($isFlow) aria-current="page" @endif
            class="shrink-0 border-b-2 py-2.5 text-[13px] transition-colors {{ $isFlow ? 'border-primary font-semibold text-primary' : 'border-transparent font-medium text-muted hover:text-ink' }}"
        >
            Alur seleksi
        </a>
        @if ($authUser && ! $isStaff)
            <a
                href="{{ route('applications.index') }}"
                class="shrink-0 border-b-2 border-transparent py-2.5 text-[13px] font-medium text-muted transition-colors hover:text-ink"
            >
                Lamaran saya
            </a>
        @endif
    </nav>
</header>
