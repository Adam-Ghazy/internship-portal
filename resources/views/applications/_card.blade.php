@props(['application', 'withdrawable' => false])

@php
    $canContinue = in_array($application->stage, ['draft', 'needs_revision'], true);
    $progress = \App\Http\Controllers\ApplyController::progressFor($application);
    $code = $application->stage === 'draft' ? 'Draf lamaran' : $application->public_reference;
    $submittedAtLabel = ! empty($application->submitted_at)
        ? \Illuminate\Support\Carbon::parse($application->submitted_at)->locale('id')->translatedFormat('d M Y, H:i')
        : null;
    $tagVariant = match (true) {
        $application->stage === 'needs_revision' => 'warning',
        in_array($progress['badge_variant'], ['primary', 'green', 'default', 'neutral'], true) => $progress['badge_variant'],
        default => 'neutral',
    };
@endphp

<article class="card p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                <span class="font-medium tabular-nums">{{ $code }}</span>
                @if ($submittedAtLabel)
                    <span aria-hidden="true">·</span>
                    <span>Dikirim {{ $submittedAtLabel }}</span>
                @endif
            </div>
            <h3 class="mt-1.5 text-base font-semibold leading-snug text-ink">{{ $application->position_title }}</h3>
            <p class="mt-0.5 text-[13px] text-muted">{{ $application->unit_name }} · {{ $application->period_title }}</p>
        </div>

        <div class="shrink-0">
            <x-tag :variant="$tagVariant">{{ $progress['badge_label'] }}</x-tag>
        </div>
    </div>

    <div class="mt-4">
        @include('applications._tracker', ['application' => $application, 'compact' => true])
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line/80 pt-3.5">
        <span class="text-xs text-muted">
            @if ($progress['is_published'])
                Keputusan resmi tersedia di halaman detail lamaran.
            @elseif ($canContinue)
                Lanjutkan melengkapi data lalu kirim lamaran.
            @elseif ($progress['is_withdrawn'])
                Arsip lamaran hanya-baca.
            @else
                Pembaruan tahap tampil otomatis di akun Anda.
            @endif
        </span>
        <div class="flex flex-wrap items-center gap-2">
            @if ($withdrawable)
                <x-button
                    :href="route('applications.withdraw.confirm', $application->id)"
                    variant="danger"
                    size="sm"
                    :aria-label="($application->stage === 'draft' ? 'Hapus draf ' : 'Tarik lamaran ') . $application->position_title">
                    {{ $application->stage === 'draft' ? 'Hapus draf' : 'Tarik lamaran' }}
                </x-button>
            @endif
            <x-button
                :href="$canContinue ? route('apply.create', $application->slug) : route('applications.show', $application->id)"
                :variant="$canContinue ? 'primary' : 'default'"
                size="sm">
                {{ $canContinue ? 'Lanjutkan' : 'Lihat detail' }}
            </x-button>
        </div>
    </div>
</article>
