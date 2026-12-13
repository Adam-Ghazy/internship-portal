@extends('layouts.app')

@section('back')
    <a href="{{ route('applications.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke lamaran saya
    </a>
@endsection

@section('title', 'Tarik lamaran')

@section('subtitle')
    Konfirmasi penarikan lamaran Anda.
@endsection

@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    <div class="card max-w-2xl p-6">
        <dl class="grid gap-4 border-b border-line pb-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs text-muted">Posisi</dt>
                <dd class="mt-0.5 break-words font-semibold text-ink">{{ $vacancy->position->title }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Unit</dt>
                <dd class="mt-0.5 break-words text-ink">{{ $vacancy->orgUnit->name }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Status saat ini</dt>
                <dd class="mt-1">
                    <x-tag variant="neutral">{{ \App\Http\Controllers\ApplyController::stageLabel($application->stage) }}</x-tag>
                </dd>
            </div>
        </dl>

        @if ($application->stage === 'draft')
            <p id="withdrawal-warning" class="mt-5 text-sm leading-6 text-ink">Draf lamaran yang belum pernah dikirim akan dihapus beserta data draf dan daftar dokumennya. Anda dapat membuat lamaran baru untuk posisi ini selama pendaftaran masih dibuka.</p>
        @else
            <p id="withdrawal-warning" class="mt-5 text-sm font-semibold leading-6 text-ink">Lamaran akan ditarik dan tidak bisa dikirim ulang untuk posisi ini.</p>
            <p class="mt-2 text-sm leading-6 text-muted">Data dan dokumen yang sudah dikirim tetap tersimpan dan hanya dapat dilihat.</p>
        @endif

        <form method="POST" action="{{ route('applications.withdraw', $application->id) }}" aria-describedby="withdrawal-warning" class="mt-6 flex flex-wrap gap-2.5 border-t border-line pt-5">
            @csrf
            <x-button :href="route('applications.index')">Batal</x-button>
            <x-button type="submit" variant="danger">{{ $application->stage === 'draft' ? 'Hapus draf lamaran' : 'Tarik lamaran' }}</x-button>
        </form>
    </div>
</div>
@endsection
