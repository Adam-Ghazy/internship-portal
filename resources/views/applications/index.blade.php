@extends('layouts.app')

@section('title', 'Lamaran saya')

@section('subtitle')
    Lanjutkan draf atau lihat data lamaran yang sudah dikirim.
@endsection

@section('actions')
    <x-button :href="route('vacancies.index')">
        <x-icon name="briefcase" :size="15" />
        Lihat posisi magang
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
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-card border border-primary/25 bg-primary-soft px-4 py-3.5 text-sm text-primary-hover">
            <h2 class="font-semibold">Lamaran belum dapat diproses</h2>
            <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs leading-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($applications->isEmpty())
        <section class="card max-w-2xl p-6 sm:p-7" aria-labelledby="empty-heading">
            <h2 id="empty-heading" class="text-lg font-semibold text-ink">Anda belum memiliki lamaran</h2>
            <p class="mt-2 max-w-prose text-sm leading-6 text-muted">Pilih posisi magang pada katalog, baca persyaratannya, lalu mulai melengkapi lamaran.</p>
            <x-button :href="route('vacancies.index')" variant="primary" class="mt-5">Pilih posisi magang</x-button>
        </section>
    @else
        <div class="mb-4 flex items-center justify-between text-sm text-muted">
            <p>
                Menampilkan <strong class="font-semibold tabular-nums text-ink">{{ number_format($applications->firstItem(), 0, ',', '.') }}–{{ number_format($applications->lastItem(), 0, ',', '.') }}</strong>
                dari <strong class="font-semibold tabular-nums text-ink">{{ number_format($applications->total(), 0, ',', '.') }}</strong> lamaran
            </p>
        </div>
        <div class="space-y-3.5">
            @foreach ($applications as $application)
                @include('applications._card', [
                    'application' => $application,
                    'withdrawable' => in_array($application->stage, $withdrawableStages, true),
                ])
            @endforeach
        </div>
        @if ($applications->hasPages())
            <div class="mt-6">{{ $applications->withQueryString()->links() }}</div>
        @endif
    @endif
</div>
@endsection
