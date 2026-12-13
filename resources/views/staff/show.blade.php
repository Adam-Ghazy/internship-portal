@extends('layouts.app')

@section('back')
    <a href="{{ route('staff.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        {{ $isAdmin ? 'Kembali ke antrean lamaran' : ($isSmOnly ? 'Kembali ke approval rekomendasi' : 'Kembali ke tugas penilaian') }}
    </a>
@endsection

@section('title', 'Tinjau lamaran')

@section('subtitle')
    Data berikut merupakan salinan pengiriman terkini, bukan profil pelamar yang dapat berubah. Catatan tinjauan bersifat internal.
@endsection

@section('content')
@php
    $profileSnapshot = $submission?->profile_snapshot ?? [];
    $educationSnapshot = $submission?->education_snapshot ?? [];
    $vacancySnapshot = $submission?->vacancy_snapshot ?? [];
    $outcomeLabels = ['recommended' => 'Direkomendasikan', 'not_recommended' => 'Tidak direkomendasikan', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'];
    $reviewStageLabels = ['manager' => 'Manager', 'sm' => 'Senior Manager'];
    $reviewStatusLabels = ['blocked' => 'Menunggu tinjauan Manager', 'pending' => 'Menunggu tinjauan', 'completed' => 'Selesai', 'superseded' => 'Digantikan', 'cancelled' => 'Dibatalkan'];
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    <div class="max-w-5xl space-y-5">
        @include('staff._notices')

        <div class="flex flex-wrap items-center gap-3">
            @include('staff._stage')
            <p class="break-all text-sm text-muted">Referensi: <strong class="font-semibold tabular-nums text-ink">{{ $application->public_reference ?? 'Tidak tersedia' }}</strong></p>
        </div>

        @if ($isAdmin && $application->stage === 'submitted')
            <section class="card p-5 sm:p-6" aria-labelledby="assignment-heading">
                <h2 id="assignment-heading" class="text-base font-semibold text-ink">Lolos administrasi &amp; teruskan ke Manager</h2>
                <p class="mt-1.5 text-sm leading-6 text-muted">Jika berkas administrasi peserta sudah lolos, tentukan Manager penilai dan Senior Manager pemberi approval untuk unit terkait. Sistem akan meneruskan info beserta catatan SDM ke Manager.</p>
                <div class="mt-4 max-w-xl">@include('staff._assignment')</div>

                <details class="mt-6 border-t border-line pt-5" @if ($errors->hasAny(['revision_reason', 'due_days'])) open @endif>
                    <summary class="cursor-pointer text-sm font-semibold text-warning hover:underline underline-offset-4">
                        Berkas belum lengkap atau perlu diperbaiki? Minta revisi ke pelamar
                    </summary>
                    <form action="{{ route('staff.revision', $application) }}" method="POST" class="mt-4 max-w-xl space-y-4">
                        @csrf
                        <div>
                            <label for="revision_reason" class="mb-1.5 block text-sm font-medium text-ink">Instruksi perbaikan untuk pelamar <span class="text-muted">(wajib)</span></label>
                            <textarea id="revision_reason" name="revision_reason" rows="3" required minlength="10" maxlength="2000" placeholder="Contoh: File Transkrip Nilai kurang terbaca. Mohon unggah ulang PDF yang jelas." class="form-input w-full" @error('revision_reason') aria-invalid="true" @enderror>{{ old('revision_reason') }}</textarea>
                            @error('revision_reason')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                        </div>
                        <div class="max-w-[200px]">
                            <label for="due_days" class="mb-1.5 block text-sm font-medium text-ink">Batas waktu perbaikan (hari)</label>
                            <input id="due_days" name="due_days" type="number" min="1" max="30" value="{{ old('due_days', 7) }}" class="form-input">
                            @error('due_days')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                        </div>
                        <x-button type="submit" variant="danger" size="sm">Kirim permintaan revisi ke pelamar</x-button>
                    </form>
                </details>
            </section>
        @elseif ($openRevision)
            <section class="rounded-card border border-warning/35 bg-warning-soft p-5 text-sm leading-6" aria-label="Status revisi aktif">
                <p class="font-semibold text-warning">Menunggu perbaikan dari pelamar</p>
                <p class="mt-1.5 whitespace-pre-line text-ink">{{ $openRevision->reason }}</p>
                @if ($openRevision->due_at)
                    <p class="mt-2 text-xs text-muted">Batas waktu: {{ \Illuminate\Support\Carbon::parse($openRevision->due_at)->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                @endif
            </section>
        @endif

        @if ($submission)
            <div class="card divide-y divide-line overflow-hidden">
                <div class="p-5 sm:p-6">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-muted">Tanggal dikirim</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-ink">{{ $submission->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Tidak tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted">Versi pengiriman</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-ink">v{{ $submission->version_no }}</dd>
                        </div>
                    </dl>
                </div>

                <section class="p-5 sm:p-6" aria-labelledby="vacancy-heading">
                    <h2 id="vacancy-heading" class="text-[15px] font-semibold text-ink">Posisi yang dilamar</h2>
                    <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                        @foreach (['title' => 'Posisi', 'unit' => 'Unit', 'period' => 'Periode', 'quota' => 'Kuota'] as $key => $label)
                            <div>
                                <dt class="text-xs text-muted">{{ $label }}</dt>
                                <dd class="mt-0.5 break-words font-medium text-ink">{{ $vacancySnapshot[$key] ?? 'Tidak tersedia' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section class="p-5 sm:p-6" aria-labelledby="profile-heading">
                    <h2 id="profile-heading" class="text-[15px] font-semibold text-ink">Profil pelamar</h2>
                    <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                        @foreach (['name' => 'Nama lengkap', 'email' => 'Email', 'phone' => 'Nomor telepon'] as $key => $label)
                            <div>
                                <dt class="text-xs text-muted">{{ $label }}</dt>
                                <dd class="mt-0.5 break-words font-medium text-ink">{{ $profileSnapshot[$key] ?? 'Tidak dicantumkan' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section class="p-5 sm:p-6" aria-labelledby="education-heading">
                    <h2 id="education-heading" class="text-[15px] font-semibold text-ink">Riwayat pendidikan</h2>
                    @forelse ($educationSnapshot as $education)
                        <div class="mt-4 border-b border-line/80 pb-4 last:border-b-0 last:pb-0">
                            <h3 class="break-words text-sm font-semibold text-ink">{{ $education['institution_name'] ?? 'Institusi tidak tersedia' }}</h3>
                            <dl class="mt-3 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                                <div><dt class="text-xs text-muted">Jenjang</dt><dd class="mt-0.5 text-ink">{{ $education['education_level'] ?? 'Tidak tersedia' }}</dd></div>
                                <div><dt class="text-xs text-muted">Jurusan</dt><dd class="mt-0.5 break-words text-ink">{{ $education['major'] ?? 'Tidak dicantumkan' }}</dd></div>
                                <div><dt class="text-xs text-muted">Status pendidikan</dt><dd class="mt-0.5 text-ink">{{ ! empty($education['is_active']) ? 'Masih aktif' : 'Tidak aktif' }}</dd></div>
                                <div><dt class="text-xs text-muted">Nilai / skala nilai</dt><dd class="mt-0.5 tabular-nums text-ink">{{ $education['grade'] ?? 'Tidak dicantumkan' }} / {{ $education['grade_scale'] ?? 'Tidak dicantumkan' }}</dd></div>
                            </dl>
                        </div>
                    @empty
                        <p class="mt-3 text-sm leading-6 text-muted">Tidak ada riwayat pendidikan pada pengiriman ini.</p>
                    @endforelse
                </section>

                <section class="p-5 sm:p-6" aria-labelledby="documents-heading">
                    <h2 id="documents-heading" class="text-[15px] font-semibold text-ink">Dokumen pengiriman</h2>
                    <p class="mt-1 text-xs leading-5 text-muted">Unduhan dilindungi dan hanya tersedia sesuai kewenangan Anda.</p>
                    <ul class="mt-4 divide-y divide-line/80">
                        @forelse ($documents as $document)
                            <li class="flex flex-wrap items-start justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                                <div class="min-w-0 flex-1">
                                    <h3 class="break-words text-sm font-semibold text-ink">{{ $document->label }}</h3>
                                    <p class="mt-1 break-all text-xs text-ink/80">{{ basename($document->object_key) }}</p>
                                    <p class="mt-1 break-words text-xs leading-5 text-muted">
                                        {{ number_format((int) $document->byte_size, 0, ',', '.') }} byte · {{ $document->mime }} ·
                                        Pemeriksaan: {{ match ($document->scan_status) { 'clean' => 'Lolos', 'pending' => 'Menunggu', 'infected' => 'Terdeteksi ancaman', 'failed' => 'Gagal', default => $document->scan_status } }}
                                    </p>
                                </div>
                                <x-button :href="route('staff.documents', [$application, $document->id])" size="sm" :aria-label="'Unduh ' . $document->label">Unduh dokumen</x-button>
                            </li>
                        @empty
                            <li class="text-sm leading-6 text-muted">Tidak ada dokumen pada pengiriman ini.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        @else
            <section class="card p-5 sm:p-6" aria-labelledby="submission-heading">
                <h2 id="submission-heading" class="text-base font-semibold text-ink">Pengiriman belum tersedia</h2>
                <p class="mt-2 text-sm leading-6 text-muted">Lamaran ini belum memiliki salinan pengiriman yang dapat ditinjau.</p>
            </section>
        @endif

        @if ($pendingReview)
            @php
                $isManagerStage = $pendingReview->stage === 'manager';
                $outcomeOptionLabels = $isManagerStage
                    ? [
                        'recommended' => 'Direkomendasikan — teruskan untuk approval Senior Manager',
                        'not_recommended' => 'Tidak direkomendasikan — tetap teruskan catatan ke Senior Manager',
                    ]
                    : [
                        'accepted' => 'Setujui (Approve — Diterima)',
                        'rejected' => 'Tolak (Reject — Tidak diterima)',
                    ];
            @endphp
            <section class="card p-5 sm:p-6" aria-labelledby="review-heading">
                <h2 id="review-heading" class="text-base font-semibold text-ink">
                    {{ $isManagerStage ? 'Teruskan ke Senior Manager (Minta Approval)' : 'Approval Senior Manager' }}
                </h2>
                <p id="review-help" class="mt-1.5 max-w-prose text-sm leading-6 text-muted">
                    {{ $isManagerStage
                        ? 'Berikan rekomendasi dan catatan Anda untuk peserta ini. Setelah disimpan, info dan permintaan approval akan diteruskan ke Senior Manager.'
                        : 'Tugas Senior Manager adalah memberikan keputusan approval berdasarkan rekomendasi Manager dan catatan seleksi. Setelah disimpan, SDM akan mengumumkan hasil kepada pelamar.' }}
                </p>

                @if (! $isManagerStage && $managerReview)
                    <div class="mt-4 rounded-lg border border-line bg-surface/75 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Rekomendasi Manager · {{ $managerReview->reviewer_name }}</p>
                            <x-tag :variant="$managerReview->outcome === 'recommended' ? 'green' : 'neutral'">
                                {{ $outcomeLabels[$managerReview->outcome] ?? $managerReview->outcome }}
                            </x-tag>
                        </div>
                        @if ($managerReview->note_internal)
                            <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-ink">{{ $managerReview->note_internal }}</p>
                        @endif
                    </div>
                @endif

                <form action="{{ route('staff.review', $application) }}" method="POST" class="mt-5 max-w-xl space-y-4">
                    @csrf
                    <div>
                        <label for="outcome" class="mb-1.5 block text-sm font-medium text-ink">{{ $isManagerStage ? 'Rekomendasi Manager (wajib)' : 'Keputusan approval (wajib)' }}</label>
                        <select id="outcome" name="outcome" class="form-input w-full" required aria-describedby="review-help{{ $errors->has('outcome') ? ' outcome-error' : '' }}" @error('outcome') aria-invalid="true" @enderror>
                            <option value="">{{ $isManagerStage ? 'Pilih rekomendasi' : 'Pilih keputusan approval' }}</option>
                            @foreach ($outcomeOptionLabels as $outcome => $optionLabel)
                                <option value="{{ $outcome }}" @selected(old('outcome') === $outcome)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                        @error('outcome')<p id="outcome-error" class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="note_internal" class="mb-1.5 block text-sm font-medium text-ink">{{ $isManagerStage ? 'Catatan untuk Senior Manager (wajib)' : 'Catatan approval Senior Manager (wajib)' }}</label>
                        <textarea id="note_internal" name="note_internal" rows="4" maxlength="5000" required placeholder="{{ $isManagerStage ? 'Jelaskan alasan rekomendasi atau pertimbangan teknis peserta ini untuk atasan...' : 'Tuliskan catatan keputusan approval Anda...' }}" class="form-input w-full" aria-describedby="note-help{{ $errors->has('note_internal') ? ' note-error' : '' }}" @error('note_internal') aria-invalid="true" @enderror>{{ old('note_internal') }}</textarea>
                        <p id="note-help" class="mt-1.5 text-xs leading-5 text-muted">Catatan internal hanya terlihat oleh SDM, Manager, dan Senior Manager (tidak ditampilkan ke pelamar).</p>
                        @error('note_internal')<p id="note-error" class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                    </div>
                    <x-button type="submit" variant="primary">
                        {{ $isManagerStage ? 'Simpan & teruskan ke Senior Manager' : 'Simpan keputusan approval' }}
                    </x-button>
                </form>
            </section>
        @endif

        <section class="card p-5 sm:p-6" aria-labelledby="staff-notes-heading">
            <h2 id="staff-notes-heading" class="text-[15px] font-semibold text-ink">Catatan internal staf</h2>
            <p class="mt-1 text-xs leading-5 text-muted">Catatan bersama dari SDM, Manager, dan Senior Manager terkait kandidat ini (tidak terlihat oleh pelamar).</p>

            @if ($staffNotes->isNotEmpty())
                <ol class="mt-4 divide-y divide-line">
                    @foreach ($staffNotes as $note)
                        <li class="py-3.5 first:pt-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-ink">{{ $note->author }}</span>
                                    <x-tag variant="neutral">{{ $note->role }}</x-tag>
                                    <span class="text-xs text-muted">{{ $note->context }}</span>
                                </div>
                                @if ($note->timestamp)
                                    <span class="text-xs tabular-nums text-muted">{{ \Illuminate\Support\Carbon::parse($note->timestamp)->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                                @endif
                            </div>
                            <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-ink/90">{{ $note->body }}</p>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-3 text-sm text-muted">Belum ada catatan internal untuk kandidat ini.</p>
            @endif

            <form action="{{ route('staff.notes.store', $application) }}" method="POST" class="mt-5 max-w-xl border-t border-line pt-4">
                @csrf
                <label for="staff_note" class="mb-1.5 block text-sm font-medium text-ink">Tambah catatan internal</label>
                <textarea id="staff_note" name="staff_note" rows="3" maxlength="5000" required placeholder="Tulis catatan terkait peserta ini untuk dilihat SDM, Manager, dan Senior Manager..." class="form-input w-full" @error('staff_note') aria-invalid="true" @enderror>{{ old('staff_note') }}</textarea>
                @error('staff_note')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                <x-button type="submit" size="sm" class="mt-3">Simpan catatan</x-button>
            </form>
        </section>

        @if ($publication)
            <section class="card border-success/30 p-5 sm:p-6" aria-labelledby="publication-heading">
                <h2 id="publication-heading" class="text-[15px] font-semibold text-ink">Keputusan telah dipublikasikan</h2>
                <p class="mt-1 text-xs tabular-nums text-muted">{{ \Illuminate\Support\Carbon::parse($publication->published_at)->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                <p class="mt-3 whitespace-pre-line break-words text-sm leading-6 text-ink/90">{{ $publication->public_message }}</p>
            </section>
        @elseif ($isAdmin && $application->stage === 'decided')
            @php
                $smAccepted = $finalSmReview && $finalSmReview->outcome === 'accepted';
                $candidateNameForTemplate = $profileSnapshot['name'] ?? ($application->applicant?->name ?? 'Pelamar');
                $positionTitleForTemplate = $vacancySnapshot['title'] ?? ($application->vacancy?->position?->title ?? 'posisi magang');
                $suggestedMessage = $smAccepted
                    ? "Selamat {$candidateNameForTemplate}, Anda dinyatakan DITERIMA pada posisi {$positionTitleForTemplate} di PT INKA (Persero). Tim SDM akan menghubungi Anda melalui email/WhatsApp untuk jadwal onboarding dan kelengkapan administrasi."
                    : "Terima kasih {$candidateNameForTemplate} telah mengikuti seleksi posisi {$positionTitleForTemplate} di PT INKA (Persero). Untuk periode ini Anda belum dapat kami terima. Silakan mendaftar kembali pada periode magang berikutnya.";
            @endphp
            <section class="card p-5 sm:p-6" aria-labelledby="publication-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="publication-heading" class="text-base font-semibold text-ink">Publikasikan keputusan</h2>
                    @if ($finalSmReview)
                        <x-tag :variant="$smAccepted ? 'green' : 'neutral'">
                            Keputusan SM: {{ $smAccepted ? 'Diterima' : 'Tidak diterima' }}
                        </x-tag>
                    @endif
                </div>
                <p id="publication-help" class="mt-2 max-w-prose text-sm leading-6 text-muted">Pesan ini akan ditampilkan kepada pelamar bersama keputusan akhir Senior Manager. Pastikan isi pesan selaras dengan keputusan di atas. Minimal 10 dan maksimal 5.000 karakter.</p>
                <form action="{{ route('staff.publish', $application) }}" method="POST" class="mt-5 max-w-xl space-y-4">
                    @csrf
                    <div>
                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                            <label for="public_message" class="text-sm font-medium text-ink">Pesan untuk pelamar (wajib)</label>
                            <button type="button" id="fill-publish-template" class="text-xs font-medium text-primary hover:underline underline-offset-4">Isi template pesan resmi</button>
                        </div>
                        <textarea id="public_message" name="public_message" rows="5" required minlength="10" maxlength="5000" data-template="{{ $suggestedMessage }}" class="form-input w-full" aria-describedby="publication-help{{ $errors->has('public_message') ? ' publication-error' : '' }}" @error('public_message') aria-invalid="true" @enderror>{{ old('public_message') }}</textarea>
                        @error('public_message')<p id="publication-error" class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                    </div>
                    <x-button type="submit" variant="primary">Publikasikan kepada pelamar</x-button>
                </form>
            </section>
            <script>
                document.getElementById('fill-publish-template')?.addEventListener('click', function () {
                    var box = document.getElementById('public_message');
                    if (box) {
                        box.value = box.getAttribute('data-template') || '';
                        box.focus();
                    }
                });
            </script>
        @endif

        <div class="card divide-y divide-line overflow-hidden">
            <section class="p-5 sm:p-6" aria-labelledby="history-heading">
                <h2 id="history-heading" class="text-[15px] font-semibold text-ink">Riwayat tinjauan</h2>
                <p class="mt-1 text-xs text-muted">Catatan peninjauan yang tersimpan untuk lamaran ini.</p>
                <ol class="mt-4 divide-y divide-line/80">
                    @forelse ($reviews as $review)
                        <li class="py-3.5 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-ink">{{ $reviewStageLabels[$review->stage] ?? $review->stage }} · {{ $review->reviewer_name ?? 'Peninjau tidak tersedia' }}</h3>
                                <div class="flex items-center gap-2">
                                    <x-tag variant="neutral">{{ $review->outcome ? ($outcomeLabels[$review->outcome] ?? $review->outcome) : ($reviewStatusLabels[$review->status] ?? $review->status) }}</x-tag>
                                    @if ($review->acted_at)<span class="text-xs tabular-nums text-muted">{{ \Illuminate\Support\Carbon::parse($review->acted_at)->locale('id')->translatedFormat('d M Y, H:i') }}</span>@endif
                                </div>
                            </div>
                            @if ($review->note_internal)<p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-ink/90">{{ $review->note_internal }}</p>@endif
                        </li>
                    @empty
                        <li class="text-sm leading-6 text-muted">Belum ada tinjauan pada pengiriman ini.</li>
                    @endforelse
                </ol>
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="events-heading">
                <h2 id="events-heading" class="text-[15px] font-semibold text-ink">Log aktivitas</h2>
                <ol class="mt-4 divide-y divide-line/80">
                    @forelse ($events as $event)
                        <li class="flex flex-wrap justify-between gap-3 py-3 text-sm first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="break-words font-medium text-ink">{{ match ($event->event_type) {
                                    'application.submitted' => 'Lamaran dikirim',
                                    'review.assigned' => 'Lolos administrasi & diteruskan ke Manager',
                                    'revision.requested' => 'Diminta revisi oleh SDM',
                                    'review.completed' => 'Penilaian / approval disimpan',
                                    'decision.published' => 'Keputusan dipublikasikan',
                                    'application.withdrawn' => 'Lamaran ditarik',
                                    'staff.note' => 'Catatan internal ditambahkan',
                                    default => $event->event_type,
                                } }}</p>
                                <p class="mt-0.5 break-words text-xs text-muted">{{ $event->actor_name ?? 'Sistem' }}</p>
                            </div>
                            <span class="text-xs tabular-nums text-muted">{{ \Illuminate\Support\Carbon::parse($event->occurred_at)->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                        </li>
                    @empty
                        <li class="text-sm leading-6 text-muted">Belum ada aktivitas yang tercatat.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</div>
@endsection
