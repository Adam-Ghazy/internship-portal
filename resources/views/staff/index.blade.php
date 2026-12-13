@extends('layouts.app')

@section('title', $isAdmin ? 'Antrean lamaran' : ($isSmOnly ? 'Approval rekomendasi' : 'Tugas penilaian'))

@section('subtitle')
    @if ($isAdmin)
        Pantau seluruh lamaran masuk, saring berkas administrasi, minta revisi, atau publikasikan hasil seleksi.
    @elseif ($isSmOnly)
        Peserta yang telah dinilai dan direkomendasikan Manager untuk keputusan approval Senior Manager.
    @else
        Peserta lolos administrasi SDM yang menunggu penilaian Anda sebelum diteruskan untuk approval Senior Manager.
    @endif
@endsection

@section('content')
@php
    $roleLabels = [
        'admin' => 'Admin / HR',
        'manager' => 'Manager',
        'sm' => 'Senior Manager',
    ];
    $hasSearchOrUnit = $search !== '' || $selectedUnit !== null;
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    <nav aria-label="Filter tahap tugas" class="mb-5 border-b border-line">
        <div class="flex flex-wrap gap-5">
            <a href="{{ route('staff.index', array_filter(['unit' => $selectedUnit, 'q' => $search])) }}"
               class="tab {{ ! $stage ? 'tab-active' : '' }}"
               @if (! $stage) aria-current="page" @endif>
                {{ $isAdmin ? 'Perlu tindakan' : 'Menunggu tindakan' }}
            </a>
            @foreach ($filterTabs as $code => $label)
                <a href="{{ route('staff.index', array_filter(['stage' => $code, 'unit' => $selectedUnit, 'q' => $search])) }}"
                   class="tab {{ $stage === $code ? 'tab-active' : '' }}"
                   @if ($stage === $code) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    <form method="GET" action="{{ route('staff.index') }}" class="mb-5 grid gap-2.5 sm:grid-cols-2 {{ $isAdmin ? 'lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_auto]' : 'lg:grid-cols-[minmax(0,1.5fr)_auto]' }}">
        @if ($stage)
            <input type="hidden" name="stage" value="{{ $stage }}">
        @endif
        <div>
            <label for="staff-search" class="sr-only">Cari peserta, referensi, atau posisi</label>
            <input id="staff-search" type="search" name="q" value="{{ $search }}" placeholder="Cari nama peserta, email, referensi APP-..., atau posisi..." class="form-input">
        </div>
        @if ($isAdmin)
            <div>
                <label for="staff-unit" class="sr-only">Filter unit kerja</label>
                <select id="staff-unit" name="unit" class="form-input">
                    <option value="">Semua unit kerja</option>
                    @foreach ($orgUnits as $unit)
                        <option value="{{ $unit->id }}" @selected($selectedUnit === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" class="flex-1 lg:flex-none">Cari</x-button>
            @if ($hasSearchOrUnit)
                <x-button :href="route('staff.index', array_filter(['stage' => $stage]))">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="card max-w-full overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-paper px-4 py-3 sm:px-5">
            <div class="flex flex-wrap items-center gap-2 text-[13px]">
                <span class="text-muted">Cakupan role:</span>
                @foreach ($activeAssignments as $activeAssignment)
                    <span class="inline-flex items-center gap-1.5">
                        <x-tag>{{ $roleLabels[$activeAssignment->role_code] ?? $activeAssignment->role_code }}</x-tag>
                        <span class="text-ink">{{ $activeAssignment->orgUnit?->name ?? 'Seluruh unit organisasi' }}</span>
                    </span>
                @endforeach
            </div>
            <span class="text-xs font-medium tabular-nums text-muted">{{ number_format($applications->total(), 0, ',', '.') }} peserta</span>
        </div>

        <div class="max-w-full overflow-x-auto" role="region" aria-label="Daftar peserta sesuai peran" tabindex="0">
            <table class="w-full min-w-[820px] text-left text-sm">
                <caption class="sr-only">Peserta, posisi, tahap, dan tindakan untuk setiap lamaran yang menjadi tugas peran Anda.</caption>
                <thead class="border-b border-line bg-surface/80 text-xs font-semibold uppercase tracking-[0.04em] text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-5">Peserta</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Posisi &amp; unit</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Tahap saat ini</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($applications as $application)
                        @php
                            $snapshotProfile = $application->currentSubmission?->profile_snapshot;
                            $snapshotEducations = collect($application->currentSubmission?->education_snapshot ?? []);
                            $activeEducation = $snapshotEducations->firstWhere('is_active', true) ?? $snapshotEducations->first();
                            $candidateName = data_get($snapshotProfile, 'name') ?: ($application->applicant?->name ?? 'Nama tidak tersedia');
                            $candidateSchool = $activeEducation['institution_name'] ?? null;
                            $candidateMajor = $activeEducation['major'] ?? null;
                        @endphp
                        <tr class="transition-colors hover:bg-surface/40">
                            <th scope="row" class="px-4 py-3.5 align-top font-normal sm:px-5">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$candidateName" size="sm" />
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-ink">{{ $candidateName }}</span>
                                        @if ($candidateSchool)
                                            <span class="mt-0.5 block truncate text-xs text-muted">{{ $candidateMajor ? $candidateMajor . ' · ' : '' }}{{ $candidateSchool }}</span>
                                        @endif
                                    </span>
                                </div>
                            </th>
                            <td class="max-w-xs px-4 py-3.5 align-top sm:px-5">
                                <span class="block break-words font-medium text-ink">{{ $application->vacancy?->position?->title ?? 'Posisi tidak tersedia' }}</span>
                                <span class="mt-0.5 block break-words text-xs text-muted">{{ $application->vacancy?->orgUnit?->name ?? 'Unit tidak tersedia' }}</span>
                                @if ($application->public_reference)
                                    <span class="mt-1 block break-all text-xs tabular-nums text-muted/85">{{ $application->public_reference }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top sm:px-5">@include('staff._stage')</td>
                            <td class="min-w-56 px-4 py-3.5 align-top sm:px-5">
                                @php
                                    $isPublishedApp = isset($publishedIds[$application->id]);
                                    $actionHref = route('staff.show', $application);
                                    $actionLabel = 'Lihat detail';
                                    $actionVariant = 'default';

                                    if ($isAdmin) {
                                        if ($application->stage === 'submitted') {
                                            $actionLabel = 'Saring berkas';
                                            $actionVariant = 'primary';
                                        } elseif ($application->stage === 'decided' && ! $isPublishedApp) {
                                            $actionHref = route('staff.show', $application) . '#publication-heading';
                                            $actionLabel = 'Publikasikan hasil';
                                            $actionVariant = 'primary';
                                        }
                                    } elseif ($isSmOnly && $application->stage === 'sm_review' && $stage !== 'completed') {
                                        $actionHref = route('staff.show', $application) . '#review-heading';
                                        $actionLabel = 'Beri approval';
                                        $actionVariant = 'primary';
                                    } elseif (! $isAdmin && $application->stage === 'manager_review' && $stage !== 'completed') {
                                        $actionHref = route('staff.show', $application) . '#review-heading';
                                        $actionLabel = 'Nilai kandidat';
                                        $actionVariant = 'primary';
                                    }
                                @endphp
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-button :href="$actionHref" :variant="$actionVariant" size="sm" :aria-label="$actionLabel . ' ' . $application->public_reference">{{ $actionLabel }}</x-button>
                                </div>
                                @if ($isAdmin && $application->stage === 'submitted')
                                    <details class="mt-2" @if ((string) old('_application_id') === (string) $application->id) open @endif>
                                        <summary class="btn btn-sm cursor-pointer list-none">Lolos admin &amp; teruskan</summary>
                                        <div class="mt-2.5">@include('staff._assignment')</div>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center">
                                <p class="text-[15px] font-semibold text-ink">
                                    @if ($hasSearchOrUnit)
                                        Tidak ada peserta yang sesuai pencarian
                                    @elseif ($stage === 'completed')
                                        Belum ada riwayat penilaian yang selesai
                                    @elseif ($stage)
                                        Belum ada peserta pada tahap ini
                                    @else
                                        {{ $isAdmin ? 'Belum ada peserta yang perlu ditindaklanjuti' : 'Belum ada peserta yang menunggu penilaian Anda' }}
                                    @endif
                                </p>
                                <p class="mx-auto mt-1.5 max-w-md text-sm leading-6 text-muted">
                                    {{ $isAdmin ? 'Gunakan tab filter di atas untuk melihat lamaran pada tahap lain atau seluruh arsip.' : 'Peserta akan muncul di tabel ini secara otomatis begitu giliran penilaian peran Anda aktif.' }}
                                </p>
                                @if ($stage || $hasSearchOrUnit)
                                    <x-button :href="route('staff.index')" size="sm" class="mt-4">Kembali ke tugas aktif</x-button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($applications->hasPages())
        <div class="mt-5">{{ $applications->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
