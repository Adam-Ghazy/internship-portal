@props(['application', 'compact' => false])

@php
    $progress = \App\Http\Controllers\ApplyController::progressFor($application);
@endphp

@if ($progress['is_draft'])
    <div class="rounded-lg border border-line bg-surface/70 px-3.5 py-2.5 text-xs leading-5 text-muted">
        <span class="font-semibold text-ink">Status draf:</span> {{ $progress['summary'] }}
    </div>
@elseif ($progress['is_withdrawn'])
    <div class="rounded-lg border border-line bg-surface/70 px-3.5 py-2.5 text-xs leading-5 text-muted">
        <span class="font-semibold text-ink">Arsip:</span> {{ $progress['summary'] }}
    </div>
@else
    <div class="{{ $compact ? 'rounded-lg border border-line/80 bg-surface/60 p-3.5' : 'card p-5' }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="{{ $compact ? 'text-xs' : 'text-sm' }} font-semibold text-ink">{{ $progress['step_heading'] }}</p>
            @if ($progress['is_published'])
                <x-tag :variant="$progress['published_outcome'] === 'accepted' ? 'green' : 'neutral'">
                    {{ $progress['badge_label'] }}
                </x-tag>
            @elseif ($application->stage === 'needs_revision')
                <x-tag variant="warning">{{ $progress['badge_label'] }}</x-tag>
            @endif
        </div>

        {{-- Stepper 5 tahap seleksi --}}
        <ol class="mt-3.5 grid grid-cols-1 gap-2.5 sm:grid-cols-5 sm:gap-2" aria-label="Tahapan proses lamaran">
            @foreach ($progress['steps'] as $step)
                @php
                    $isDone = $step['state'] === 'done';
                    $isCurrent = $step['state'] === 'current';
                    $isWarning = $step['state'] === 'warning';
                @endphp
                <li class="relative flex items-center gap-2.5 sm:flex-col sm:items-start sm:gap-1.5" @if ($isCurrent || $isWarning) aria-current="step" @endif>
                    <div class="flex w-full items-center gap-2">
                        <span @class([
                            'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums transition-colors',
                            'bg-success text-white' => $isDone,
                            'bg-primary text-white ring-4 ring-primary/15' => $isCurrent,
                            'bg-warning text-white ring-4 ring-warning/15' => $isWarning,
                            'border border-line bg-paper text-muted' => ! $isDone && ! $isCurrent && ! $isWarning,
                        ])>
                            @if ($isDone)
                                <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            @else
                                {{ $step['number'] }}
                            @endif
                        </span>

                        @if (! $loop->last)
                            <span aria-hidden="true" @class([
                                'hidden h-0.5 flex-1 rounded-full sm:block',
                                'bg-success' => $isDone,
                                'bg-line' => ! $isDone,
                            ])></span>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <p @class([
                            'text-xs leading-4',
                            'font-semibold text-ink' => $isCurrent || $isWarning || $isDone,
                            'font-medium text-muted' => ! $isCurrent && ! $isWarning && ! $isDone,
                        ])>
                            {{ $compact ? $step['short'] : $step['label'] }}
                        </p>
                        @if ($isCurrent)
                            <span class="mt-0.5 inline-block text-[11px] font-medium text-primary">Tahap saat ini</span>
                        @elseif ($isWarning)
                            <span class="mt-0.5 inline-block text-[11px] font-medium text-warning">Perlu revisi</span>
                        @elseif ($isDone && ! $compact)
                            <span class="mt-0.5 inline-block text-[11px] text-success">Selesai</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        <p class="mt-3 border-t border-line/80 pt-2.5 {{ $compact ? 'text-xs leading-5' : 'text-[13px] leading-5' }} text-muted">
            {{ $progress['summary'] }}
        </p>
    </div>
@endif
