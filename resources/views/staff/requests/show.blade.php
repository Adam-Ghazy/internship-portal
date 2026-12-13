@extends('layouts.app')

@php
    $publishedVacancy = $item->vacancies->first();
    $statusLabel = match (true) {
        $item->status === 'fulfilled' && $publishedVacancy && $publishedVacancy->status !== 'published' => 'Lowongan ditutup',
        default => $statusLabels[$item->status] ?? $item->status,
    };
    $badgeVariant = match (true) {
        $item->status === 'fulfilled' && (! $publishedVacancy || $publishedVacancy->status === 'published') => 'green',
        $item->status === 'submitted' => 'warning',
        $item->status === 'processing' => 'info',
        default => 'neutral',
    };
    $criteriaLines = collect(preg_split('/[;\r\n]+/', (string) $item->criteria) ?: [])
        ->map(static fn (string $part): string => trim(ltrim(trim($part), '-•')))
        ->filter(static fn (string $part): bool => $part !== '')
        ->values();
@endphp

@section('back')
    <a href="{{ route('staff.requests.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke permintaan magang
    </a>
@endsection

@section('title', $item->position?->title ?? 'Detail permintaan magang')

@section('subtitle')
    {{ $item->orgUnit?->name ?? 'Unit tidak tersedia' }} · {{ $item->period?->title ?? 'Periode tidak tersedia' }} · Kebutuhan {{ $item->requested_count }} peserta
@endsection

@section('actions')
    @if ($isAdmin && in_array($item->status, ['submitted', 'processing'], true))
        <form method="POST" action="{{ route('staff.requests.publish', $item->id) }}">
            @csrf
            <x-button type="submit" variant="primary" size="sm">Terbitkan lowongan</x-button>
        </form>
        @if ($item->status === 'submitted')
            <form method="POST" action="{{ route('staff.requests.process', $item->id) }}">
                @csrf
                <x-button type="submit" size="sm">Tandai diproses</x-button>
            </form>
        @endif
        <form method="POST" action="{{ route('staff.requests.cancel', $item->id) }}" onsubmit="return confirm('Tolak permintaan magang ini?');">
            @csrf
            <x-button type="submit" variant="danger" size="sm">Tolak</x-button>
        </form>
    @elseif ($isAdmin && $item->status === 'fulfilled' && $publishedVacancy)
        @if ($publishedVacancy->status === 'published')
            <x-button :href="route('vacancies.show', $publishedVacancy->slug)" size="sm">Lihat lowongan</x-button>
        @endif
        <x-button :href="route('staff.vacancies.edit', $publishedVacancy->id)" variant="primary" size="sm">Kelola lowongan</x-button>
    @elseif ($isAdmin && $item->status === 'cancelled')
        <form method="POST" action="{{ route('staff.requests.reopen', $item->id) }}">
            @csrf
            <x-button type="submit" size="sm">Buka kembali</x-button>
        </form>
    @elseif ($canRequest && $item->status === 'submitted')
        <form method="POST" action="{{ route('staff.requests.cancel', $item->id) }}" onsubmit="return confirm('Batalkan permintaan magang ini?');">
            @csrf
            <x-button type="submit" variant="danger" size="sm">Batalkan permintaan</x-button>
        </form>
    @elseif ($canRequest && $item->status === 'fulfilled' && $publishedVacancy)
        @if ($publishedVacancy->status === 'published')
            <x-button :href="route('vacancies.show', $publishedVacancy->slug)" size="sm">Lihat lowongan</x-button>
        @endif
        <x-button :href="route('staff.index', ['q' => $item->position?->title])" size="sm">Lihat pelamar</x-button>
    @endif
@endsection

@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    <div class="grid items-start gap-6 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-8">
            <section class="card p-5 sm:p-6">
                <h2 class="text-[15px] font-semibold text-ink">Kriteria peserta</h2>
                @if ($criteriaLines->count() > 1)
                    <ul class="mt-3.5 space-y-2 text-sm leading-6 text-ink/90">
                        @foreach ($criteriaLines as $line)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary/70"></span>
                                <span class="break-words">{{ $line }}</span>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($item->criteria)
                    <p class="mt-3 break-words whitespace-pre-line text-sm leading-6 text-ink/90">{{ $item->criteria }}</p>
                @else
                    <p class="mt-3 text-sm text-muted">Belum ada kriteria peserta yang dicatat.</p>
                @endif
            </section>

            <section class="card p-5 sm:p-6">
                <h2 class="text-[15px] font-semibold text-ink">Lingkup tugas</h2>
                @if ($item->duties)
                    <p class="mt-3 break-words whitespace-pre-line text-sm leading-6 text-ink/90">{{ $item->duties }}</p>
                @else
                    <p class="mt-3 text-sm text-muted">Belum ada deskripsi lingkup tugas.</p>
                @endif
            </section>

            @if ($publishedVacancy)
                <section class="card p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-[15px] font-semibold text-ink">Lowongan terkait</h2>
                        <x-tag :variant="$publishedVacancy->status === 'published' ? 'green' : 'neutral'">
                            {{ $publishedVacancy->status === 'published' ? 'Tayang di katalog publik' : 'Ditutup' }}
                        </x-tag>
                    </div>
                    <dl class="mt-3.5 grid gap-3 border-t border-line pt-3.5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-muted">Kuota lowongan</dt>
                            <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $publishedVacancy->quota }} peserta</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted">URL publik</dt>
                            <dd class="mt-0.5 break-all font-mono text-xs text-ink/85">/posisi/{{ $publishedVacancy->slug }}</dd>
                        </div>
                    </dl>
                </section>
            @endif
        </div>

        <aside class="card p-5 lg:sticky lg:top-20 lg:col-span-4">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-line">
                <h2 class="text-sm font-semibold text-ink">Informasi permintaan</h2>
                <x-tag :variant="$badgeVariant">{{ $statusLabel }}</x-tag>
            </div>
            <dl class="divide-y divide-line/80 text-sm">
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Posisi</dt>
                    <dd class="mt-0.5 font-medium text-ink">
                        {{ $item->position?->title ?? 'Posisi tidak tersedia' }}
                        @if ($item->position?->code)
                            <span class="text-xs font-normal text-muted">({{ $item->position->code }})</span>
                        @endif
                    </dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Unit kerja</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $item->orgUnit?->name ?? 'Unit tidak tersedia' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Periode rekrutmen</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $item->period?->title ?? 'Periode tidak tersedia' }}</dd>
                    @if ($item->period)
                        <dd class="mt-0.5 text-xs tabular-nums text-muted">
                            {{ $item->period->opens_at->locale('id')->translatedFormat('d M Y') }} – {{ $item->period->closes_at->locale('id')->translatedFormat('d M Y') }}
                        </dd>
                    @endif
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Jumlah kebutuhan</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $item->requested_count }} peserta</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Pemohon</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $item->requester?->name ?? 'Pemohon tidak tersedia' }}</dd>
                </div>
                @if ($item->created_at)
                    <div class="pt-2.5">
                        <dt class="text-xs text-muted">Tanggal pengajuan</dt>
                        <dd class="mt-0.5 tabular-nums text-ink">{{ $item->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                @endif
            </dl>
        </aside>
    </div>
</div>
@endsection
