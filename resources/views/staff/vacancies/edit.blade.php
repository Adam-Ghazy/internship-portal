@extends('layouts.app')

@section('back')
    <a href="{{ route('staff.vacancies.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke lowongan magang
    </a>
@endsection

@section('title', 'Kelola lowongan: ' . ($vacancy->position?->title ?? $vacancy->slug))

@section('subtitle')
    {{ $vacancy->orgUnit?->name ?? 'Unit tidak tersedia' }} · {{ $vacancy->period?->title ?? 'Periode tidak tersedia' }} · Perubahan akan langsung disinkronkan ke landing page &amp; katalog publik.
@endsection

@section('actions')
    @if ($vacancy->status === 'published')
        <x-button :href="route('vacancies.show', $vacancy->slug)">Lihat halaman publik</x-button>
    @endif
@endsection

@section('content')
@php
    $oldRequirements = old('requirements');
    if (is_array($oldRequirements)) {
        $requirementRows = array_values($oldRequirements);
    } else {
        $requirementRows = $vacancy->requirements->map(fn ($r) => [
            'label' => $r->label,
            'description' => $r->description,
        ])->all();
    }
    if ($requirementRows === []) {
        $requirementRows = [
            ['label' => 'Jurusan', 'description' => ''],
            ['label' => 'Jenjang pendidikan', 'description' => ''],
            ['label' => 'Durasi', 'description' => ''],
        ];
    }
    $checkedDocIds = collect(old('document_type_ids', $selectedDocIds))->map(fn ($id) => (int) $id)->all();
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    <div class="grid items-start gap-6 lg:grid-cols-12">
        <form action="{{ route('staff.vacancies.update', $vacancy->id) }}" method="POST" class="card space-y-6 p-5 sm:p-6 lg:col-span-8">
            @csrf
            @method('PATCH')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="vacancy-status" class="mb-1.5 block text-sm font-medium text-ink">Status tayang publik</label>
                    <select id="vacancy-status" name="status" class="form-input" required>
                        <option value="published" @selected(old('status', $vacancy->status) === 'published')>Tayang di landing page &amp; katalog</option>
                        <option value="closed" @selected(old('status', $vacancy->status) === 'closed')>Ditutup (sembunyikan dari landing page)</option>
                    </select>
                    @error('status')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="vacancy-quota" class="mb-1.5 block text-sm font-medium text-ink">Kuota peserta</label>
                    <input id="vacancy-quota" type="number" name="quota" min="{{ max(1, $acceptedCount) }}" max="100" required value="{{ old('quota', $vacancy->quota) }}" class="form-input">
                    <p class="mt-1 text-xs text-muted">Sudah diterima: {{ $acceptedCount }} peserta · Pelamar masuk: {{ $applicantsCount }}</p>
                    @error('quota')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="vacancy-starts" class="mb-1.5 block text-sm font-medium text-ink">Tanggal mulai pelaksanaan</label>
                    <input id="vacancy-starts" type="date" name="starts_on" required value="{{ old('starts_on', $vacancy->starts_on?->format('Y-m-d')) }}" class="form-input">
                    @error('starts_on')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="vacancy-ends" class="mb-1.5 block text-sm font-medium text-ink">Tanggal selesai pelaksanaan</label>
                    <input id="vacancy-ends" type="date" name="ends_on" required value="{{ old('ends_on', $vacancy->ends_on?->format('Y-m-d')) }}" class="form-input">
                    @error('ends_on')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="vacancy-description" class="mb-1.5 block text-sm font-medium text-ink">Tentang posisi &amp; lingkup tugas</label>
                <textarea id="vacancy-description" name="description" rows="4" required minlength="10" maxlength="3000" class="form-input w-full">{{ old('description', $vacancy->description) }}</textarea>
                @error('description')<p class="mt-1.5 text-xs text-primary-hover">{{ $message }}</p>@enderror
            </div>

            <div class="border-t border-line pt-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Persyaratan posisi</h2>
                        <p class="mt-0.5 text-xs text-muted">Ditampilkan sebagai ringkasan kriteria pada kartu landing page dan halaman detail.</p>
                    </div>
                    <x-button type="button" id="add-requirement-row" size="sm">+ Tambah baris</x-button>
                </div>

                <div id="requirements-list" class="mt-3.5 space-y-2.5">
                    @foreach ($requirementRows as $idx => $row)
                        <div class="requirement-row grid gap-2 sm:grid-cols-[minmax(0,0.45fr)_minmax(0,1fr)_auto]">
                            <input type="text" name="requirements[{{ $idx }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="80" placeholder="Contoh: Jurusan" class="form-input">
                            <input type="text" name="requirements[{{ $idx }}][description]" value="{{ $row['description'] ?? '' }}" maxlength="500" placeholder="Contoh: Teknik Informatika / Sistem Informasi" class="form-input">
                            <x-button type="button" class="remove-requirement-row" size="sm">Hapus</x-button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-line pt-5">
                <h2 class="text-sm font-semibold text-ink">Dokumen wajib pelamar (PDF)</h2>
                <p class="mt-0.5 text-xs text-muted">Pilih dokumen PDF yang harus diunggah pelamar sebelum dapat mengirimkan lamaran.</p>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($documentTypes as $docType)
                        <label class="flex items-center gap-2.5 rounded-lg border border-line bg-surface/50 px-3.5 py-2.5 text-sm text-ink">
                            <input type="checkbox" name="document_type_ids[]" value="{{ $docType->id }}" @checked(in_array($docType->id, $checkedDocIds, true)) class="h-4 w-4 rounded border-line text-primary focus:ring-primary">
                            <span>{{ $docType->label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-5">
                <x-button :href="route('staff.vacancies.index')">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan &amp; sinkronkan ke publik</x-button>
            </div>
        </form>

        <aside class="card space-y-4 p-5 lg:col-span-4">
            <h2 class="text-sm font-semibold text-ink">Informasi lowongan</h2>
            <dl class="divide-y divide-line/80 text-sm">
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Posisi</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $vacancy->position?->title }} ({{ $vacancy->position?->code }})</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Unit kerja</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $vacancy->orgUnit?->name }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">Periode pendaftaran</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $vacancy->period?->title }}</dd>
                    @if ($vacancy->period)
                        <dd class="mt-0.5 text-xs tabular-nums text-muted">
                            {{ $vacancy->period->opens_at->locale('id')->translatedFormat('d M Y') }} – {{ $vacancy->period->closes_at->locale('id')->translatedFormat('d M Y') }}
                        </dd>
                    @endif
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-muted">URL publik</dt>
                    <dd class="mt-0.5 break-all font-mono text-xs text-ink/85">/posisi/{{ $vacancy->slug }}</dd>
                </div>
                <div class="pt-2.5">
                    <dt class="text-xs text-muted">Keterisian kuota</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-ink">{{ $acceptedCount }} / {{ $vacancy->quota }} peserta diterima</dd>
                    <dd class="mt-0.5 text-xs text-muted">{{ $applicantsCount }} pelamar aktif masuk</dd>
                </div>
            </dl>
        </aside>
    </div>
