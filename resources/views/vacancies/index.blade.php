@extends('layouts.public')

@section('title', 'Posisi magang')

@section('content')
@php
    $hasActiveFilter = $search !== '' || $selectedUnit !== '' || $selectedStatus !== 'all';
@endphp

{{-- Header katalog dan bilah pencarian/filter --}}
<section aria-labelledby="catalog-heading" class="border-b border-line bg-paper">
    <div class="mx-auto max-w-content px-5 py-8 sm:px-6 sm:py-10 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="flex items-center gap-2.5 text-[11px] font-semibold uppercase tracking-[0.09em] text-primary">
                    <span class="h-[1.5px] w-5 bg-primary" aria-hidden="true"></span>
                    Katalog Posisi · PT INKA (Persero)
                </p>
                <h1 id="catalog-heading" class="mt-2.5 text-2xl font-semibold leading-tight tracking-[-0.02em] text-ink sm:text-[30px]">
                    Posisi magang
                </h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    {{ $openCount }} dari {{ $totalCount }} posisi sedang membuka pendaftaran. Cari berdasarkan bidang, jurusan, atau unit kerja.
                </p>
            </div>
            <a href="{{ route('selection-flow') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-primary transition-colors hover:text-primary-hover hover:underline underline-offset-4">
                Pelajari alur seleksi
                <x-icon name="arrow-right" :size="15" />
            </a>
        </div>

        <form action="{{ route('vacancies.index') }}" method="GET" class="mt-6 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,0.85fr)_auto]">
            <div>
                <label for="filter-q" class="sr-only">Cari posisi atau jurusan</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari posisi, jurusan, atau kata kunci..."
                    class="form-input"
                >
            </div>

            <div>
                <label for="filter-unit" class="sr-only">Unit kerja</label>
                <select id="filter-unit" name="unit" class="form-input">
                    <option value="">Semua unit kerja</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->code }}" @selected($selectedUnit === $unit->code)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-status" class="sr-only">Status pendaftaran</label>
                <select id="filter-status" name="status" class="form-input">
                    <option value="all" @selected($selectedStatus === 'all')>Semua status</option>
                    <option value="open" @selected($selectedStatus === 'open')>Pendaftaran dibuka</option>
                    <option value="closed" @selected($selectedStatus === 'closed')>Ditutup</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <x-button type="submit" variant="primary" class="flex-1 lg:flex-none">Terapkan</x-button>
                @if ($hasActiveFilter)
                    <x-button :href="route('vacancies.index')">Reset</x-button>
                @endif
            </div>
        </form>
    </div>
</section>

{{-- Daftar kartu posisi --}}
<div class="mx-auto max-w-content px-5 py-8 sm:px-6 lg:px-8 lg:py-10">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 text-sm text-muted">
        <p>
            @if ($vacancies->total() > 0)
                Menampilkan <strong class="font-semibold tabular-nums text-ink">{{ number_format($vacancies->firstItem(), 0, ',', '.') }}–{{ number_format($vacancies->lastItem(), 0, ',', '.') }}</strong>
                dari <strong class="font-semibold tabular-nums text-ink">{{ number_format($vacancies->total(), 0, ',', '.') }}</strong> posisi
            @else
                Menampilkan <strong class="font-semibold text-ink">0</strong> posisi
            @endif
            @if ($hasActiveFilter)
                sesuai filter yang dipilih
            @endif
        </p>
        @if ($hasActiveFilter)
            <a href="{{ route('vacancies.index') }}" class="font-medium text-primary hover:underline underline-offset-4">Tampilkan semua posisi</a>
        @endif
    </div>

    @if ($vacancies->isNotEmpty())
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($vacancies as $v)
                @php
                    $statusLabel = $v->isUpcoming() ? 'Segera dibuka' : ($v->isClosed() ? 'Ditutup' : 'Dibuka');
                    $statusVariant = $v->isUpcoming() ? 'default' : ($v->isClosed() ? 'neutral' : 'green');
                @endphp
                <article class="card flex flex-col justify-between gap-5 p-5 transition-colors hover:border-ink/20">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface text-ink/75 ring-1 ring-inset ring-line">
                                    <x-icon :name="$v->iconName()" :size="18" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-semibold leading-tight text-ink">{{ $v->orgUnit->name }}</p>
                                    <p class="mt-0.5 truncate text-xs text-muted">PT INKA (Persero) · {{ $v->position->code }}</p>
                                </div>
                            </div>
                            <x-tag :variant="$statusVariant">{{ $statusLabel }}</x-tag>
                        </div>

                        <h2 class="mt-4 text-[17px] font-semibold leading-snug text-ink">
                            <a href="{{ route('vacancies.show', $v->slug) }}" class="transition-colors hover:text-primary">{{ $v->position->title }}</a>
                        </h2>

                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-muted">{{ $v->description }}</p>

                        @if ($v->requirements->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($v->requirements->take(3) as $requirement)
                                    <span class="rounded-md bg-surface px-2 py-0.5 text-xs text-muted">{{ \Illuminate\Support\Str::limit($requirement->description, 44) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-line/80 pt-3.5">
                        <div class="min-w-0 text-xs text-muted">
                            <span>Kuota <strong class="font-semibold text-ink">{{ $v->quota }} peserta</strong></span>
                            <span class="mx-1.5" aria-hidden="true">·</span>
                            <span class="tabular-nums">Tutup {{ $v->period->closes_at->locale('id')->translatedFormat('d M Y') }}</span>
                        </div>
                        <x-button :href="route('vacancies.show', $v->slug)" size="sm" class="shrink-0">Lihat detail</x-button>
                    </div>
                </article>
            @endforeach
        </div>
        @if ($vacancies->hasPages())
            <div class="mt-7">{{ $vacancies->withQueryString()->links() }}</div>
        @endif
    @else
        <div class="card p-8 text-center">
            <h2 class="text-lg font-semibold text-ink">Belum ada posisi yang sesuai.</h2>
            <p class="mt-1.5 text-sm text-muted">
                @if ($hasActiveFilter)
                    Coba ubah kata kunci pencarian atau pilih unit kerja lain.
                @else
                    Belum ada posisi magang yang diterbitkan untuk periode saat ini.
                @endif
            </p>
            @if ($hasActiveFilter)
                <div class="mt-5">
                    <x-button :href="route('vacancies.index')" size="sm">Reset filter</x-button>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
