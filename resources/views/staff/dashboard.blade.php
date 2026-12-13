@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $unitScopeLabel = $isAdmin
        ? 'Seluruh unit organisasi'
        : ($assignments->pluck('orgUnit.name')->filter()->unique()->implode(', ') ?: 'Unit penugasan aktif');
    $pendingTotal = (int) $counts->sum();
    $outcomeLabels = [
        'recommended' => 'Direkomendasikan',
        'not_recommended' => 'Tidak direkomendasikan',
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
    ];
@endphp

@section('subtitle')
    {{ $unitScopeLabel }}@if ($activePeriod) · {{ $activePeriod->title }}@endif
@endsection

@section('actions')
    @if ($isAdmin)
        <x-button :href="route('staff.vacancies.index')">
            <x-icon name="briefcase" :size="15" />
            Lowongan magang
        </x-button>
        <x-button :href="route('staff.requests.index')">
            <x-icon name="clipboard" :size="15" />
            Permintaan magang{{ $pendingRequestsCount > 0 ? ' (' . $pendingRequestsCount . ')' : '' }}
        </x-button>
    @elseif ($isManager)
        <x-button :href="route('staff.requests.create')">
            <x-icon name="clipboard" :size="15" />
            Ajukan magang baru
        </x-button>
    @endif
    <x-button :href="route('staff.index')" variant="primary">
        {{ $isAdmin ? 'Buka antrean lamaran' : ($isSmOnly ? 'Buka approval rekomendasi' : 'Buka tugas penilaian') }}
    </x-button>
@endsection