</div>

<script>
(function () {
    var list = document.getElementById('requirements-list');
    var addBtn = document.getElementById('add-requirement-row');
    if (!list || !addBtn) return;

    function reindex() {
        var rows = list.querySelectorAll('.requirement-row');
        rows.forEach(function (row, idx) {
            var inputs = row.querySelectorAll('input');
            if (inputs[0]) inputs[0].name = 'requirements[' + idx + '][label]';
            if (inputs[1]) inputs[1].name = 'requirements[' + idx + '][description]';
        });
    }

    list.addEventListener('click', function (e) {
        var btn = e.target.closest('.remove-requirement-row');
        if (!btn) return;
        var row = btn.closest('.requirement-row');
        if (row && list.querySelectorAll('.requirement-row').length > 1) {
            row.remove();
            reindex();
        } else if (row) {
            row.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
        }
    });

    addBtn.addEventListener('click', function () {
        var count = list.querySelectorAll('.requirement-row').length;
        if (count >= 10) return;
        var div = document.createElement('div');
        div.className = 'requirement-row grid gap-2 sm:grid-cols-[minmax(0,0.45fr)_minmax(0,1fr)_auto]';
        div.innerHTML =
            '<input type="text" name="requirements[' + count + '][label]" maxlength="80" placeholder="Label kriteria" class="form-input">' +
            '<input type="text" name="requirements[' + count + '][description]" maxlength="500" placeholder="Isi kriteria" class="form-input">' +
            '<button type="button" class="btn btn-sm remove-requirement-row">Hapus</button>';
        list.appendChild(div);
    });
})();
</script>
@endsection
