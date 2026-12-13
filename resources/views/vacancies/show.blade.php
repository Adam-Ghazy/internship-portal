@extends('layouts.public')

@section('title', $vacancy->position->title)

@section('content')
@php
    $requiredDocuments = $vacancy->documentRequirements->where('required', true);
    $positionIcon = $vacancy->iconName();
    $authUser = auth('web')->user();
    $isStaffUser = $authUser?->isStaff() ?? false;
    $existingProgress = $existingApplication ? \App\Http\Controllers\ApplyController::progressFor($existingApplication) : null;
@endphp
<div class="mx-auto max-w-content px-5 py-8 sm:px-6 lg:px-8 lg:py-10">
    <nav aria-label="Navigasi kembali">
        <a href="{{ route('vacancies.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
            <x-icon name="arrow-left" :size="15" />
            Kembali ke katalog posisi
        </a>
    </nav>

    <div class="mt-5 grid items-start gap-6 lg:grid-cols-12">
        <article class="card min-w-0 p-5 sm:p-7 lg:col-span-8">
            <header class="border-b border-line pb-6">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface text-ink/75 ring-1 ring-inset ring-line">
                        <x-icon :name="$positionIcon" :size="18" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[13px] font-semibold text-ink">{{ $vacancy->orgUnit->name }}</p>
                        <p class="text-xs text-muted">PT INKA (Persero) · Kode {{ $vacancy->position->code }}</p>
                    </div>
                </div>

                <h1 class="mt-4 text-2xl font-semibold tracking-tight text-ink sm:text-[26px]">{{ $vacancy->position->title }}</h1>
            </header>

            <section class="pt-6" aria-labelledby="description-heading">
                <h2 id="description-heading" class="text-[15px] font-semibold text-ink">Tentang posisi</h2>
                <p class="mt-2.5 max-w-[65ch] whitespace-pre-line text-sm leading-6 text-ink/85">{{ $vacancy->description }}</p>
            </section>

            <section class="mt-7 border-t border-line pt-6" aria-labelledby="requirements-heading">
                <h2 id="requirements-heading" class="text-[15px] font-semibold text-ink">Persyaratan</h2>
                @if ($vacancy->requirements->isNotEmpty())
                    <ul class="mt-3.5 grid gap-2.5 sm:grid-cols-2">
                        @foreach ($vacancy->requirements as $requirement)
                            @php
                                $isLongRequirement = mb_strlen((string) $requirement->description) > 65
                                    || str_contains((string) $requirement->description, "\n");
                            @endphp
                            <li @class([
                                'rounded-lg border border-line/80 bg-surface/65 px-3.5 py-3',
                                'sm:col-span-2' => $isLongRequirement,
                            ])>
                                <p class="text-xs font-medium text-muted">{{ $requirement->label }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm font-medium leading-6 text-ink">{{ $requirement->description }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2.5 text-sm text-muted">Belum ada persyaratan tambahan.</p>
                @endif
            </section>

            <section class="mt-7 border-t border-line pt-6" aria-labelledby="documents-heading">
                <h2 id="documents-heading" class="text-[15px] font-semibold text-ink">Dokumen wajib</h2>
                @if ($requiredDocuments->isNotEmpty())
                    <p class="mt-1 text-sm text-muted">Siapkan dokumen berikut dalam format PDF sebelum mengirimkan lamaran.</p>
                    <ul class="mt-3.5 grid gap-2 sm:grid-cols-2">
                        @foreach ($requiredDocuments as $requirement)
                            <li class="flex items-center gap-2.5 rounded-lg border border-line/80 bg-surface/50 px-3.5 py-2.5 text-sm font-medium text-ink">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-paper text-muted ring-1 ring-inset ring-line">
                                    <x-icon name="file-text" :size="14" />
                                </span>
                                <span class="min-w-0">{{ $requirement->documentType->label }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2.5 text-sm text-muted">Tidak ada dokumen wajib untuk posisi ini.</p>
                @endif
            </section>
        </article>

        <aside aria-label="Informasi pendaftaran" class="card p-5 lg:sticky lg:top-20 lg:col-span-4">
            <div class="flex items-center justify-between gap-3 border-b border-line pb-4">
                <span class="text-sm font-semibold text-ink">Ringkasan pendaftaran</span>
                @php
                    $showStatusLabel = $vacancy->isUpcoming() ? 'Segera dibuka' : ($vacancy->isClosed() ? 'Ditutup' : 'Pendaftaran dibuka');
                    $showStatusVariant = $vacancy->isUpcoming() ? 'default' : ($vacancy->isClosed() ? 'neutral' : 'green');
                @endphp
                <x-tag :variant="$showStatusVariant">{{ $showStatusLabel }}</x-tag>
            </div>

            <dl class="mt-1 divide-y divide-line/75 text-sm">
                <div class="py-3">
                    <dt class="text-xs text-muted">Program</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $vacancy->program->name }}</dd>
                </div>
                <div class="py-3">
                    <dt class="text-xs text-muted">Periode</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $vacancy->period->title }}</dd>
                </div>
                <div class="grid grid-cols-2 gap-3 py-3">
                    <div>
                        <dt class="text-xs text-muted">Dibuka</dt>
                        <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $vacancy->period->opens_at->locale('id')->translatedFormat('d M Y') }}</dd>
                        <dd class="text-xs tabular-nums text-muted">{{ $vacancy->period->opens_at->format('H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Ditutup</dt>
                        <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $vacancy->period->closes_at->locale('id')->translatedFormat('d M Y') }}</dd>
                        <dd class="text-xs tabular-nums text-muted">{{ $vacancy->period->closes_at->format('H:i') }}</dd>
                    </div>
                </div>
                <div class="py-3">
                    <dt class="text-xs text-muted">Pelaksanaan magang</dt>
                    <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $vacancy->starts_on->locale('id')->translatedFormat('d M Y') }} – {{ $vacancy->ends_on->locale('id')->translatedFormat('d M Y') }}</dd>
                </div>
                <div class="pt-3">
                    <dt class="text-xs text-muted">Kuota</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $vacancy->quota }} peserta</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-line pt-4">
                @if ($isStaffUser)
                    <p class="rounded-lg bg-surface px-3.5 py-2.5 text-[13px] leading-5 text-muted">Anda masuk sebagai staf internal. Pengajuan lamaran hanya tersedia untuk akun pelamar.</p>
                    <x-button :href="route('staff.dashboard')" full class="mt-3">Buka dashboard staf</x-button>
                @elseif ($existingApplication && $existingProgress)
                    <div class="mb-3.5 rounded-lg border border-line bg-surface/70 p-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-muted">Status lamaran Anda</span>
                            <x-tag :variant="$existingProgress['badge_variant'] === 'green' ? 'green' : ($existingProgress['badge_variant'] === 'neutral' ? 'neutral' : 'default')">
                                {{ $existingProgress['badge_label'] }}
                            </x-tag>
                        </div>
                        <p class="mt-1.5 text-xs leading-5 text-muted">{{ $existingProgress['summary'] }}</p>
                    </div>
                    @if (in_array($existingApplication->stage, ['draft', 'needs_revision'], true) && ! $vacancy->isClosed() && ! $vacancy->isUpcoming())
                        <x-button :href="route('apply.create', $vacancy->slug)" variant="primary" full>
                            {{ $existingApplication->stage === 'needs_revision' ? 'Perbaiki & kirim ulang' : 'Lanjutkan draf lamaran' }}
                        </x-button>
                    @elseif ($existingApplication->stage !== 'draft')
                        <x-button :href="route('applications.show', $existingApplication->id)" full>Lihat detail lamaran</x-button>
                    @else
                        <x-button :href="route('applications.index')" full>Lihat lamaran saya</x-button>
                    @endif
                @elseif ($vacancy->isUpcoming())
                    <p class="rounded-lg bg-surface px-3.5 py-2.5 text-[13px] leading-5 text-muted">Pendaftaran dibuka mulai {{ $vacancy->period->opens_at->locale('id')->translatedFormat('d M Y, H:i') }}.</p>
                @elseif (! $vacancy->isClosed())
                    <x-button :href="route('apply.create', $vacancy->slug)" variant="primary" full>Lamar posisi ini</x-button>
                    <p class="mt-2.5 text-center text-xs leading-5 text-muted">Lamaran dikirim secara daring melalui akun Ruang Magang Anda.</p>
                @else
                    <p class="rounded-lg bg-surface px-3.5 py-2.5 text-[13px] leading-5 text-muted">Periode pendaftaran sudah berakhir. Silakan lihat posisi lain di katalog.</p>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
