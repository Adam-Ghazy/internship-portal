@extends('layouts.public')

@section('title', 'Posisi magang')

@section('content')
{{-- Hero publik: editorial industri yang tenang dan proporsional --}}
<section aria-label="Program magang" class="border-b border-line bg-paper">
    <div class="mx-auto max-w-content px-5 py-9 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
        <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-5">
                <p class="flex items-center gap-2.5 text-[11px] font-semibold uppercase tracking-[0.09em] text-primary">
                    <span class="h-[1.5px] w-5 bg-primary" aria-hidden="true"></span>
                    Program Magang PT INKA (Persero)
                </p>

                <h1 class="mt-3.5 text-[clamp(28px,2.7vw,38px)] font-semibold leading-[1.15] tracking-[-0.02em] text-ink">
                    Magang langsung di industri perkeretaapian Indonesia.
                </h1>

                <p class="mt-4 max-w-md text-[15px] leading-relaxed text-muted">
                    Terlibat dalam perancangan sarana, rekayasa, teknologi informasi, dan operasional
                    bersama tim PT INKA (Persero) di Madiun.
                </p>

                <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                    <x-button href="#posisi" variant="primary" size="lg" class="w-full sm:w-auto">
                        Lihat posisi dibuka
                        <x-icon name="arrow-right" :size="16" />
                    </x-button>
                    @auth('web')
                        <x-button :href="auth('web')->user()->isStaff() ? route('staff.dashboard') : route('dashboard')" size="lg" class="w-full sm:w-auto">
                            Buka dashboard
                        </x-button>
                    @else
                        <x-button :href="route('register')" size="lg" class="w-full sm:w-auto">
                            Daftar akun pelamar
                        </x-button>
                    @endauth
                </div>

                <dl class="mt-8 grid grid-cols-3 gap-4 border-t border-line pt-5">
                    <div>
                        <dt class="text-xs text-muted">Dibuka</dt>
                        <dd class="mt-1 text-base font-semibold tabular-nums text-ink">{{ number_format($openVacanciesCount, 0, ',', '.') }} posisi</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Kuota aktif</dt>
                        <dd class="mt-1 text-base font-semibold tabular-nums text-ink">{{ number_format($totalQuota, 0, ',', '.') }} peserta</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Unit membuka</dt>
                        <dd class="mt-1 text-base font-semibold tabular-nums text-ink">{{ number_format($activeUnitsCount, 0, ',', '.') }} unit</dd>
                    </div>
                </dl>
            </div>

            <figure class="lg:col-span-7">
                <div class="overflow-hidden rounded-card border border-line bg-surface">
                    <img
                        src="{{ asset('images/hero-inka-train.svg') }}"
                        alt="Ilustrasi teknis sarana kereta penumpang modern PT INKA (Persero) di jalur uji Madiun"
                        width="960"
                        height="560"
                        class="block h-auto w-full"
                        decoding="async"
                    >
                </div>
                <figcaption class="mt-2.5 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-xs text-muted">
                    <span>Sarana kereta penumpang modern · Unit Pengujian Madiun</span>
                    <span class="font-medium tabular-nums text-ink/70">Lebar sepur 1067 mm</span>
                </figcaption>
            </figure>
        </div>
    </div>
</section>

{{-- Katalog posisi --}}
<div id="posisi" class="mx-auto max-w-content px-5 py-10 sm:px-6 lg:px-8 lg:py-12">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-ink sm:text-2xl">Posisi yang dibuka</h2>
            <p class="mt-1 text-sm text-muted">
                @if ($totalPublishedCount > $vacancies->count())
                    Menampilkan {{ $vacancies->count() }} dari {{ number_format($totalPublishedCount, 0, ',', '.') }} posisi terbaru · lihat periode pendaftaran pada setiap posisi
                @else
                    {{ number_format($totalPublishedCount, 0, ',', '.') }} posisi · lihat periode pendaftaran pada setiap posisi
                @endif
            </p>
        </div>
        <a href="{{ route('vacancies.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-primary transition-colors hover:text-primary-hover hover:underline underline-offset-4">
            {{ $totalPublishedCount > $vacancies->count() ? 'Lihat semua ' . number_format($totalPublishedCount, 0, ',', '.') . ' posisi' : 'Cari & filter semua posisi' }}
            <x-icon name="arrow-right" :size="15" />
        </a>
    </div>

    @if (count($vacancies))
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

                        <h3 class="mt-4 text-[17px] font-semibold leading-snug text-ink">
                            <a href="{{ route('vacancies.show', $v->slug) }}" class="transition-colors hover:text-primary">{{ $v->position->title }}</a>
                        </h3>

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
                        <x-button :href="route('vacancies.show', $v->slug)" size="sm" class="shrink-0">Lihat posisi</x-button>
                    </div>
                </article>
            @endforeach
        </div>
        @if ($totalPublishedCount > $vacancies->count())
            <div class="mt-7 text-center">
                <x-button :href="route('vacancies.index')">
                    Lihat semua {{ number_format($totalPublishedCount, 0, ',', '.') }} posisi magang
                    <x-icon name="arrow-right" :size="15" />
                </x-button>
            </div>
        @endif
    @else
        <div class="card p-8 text-center">
            <h2 class="text-lg font-semibold text-ink">Belum ada posisi yang sesuai.</h2>
            <p class="mt-1.5 text-sm text-muted">Coba bidang lain atau lihat kembali periode berikutnya.</p>
        </div>
    @endif
</div>
@endsection