@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    {{-- Baris KPI utama --}}
    <section aria-label="Ringkasan metrik" class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        @if ($isAdmin)
            @php
                $submittedCount = (int) ($counts['submitted'] ?? 0);
                $decidedCount = (int) ($counts['decided'] ?? 0);
            @endphp
            <a href="{{ route('staff.index', ['stage' => 'submitted']) }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted group-hover:text-ink">Menunggu penyaringan</span>
                    <x-icon name="inbox" :size="15" class="{{ $submittedCount > 0 ? 'text-primary' : 'text-muted/70' }}" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($submittedCount, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">Perlu penugasan peninjau</p>
            </a>

            <a href="{{ route('staff.index', ['stage' => 'decided']) }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted group-hover:text-ink">Siap diumumkan</span>
                    <x-icon name="check-circle" :size="15" class="{{ $decidedCount > 0 ? 'text-primary' : 'text-muted/70' }}" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($decidedCount, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">Menunggu publikasi hasil</p>
            </a>

            <a href="{{ route('staff.requests.index', ['status' => 'submitted']) }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted group-hover:text-ink">Permintaan magang</span>
                    <x-icon name="clipboard" :size="15" class="{{ $pendingRequestsCount > 0 ? 'text-primary' : 'text-muted/70' }}" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($pendingRequestsCount, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">Menunggu SDM · {{ $inReviewCount }} sedang dinilai unit</p>
            </a>

            <a href="{{ route('staff.vacancies.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted group-hover:text-ink">Kuota &amp; lowongan</span>
                    <x-icon name="briefcase" :size="15" class="text-muted/70" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">
                    {{ number_format($totalAccepted, 0, ',', '.') }}<span class="text-base font-medium text-muted">/{{ number_format($totalQuota, 0, ',', '.') }}</span>
                </p>
                <p class="mt-1 text-xs text-muted">{{ number_format($openVacanciesCount, 0, ',', '.') }} posisi dibuka · {{ number_format($activeStaffCount, 0, ',', '.') }} staf aktif</p>
            </a>
        @else
            <a href="{{ route('staff.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted group-hover:text-ink">{{ $isSmOnly ? 'Menunggu approval' : 'Menunggu penilaian' }}</span>
                    <x-icon name="inbox" :size="15" class="{{ $pendingTotal > 0 ? 'text-primary' : 'text-muted/70' }}" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($pendingTotal, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">{{ implode(' · ', $stageLabels) ?: 'Tugas aktif' }}</p>
            </a>

            <div class="card flex flex-col justify-between p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted">{{ $isSmOnly ? 'Selesai diputuskan' : 'Selesai dinilai' }}</span>
                    <x-icon name="check-circle" :size="15" class="text-success" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($completedReviewsCount, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-muted">{{ $isSmOnly ? 'Total approval selesai' : 'Total rekomendasi dikirim' }}</p>
            </div>

            @if ($isManager)
                <a href="{{ route('staff.requests.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-muted group-hover:text-ink">Permintaan magang</span>
                        <x-icon name="clipboard" :size="15" class="text-muted/70" />
                    </div>
                    <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($pendingRequestsCount, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-muted">Pengajuan aktif ke SDM</p>
                </a>
            @else
                <a href="{{ route('staff.vacancies.index') }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-muted group-hover:text-ink">Lowongan unit</span>
                        <x-icon name="briefcase" :size="15" class="text-muted/70" />
                    </div>
                    <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($totalVacanciesCount, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-muted">{{ number_format($totalApplicants, 0, ',', '.') }} pelamar masuk</p>
                </a>
            @endif

            <div class="card flex flex-col justify-between p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted">Kuota unit terisi</span>
                    <x-icon name="users" :size="15" class="text-muted/70" />
                </div>
                <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">
                    {{ number_format($totalAccepted, 0, ',', '.') }}<span class="text-base font-medium text-muted">/{{ number_format($totalQuota, 0, ',', '.') }}</span>
                </p>
                <p class="mt-1 text-xs text-muted">{{ number_format($totalVacanciesCount, 0, ',', '.') }} posisi · {{ number_format($totalApplicants, 0, ',', '.') }} pelamar</p>
            </div>
        @endif
    </section>

    {{-- Grid operasional 2 kolom --}}
    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)]">
        {{-- Kolom kiri: Antrean tindakan + Riwayat --}}
        <div class="space-y-5">
            <section aria-labelledby="queue-heading" class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <h2 id="queue-heading" class="text-[15px] font-semibold text-ink">Perlu ditindaklanjuti</h2>
                        <span class="rounded-md bg-surface px-2 py-0.5 text-xs font-semibold tabular-nums text-muted">{{ number_format($pendingTotal, 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('staff.index') }}" class="inline-flex items-center gap-1 text-[13px] font-medium text-primary hover:underline underline-offset-4">
                        Lihat semua
                        <x-icon name="arrow-right" :size="14" />
                    </a>
                </div>

                @if ($pendingApplications->isEmpty())
                    <div class="flex items-center gap-3.5 px-5 py-6">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-success-soft text-success">
                            <x-icon name="check-circle" :size="18" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-ink">Belum ada peserta yang menunggu</p>
                            <p class="mt-0.5 text-[13px] text-muted">
                                {{ $isAdmin ? 'Lamaran baru atau keputusan siap diumumkan akan muncul otomatis di sini.' : 'Peserta yang masuk ke giliran penilaian Anda akan tampil di sini.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="divide-y divide-line">
                        @foreach ($pendingApplications as $application)
                            @php
                                $snapshotProfile = $application->currentSubmission?->profile_snapshot;
                                $candidateName = data_get($snapshotProfile, 'name') ?: ($application->applicant?->name ?? 'Nama tidak tersedia');
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-surface/50">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-avatar :name="$candidateName" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $candidateName }}</p>
                                        <p class="mt-0.5 truncate text-xs text-muted">
                                            {{ $application->vacancy?->position?->title ?? 'Posisi tidak tersedia' }}
                                            @if ($application->vacancy?->orgUnit?->name)
                                                · {{ $application->vacancy->orgUnit->name }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    @include('staff._stage')
                                    @php
                                        $dashActionLabel = $isAdmin
                                            ? ($application->stage === 'decided' ? 'Publikasikan' : 'Saring')
                                            : ($isSmOnly ? 'Beri approval' : 'Nilai');
                                    @endphp
                                    <x-button :href="route('staff.show', $application)" variant="primary" size="sm">{{ $dashActionLabel }}</x-button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Riwayat penilaian (Manager/SM) atau Aktivitas seleksi (Admin) --}}
            <section aria-labelledby="history-heading" class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                    <h2 id="history-heading" class="text-[15px] font-semibold text-ink">
                        {{ $isAdmin ? 'Aktivitas seleksi terbaru' : 'Riwayat penilaian Anda' }}
                    </h2>
                    @if ($isAdmin)
                        <a href="{{ route('staff.users.index') }}" class="text-xs font-medium text-primary hover:underline underline-offset-4">Kelola staf</a>
                    @endif
                </div>

                @if ($isAdmin)
                    @if ($recentEvents->isEmpty())
                        <p class="px-5 py-5 text-sm text-muted">Belum ada aktivitas seleksi yang tercatat.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($recentEvents as $event)
                                <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm transition-colors hover:bg-surface/40">
                                    <div class="min-w-0">
                                        <a href="{{ route('staff.show', $event->application_id) }}" class="font-medium text-ink transition-colors hover:text-primary hover:underline underline-offset-4">
                                            {{ match ($event->event_type) {
                                                'application.submitted' => 'Lamaran dikirim',
                                                'review.assigned' => 'Lolos admin & diteruskan ke Manager',
                                                'revision.requested' => 'Diminta revisi oleh SDM',
                                                'review.completed' => 'Penilaian / approval disimpan',
                                                'decision.published' => 'Keputusan dipublikasikan',
                                                'application.withdrawn' => 'Lamaran ditarik',
                                                'staff.note' => 'Catatan internal ditambahkan',
                                                default => $event->event_type,
                                            } }}
                                        </a>
                                        <p class="mt-0.5 truncate text-xs text-muted">
                                            {{ $event->position_title }} · {{ $event->actor_name ?? 'Sistem' }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 text-xs tabular-nums text-muted">
                                        {{ \Illuminate\Support\Carbon::parse($event->occurred_at)->locale('id')->translatedFormat('d M, H:i') }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    @if ($recentReviews->isEmpty())
                        <p class="px-5 py-5 text-sm text-muted">Belum ada penilaian yang Anda selesaikan.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($recentReviews as $review)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm transition-colors hover:bg-surface/40">
                                    <div class="min-w-0">
                                        <a href="{{ route('staff.show', $review->application_id) }}" class="font-medium text-ink transition-colors hover:text-primary hover:underline underline-offset-4">
                                            {{ $review->candidate_name }}
                                        </a>
                                        <p class="mt-0.5 truncate text-xs text-muted">{{ $review->position_title }}</p>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <x-tag :variant="in_array($review->outcome, ['recommended', 'accepted'], true) ? 'green' : 'neutral'">
                                            {{ $outcomeLabels[$review->outcome] ?? $review->outcome }}
                                        </x-tag>
                                        @if ($review->acted_at)
                                            <span class="text-xs tabular-nums text-muted">
                                                {{ \Illuminate\Support\Carbon::parse($review->acted_at)->locale('id')->translatedFormat('d M') }}
                                            </span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>
        </div>

        {{-- Kolom kanan: Lowongan & kuota aktif + Jadwal periode --}}
        <aside class="space-y-5">
            <section aria-labelledby="vacancies-heading" class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <h2 id="vacancies-heading" class="text-[15px] font-semibold text-ink">
                            {{ $isAdmin ? 'Lowongan tayang' : 'Lowongan unit' }}
                        </h2>
                        <span class="rounded-md bg-surface px-2 py-0.5 text-xs font-semibold tabular-nums text-muted">{{ number_format($totalVacanciesCount, 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('staff.vacancies.index') }}" class="text-xs font-medium text-primary hover:underline underline-offset-4">
                        {{ $isAdmin ? 'Kelola lowongan' : 'Lihat semua' }}
                    </a>
                </div>

                @if ($vacancies->isEmpty())
                    <p class="px-5 py-5 text-sm text-muted">Belum ada lowongan aktif pada cakupan unit Anda.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($vacancies as $vacancy)
                            @php
                                $accepted = (int) $vacancy->accepted_count;
                                $quota = max(1, (int) $vacancy->quota);
                                $pct = min(100, (int) round(($accepted / $quota) * 100));
                                $closesAt = \Illuminate\Support\Carbon::parse($vacancy->closes_at)->locale('id')->translatedFormat('d M Y');
                            @endphp
                            <li class="px-5 py-3.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ $isAdmin ? route('staff.vacancies.edit', $vacancy->id) : route('vacancies.show', $vacancy->slug) }}" class="block truncate text-sm font-medium text-ink transition-colors hover:text-primary hover:underline underline-offset-4">
                                            {{ $vacancy->position_title }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-muted">
                                            @if ($isAdmin){{ $vacancy->unit_name }} · @endif
                                            {{ number_format((int) $vacancy->applicants_count, 0, ',', '.') }} pelamar · Tutup {{ $closesAt }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 text-xs font-semibold tabular-nums text-ink">{{ $accepted }}/{{ $vacancy->quota }}</span>
                                </div>
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-surface" role="progressbar" aria-valuenow="{{ $accepted }}" aria-valuemin="0" aria-valuemax="{{ $vacancy->quota }}" aria-label="Kuota {{ $vacancy->position_title }}">
                                    <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $pct }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if ($totalVacanciesCount > $vacancies->count())
                        <div class="border-t border-line px-5 py-3 text-center">
                            <a href="{{ route('staff.vacancies.index') }}" class="text-xs font-semibold text-primary hover:underline underline-offset-4">
                                Lihat semua {{ number_format($totalVacanciesCount, 0, ',', '.') }} lowongan →
                            </a>
                        </div>
                    @endif
                @endif
            </section>

            @if ($activePeriod)
                @php
                    $opensAt = \Illuminate\Support\Carbon::parse($activePeriod->opens_at)->locale('id');
                    $closesAt = \Illuminate\Support\Carbon::parse($activePeriod->closes_at)->locale('id');
                    $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($closesAt->copy()->startOfDay(), false));
                @endphp
                <section aria-labelledby="period-heading" class="card p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="period-heading" class="text-sm font-semibold text-ink">Periode pendaftaran</h2>
                        <x-tag :variant="$daysLeft > 0 ? 'green' : 'neutral'">
                            {{ $daysLeft > 0 ? 'Sisa ' . $daysLeft . ' hari' : 'Ditutup' }}
                        </x-tag>
                    </div>
                    <p class="mt-2 text-sm font-medium text-ink">{{ $activePeriod->title }}</p>
                    <dl class="mt-3 grid grid-cols-2 gap-3 border-t border-line pt-3 text-xs">
                        <div>
                            <dt class="text-muted">Dibuka</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $opensAt->translatedFormat('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Ditutup</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $closesAt->translatedFormat('d M Y') }}</dd>
                        </div>
                    </dl>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
