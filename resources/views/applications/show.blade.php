@extends('layouts.app')

@section('back')
    <a href="{{ route('applications.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke lamaran saya
    </a>
@endsection

@section('title', 'Detail lamaran')

@section('subtitle')
    Data berikut adalah salinan lamaran saat dikirim. Data pada halaman ini tidak dapat diubah.
@endsection

@section('actions')
    @if ($withdrawable)
        <x-button :href="route('applications.withdraw.confirm', $application->id)" variant="danger" size="sm">
            Tarik lamaran
        </x-button>
    @endif
@endsection

@section('content')
@php
    $progress = \App\Http\Controllers\ApplyController::progressFor($application);
    $submittedDate = null;
    if (! empty($submission->submitted_at)) {
        try {
            $submittedDate = \Illuminate\Support\Carbon::parse($submission->submitted_at)->locale('id')->translatedFormat('d M Y, H:i');
        } catch (\Throwable $exception) {
            $submittedDate = null;
        }
    }
    $badgeVariant = match (true) {
        $application->stage === 'needs_revision' => 'warning',
        in_array($progress['badge_variant'], ['primary', 'green', 'default', 'neutral'], true) => $progress['badge_variant'],
        default => 'neutral',
    };
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    <div class="max-w-4xl space-y-5">
        @if (session('status'))
            <div role="status" class="flex items-start gap-2.5 rounded-card border border-success/25 bg-success-soft px-4 py-3 text-sm text-success">
                <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-card border border-primary/25 bg-primary-soft px-4 py-3.5 text-sm text-primary-hover">
                <h2 class="font-semibold">Lamaran belum dapat diproses</h2>
                <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs leading-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <x-tag :variant="$badgeVariant">{{ $progress['badge_label'] }}</x-tag>
            <span class="break-all text-sm text-muted">Referensi: <strong class="font-semibold tabular-nums text-ink">{{ $application->public_reference ?? 'Tidak tersedia' }}</strong></span>
        </div>

        @include('applications._tracker', ['application' => $application, 'compact' => false])

        @if ($decision)
            <div class="rounded-card border {{ $decision->sm_outcome === 'accepted' ? 'border-success/35 bg-success-soft/60' : 'border-line bg-paper' }} p-5" role="status">
                <h2 class="text-base font-semibold text-ink">
                    {{ $decision->sm_outcome === 'accepted' ? 'Hasil seleksi: diterima' : 'Hasil seleksi: tidak diterima' }}
                </h2>
                <p class="mt-2 text-sm leading-6 text-ink/90">{{ $decision->public_message }}</p>
                <p class="mt-2.5 text-xs text-muted">Diumumkan {{ \Illuminate\Support\Carbon::parse($decision->published_at)->locale('id')->translatedFormat('d M Y, H:i') }}</p>
            </div>
        @endif

        <div class="card divide-y divide-line overflow-hidden">
            <div class="p-5 sm:p-6">
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-muted">Tanggal dikirim</dt>
                        <dd class="mt-1 font-medium tabular-nums text-ink">{{ $submittedDate ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Versi pengiriman</dt>
                        <dd class="mt-1 font-medium tabular-nums text-ink">v{{ $submission->version_no }}</dd>
                    </div>
                    @if ($application->stage === 'withdrawn')
                        <div>
                            <dt class="text-xs text-muted">Tanggal ditarik</dt>
                            <dd class="mt-1 font-medium tabular-nums text-ink">{{ \Illuminate\Support\Carbon::parse($application->withdrawn_at)->locale('id')->translatedFormat('d M Y, H:i') }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($application->stage === 'withdrawn')
                    <p class="mt-3.5 border-t border-line/80 pt-3 text-xs leading-5 text-muted">Lamaran ditarik dan tidak dapat dibuka kembali. Dokumen pengiriman tetap tersimpan sebagai arsip read-only.</p>
                @endif
            </div>

            <section class="p-5 sm:p-6" aria-labelledby="vacancy-heading">
                <h2 id="vacancy-heading" class="text-[15px] font-semibold text-ink">Posisi yang dilamar</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted">Posisi</dt>
                        <dd class="mt-0.5 break-words font-semibold text-ink">{{ $vacancySnapshot['title'] ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Unit</dt>
                        <dd class="mt-0.5 break-words text-ink">{{ $vacancySnapshot['unit'] ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Periode</dt>
                        <dd class="mt-0.5 break-words text-ink">{{ $vacancySnapshot['period'] ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Kuota</dt>
                        <dd class="mt-0.5 tabular-nums text-ink">{{ isset($vacancySnapshot['quota']) ? $vacancySnapshot['quota'] . ' peserta' : 'Tidak tersedia' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="profile-heading">
                <h2 id="profile-heading" class="text-[15px] font-semibold text-ink">Profil pelamar</h2>
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted">Nama lengkap</dt>
                        <dd class="mt-0.5 break-words font-medium text-ink">{{ $profileSnapshot['name'] ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Email</dt>
                        <dd class="mt-0.5 break-all text-ink">{{ $profileSnapshot['email'] ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Nomor telepon</dt>
                        <dd class="mt-0.5 break-words text-ink">{{ $profileSnapshot['phone'] ?? 'Tidak tersedia' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="education-heading">
                <h2 id="education-heading" class="text-[15px] font-semibold text-ink">Riwayat pendidikan</h2>
                @forelse ($educationSnapshot as $education)
                    <div class="mt-4 border-b border-line/80 pb-4 last:border-b-0 last:pb-0">
                        <h3 class="break-words text-sm font-semibold text-ink">{{ $education['institution_name'] ?? 'Institusi tidak tersedia' }}</h3>
                        <dl class="mt-3 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-muted">Jenjang</dt>
                                <dd class="mt-0.5 text-ink">{{ $education['education_level'] ?? 'Tidak tersedia' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Jurusan</dt>
                                <dd class="mt-0.5 break-words text-ink">{{ $education['major'] ?? 'Tidak dicantumkan' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Status pendidikan</dt>
                                <dd class="mt-0.5 text-ink">{{ ! empty($education['is_active']) ? 'Masih aktif' : 'Tidak aktif' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Nilai / skala nilai</dt>
                                <dd class="mt-0.5 tabular-nums text-ink">{{ $education['grade'] ?? 'Tidak dicantumkan' }} / {{ $education['grade_scale'] ?? 'Tidak dicantumkan' }}</dd>
                            </div>
                        </dl>
                    </div>
                @empty
                    <p class="mt-3 text-sm leading-6 text-muted">Tidak ada riwayat pendidikan yang dicantumkan dalam lamaran ini.</p>
                @endforelse
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="documents-heading">
                <h2 id="documents-heading" class="text-[15px] font-semibold text-ink">Dokumen lamaran</h2>
                <p class="mt-1 text-xs leading-5 text-muted">Daftar berkas yang tersimpan bersama pengiriman lamaran ini.</p>
                <ul class="mt-4 divide-y divide-line/80">
                    @forelse ($documents as $document)
                        <li class="py-3.5 first:pt-0 last:pb-0">
                            <h3 class="text-sm font-semibold text-ink">{{ $document->label }}</h3>
                            <p class="mt-1 break-all text-xs text-ink/80">{{ basename($document->object_key) }}</p>
                            <dl class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted">
                                <div>
                                    <dt class="inline">Ukuran:</dt>
                                    <dd class="inline tabular-nums">{{ number_format((int) $document->byte_size, 0, ',', '.') }} byte</dd>
                                </div>
                                <div>
                                    <dt class="inline">Format:</dt>
                                    <dd class="inline break-all">{{ $document->mime }}</dd>
                                </div>
                                <div>
                                    <dt class="inline">Pemeriksaan:</dt>
                                    <dd class="inline">{{ match ($document->scan_status) { 'clean' => 'Lolos pemeriksaan', 'pending' => 'Menunggu pemeriksaan', 'infected' => 'Terdeteksi ancaman', 'failed' => 'Gagal', default => $document->scan_status } }}</dd>
                                </div>
                            </dl>
                        </li>
                    @empty
                        <li class="text-sm leading-6 text-muted">Tidak ada dokumen pada pengiriman lamaran ini.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</div>
@endsection
