@extends('layouts.app')

@section('title', 'Dashboard')

@section('subtitle')
    Kelola profil pelamar, lamar posisi magang, dan pantau progres tahapan lamaran Anda.
@endsection

@section('actions')
    <x-button :href="route('applicant.profile.edit')">
        <x-icon name="user" :size="15" />
        {{ $profileComplete ? 'Ubah profil' : 'Lengkapi profil' }}
    </x-button>
    <x-button :href="route('vacancies.index')" variant="primary">
        <x-icon name="briefcase" :size="15" />
        Cari lowongan
    </x-button>
@endsection

@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @if (session('status'))
        <div role="status" class="mb-5 flex items-start gap-2.5 rounded-card border border-success/25 bg-success-soft px-4 py-3 text-sm text-success">
            <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Baris KPI utama pelamar --}}
    <section aria-label="Ringkasan aktivitas pelamar" class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <a href="{{ route('applicant.profile.edit') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Status profil</span>
                <x-icon :name="$profileComplete ? 'check-circle' : 'user'" :size="15" class="{{ $profileComplete ? 'text-success' : 'text-primary' }}" />
            </div>
            <p class="mt-2.5 text-lg font-semibold leading-8 tracking-tight text-ink">
                {{ $profileComplete ? 'Siap melamar' : (($hasPhone ? 1 : 0) + ($hasEducation ? 1 : 0)) . '/2 Lengkap' }}
            </p>
            <p class="mt-1 text-xs text-muted">
                {{ $profileComplete ? 'Kontak & pendidikan tersimpan' : 'Lengkapi sebelum melamar' }}
            </p>
        </a>

        <a href="{{ route('applications.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Sedang diproses</span>
                <x-icon name="clock" :size="15" class="{{ $stats['in_progress'] > 0 ? 'text-primary' : 'text-muted/70' }}" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($stats['in_progress'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Menunggu berkas, Manager, atau SM</p>
        </a>

        <a href="{{ route('applications.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Perlu tindakan</span>
                <x-icon name="file-text" :size="15" class="{{ $stats['needs_action'] > 0 ? 'text-warning' : 'text-muted/70' }}" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($stats['needs_action'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Draf belum dikirim atau perlu revisi</p>
        </a>

        <a href="{{ route('applications.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Hasil diumumkan</span>
                <x-icon name="check-circle" :size="15" class="{{ $stats['announced'] > 0 ? 'text-success' : 'text-muted/70' }}" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($stats['announced'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Dari total {{ number_format($stats['total'], 0, ',', '.') }} lamaran</p>
        </a>
    </section>

    {{-- Pengingat melengkapi data sebelum melamar --}}
    @if (! $profileComplete)
        <section aria-labelledby="onboarding-heading" class="card mt-5 border-primary/25 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-tag>Langkah awal</x-tag>
                        <h2 id="onboarding-heading" class="text-[15px] font-semibold text-ink">Lengkapi data diri Anda sebelum melamar</h2>
                    </div>
                    <p class="mt-1.5 max-w-2xl text-sm leading-6 text-muted">
                        Isi {{ ! $hasPhone && ! $hasEducation ? 'nomor telepon aktif dan riwayat pendidikan' : (! $hasPhone ? 'nomor telepon aktif' : 'riwayat pendidikan') }}
                        terlebih dahulu agar data Anda langsung terisi otomatis saat memilih posisi magang.
                    </p>
                </div>
                <x-button :href="route('applicant.profile.edit')" variant="primary" size="sm">
                    Lengkapi profil sekarang
                    <x-icon name="arrow-right" :size="15" />
                </x-button>
            </div>
        </section>
    @endif

    {{-- Grid utama 2 kolom --}}
    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
        {{-- Kolom kiri: Pelacakan tahapan lamaran --}}
        <section aria-labelledby="apps-heading" class="space-y-3.5">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 id="apps-heading" class="text-base font-semibold text-ink">Progres lamaran saya</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Pantau sudah sampai tahap mana setiap lamaran magang Anda.</p>
                </div>
                @if ($applications->isNotEmpty())
                    <a href="{{ route('applications.index') }}" class="inline-flex shrink-0 items-center gap-1 text-[13px] font-medium text-primary hover:underline underline-offset-4">
                        Lihat semua
                        <x-icon name="arrow-right" :size="14" />
                    </a>
                @endif
            </div>

            @if ($applications->isEmpty())
                <div class="card p-6">
                    <h3 class="text-[15px] font-semibold text-ink">Belum ada lamaran yang diajukan</h3>
                    <p class="mt-1.5 max-w-prose text-sm leading-6 text-muted">
                        Setelah Anda melamar posisi magang, progres tahapan seleksi (mulai dari pemeriksaan berkas SDM, penilaian Manager, persetujuan Senior Manager, hingga pengumuman hasil) akan tampil langsung di sini.
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-2.5">
                        @if (! $profileComplete)
                            <x-button :href="route('applicant.profile.edit')" variant="primary" size="sm">Lengkapi profil dulu</x-button>
                            <x-button :href="route('vacancies.index')" size="sm">Lihat lowongan dibuka</x-button>
                        @else
                            <x-button :href="route('vacancies.index')" variant="primary" size="sm">Pilih posisi magang</x-button>
                        @endif
                    </div>
                </div>
            @else
                <div class="space-y-3.5">
                    @foreach ($applications as $application)
                        @include('applications._card', ['application' => $application])
                    @endforeach
                </div>
                @if ($stats['total'] > $applications->count())
                    <x-button :href="route('applications.index')" size="sm">Lihat semua {{ number_format($stats['total'], 0, ',', '.') }} lamaran</x-button>
                @endif
            @endif
        </section>

        {{-- Kolom kanan: Ringkasan profil + Lowongan dibuka + Alur seleksi --}}
        <aside class="space-y-5">
            {{-- Ringkasan profil & pendidikan --}}
            <section aria-labelledby="profile-summary-heading" class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                    <h2 id="profile-summary-heading" class="text-[15px] font-semibold text-ink">Profil &amp; pendidikan</h2>
                    <a href="{{ route('applicant.profile.edit') }}" class="text-xs font-medium text-primary hover:underline underline-offset-4">
                        {{ $profileComplete ? 'Ubah' : 'Lengkapi' }}
                    </a>
                </div>

                <div class="p-5">
                    <div class="flex items-center gap-3">
                        <x-avatar :name="$user->name" size="sm" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                        </div>
                    </div>

                    <dl class="mt-4 divide-y divide-line/80 border-t border-line pt-1 text-sm">
                        <div class="py-2.5">
                            <dt class="text-xs text-muted">Nomor telepon</dt>
                            <dd class="mt-0.5 text-[13px] font-medium {{ $hasPhone ? 'text-ink' : 'text-muted' }}">
                                {{ $hasPhone ? $profile->phone : 'Belum diisi' }}
                            </dd>
                        </div>
                        <div class="pt-2.5">
                            <dt class="text-xs text-muted">Pendidikan</dt>
                            @if ($educations->isNotEmpty())
                                <dd class="mt-1.5 space-y-2">
                                    @foreach ($educations->take(2) as $edu)
                                        <div class="rounded-lg bg-surface/75 px-3 py-2">
                                            <p class="text-[13px] font-medium text-ink">{{ $edu->education_level }} · {{ $edu->major }}</p>
                                            <p class="mt-0.5 text-xs text-muted">
                                                {{ $edu->institution_name }}
                                                @if ($edu->grade !== null && $edu->grade_scale !== null)
                                                    · Nilai {{ $edu->grade }}/{{ $edu->grade_scale }}
                                                @endif
                                            </p>
                                        </div>
                                    @endforeach
                                    @if ($educations->count() > 2)
                                        <p class="text-xs text-muted">+ {{ $educations->count() - 2 }} riwayat pendidikan lainnya</p>
                                    @endif
                                </dd>
                            @else
                                <dd class="mt-0.5 text-[13px] text-muted">Belum diisi</dd>
                            @endif
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Lowongan yang sedang dibuka --}}
            @if ($openVacancies->isNotEmpty())
                <section aria-labelledby="open-vacancies-heading" class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                        <h2 id="open-vacancies-heading" class="text-[15px] font-semibold text-ink">Lowongan dibuka</h2>
                        <a href="{{ route('vacancies.index') }}" class="text-xs font-medium text-primary hover:underline underline-offset-4">Semua posisi</a>
                    </div>

                    <ul class="divide-y divide-line">
                        @foreach ($openVacancies as $vacancy)
                            <li class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-surface/60">
                                <a href="{{ route('vacancies.show', $vacancy->slug) }}" class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-ink transition-colors hover:text-primary">{{ $vacancy->position->title }}</p>
                                    <p class="mt-0.5 truncate text-xs text-muted">
                                        {{ $vacancy->orgUnit->name }} · Kuota {{ $vacancy->quota }} · Tutup {{ $vacancy->period->closes_at->locale('id')->translatedFormat('d M Y') }}
                                    </p>
                                </a>
                                <x-button :href="route('vacancies.show', $vacancy->slug)" size="sm" class="shrink-0">Lihat</x-button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Ringkasan alur seleksi --}}
            <section aria-labelledby="after-heading" class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="after-heading" class="text-sm font-semibold text-ink">Alur seleksi magang</h2>
                    <a href="{{ route('selection-flow') }}" class="text-xs font-medium text-primary hover:underline underline-offset-4">Detail alur</a>
                </div>
                <ol class="mt-3.5 space-y-2.5 text-xs">
                    <li class="flex gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-surface font-semibold text-ink ring-1 ring-inset ring-line">1</span>
                        <span class="leading-5 text-muted"><strong class="font-medium text-ink">Pemeriksaan berkas:</strong> Tim SDM memverifikasi profil &amp; dokumen PDF.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-surface font-semibold text-ink ring-1 ring-inset ring-line">2</span>
                        <span class="leading-5 text-muted"><strong class="font-medium text-ink">Penilaian unit:</strong> Manager unit memberi rekomendasi, lalu Senior Manager menetapkan keputusan.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-surface font-semibold text-ink ring-1 ring-inset ring-line">3</span>
                        <span class="leading-5 text-muted"><strong class="font-medium text-ink">Pengumuman:</strong> Hasil resmi tampil langsung di akun Anda setelah dipublikasikan SDM.</span>
                    </li>
                </ol>
            </section>
        </aside>
    </div>
</div>
@endsection
