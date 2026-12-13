@extends('layouts.app')

@section('back')
    <a href="{{ route('staff.requests.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke permintaan magang
    </a>
@endsection

@section('title', 'Ajukan kebutuhan magang')

@section('content')
@php
    $positionMode = old('position_mode', 'new');
    $defaultPeriodId = (string) old('period_id', $periods->first()?->id);
    $defaultUnitId = (string) old('org_unit_id', $units->first()?->id);
    $defaultCount = max(1, min(50, (int) old('requested_count', 2)));
    $defaultUnitName = $units->firstWhere('id', (int) $defaultUnitId)?->name ?? ($units->first()?->name ?? 'Unit Anda');
    $defaultPeriodTitle = $periods->firstWhere('id', (int) $defaultPeriodId)?->title ?? ($periods->first()?->title ?? 'Periode aktif');
    $quickCriteria = [
        'Mahasiswa aktif D3/D4/S1',
        'Minimal semester 5',
        'Magang minimal 3 bulan (WFO)',
        'Mampu bekerja dalam tim',
    ];
@endphp
<div class="mx-auto max-w-content px-4 pb-14 sm:px-6">
    @include('staff._notices')

    <form method="POST" action="{{ route('staff.requests.store') }}" id="intern-request-form" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.55fr)_320px]">
        @csrf

        {{-- Kolom kiri: 3 bagian terstruktur --}}
        <div class="min-w-0 space-y-6">
            {{-- 1. Posisi & penempatan --}}
            <section class="card p-5 sm:p-6" aria-labelledby="step-1-heading">
                <div class="flex items-center gap-2.5 border-b border-line pb-3.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white">1</span>
                    <h2 id="step-1-heading" class="text-[15px] font-semibold text-ink">Posisi &amp; penempatan</h2>
                </div>

                <div class="mt-5 space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="min-w-0">
                            <label for="org_unit_id" class="mb-1.5 block text-sm font-medium text-ink">Unit</label>
                            @if ($units->count() === 1)
                                <input type="hidden" name="org_unit_id" id="org_unit_id" value="{{ $units->first()->id }}" data-unit-name="{{ $units->first()->name }}">
                                <div class="flex min-h-[38px] items-center rounded-lg border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink">
                                    <span class="truncate">{{ $units->first()->name }}</span>
                                </div>
                            @else
                                <select id="org_unit_id" name="org_unit_id" class="form-input" required>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" @selected($defaultUnitId === (string) $unit->id)>{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('org_unit_id')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                        </div>

                        <div class="min-w-0">
                            <label for="period_id" class="mb-1.5 block text-sm font-medium text-ink">Periode</label>
                            <select id="period_id" name="period_id" class="form-input" required>
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}"
                                            data-period-title="{{ $period->title }}"
                                            @selected($defaultPeriodId === (string) $period->id)>
                                        {{ $period->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('period_id')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <fieldset class="min-w-0">
                        <legend class="mb-2 text-sm font-medium text-ink">Jenis posisi</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label data-mode-card="new"
                                   class="flex cursor-pointer items-center gap-2.5 rounded-lg border px-3.5 py-2.5 transition-colors {{ $positionMode === 'new' ? 'border-primary bg-primary-soft/60' : 'border-line bg-paper hover:border-ink/30' }}">
                                <input type="radio" name="position_mode" value="new" @checked($positionMode === 'new') data-position-toggle class="border-line text-primary focus:ring-primary">
                                <span class="text-sm font-medium text-ink">Buat posisi baru</span>
                            </label>

                            <label data-mode-card="existing"
                                   class="flex cursor-pointer items-center gap-2.5 rounded-lg border px-3.5 py-2.5 transition-colors {{ $positionMode === 'existing' ? 'border-primary bg-primary-soft/60' : 'border-line bg-paper hover:border-ink/30' }}">
                                <input type="radio" name="position_mode" value="existing" @checked($positionMode === 'existing') data-position-toggle class="border-line text-primary focus:ring-primary">
                                <span class="text-sm font-medium text-ink">Pilih dari daftar</span>
                            </label>
                        </div>

                        <div id="position-new-wrap" class="mt-4 min-w-0 {{ $positionMode === 'new' ? '' : 'hidden' }}">
                            <label for="new_position_title" class="mb-1.5 block text-sm font-medium text-ink">Nama posisi <span class="text-primary">*</span></label>
                            <input id="new_position_title"
                                   type="text"
                                   name="new_position_title"
                                   value="{{ old('new_position_title') }}"
                                   maxlength="160"
                                   placeholder="Contoh: Data Analyst"
                                   class="form-input">
                            @error('new_position_title')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                        </div>

                        <div id="position-existing-wrap" class="mt-4 min-w-0 {{ $positionMode === 'existing' ? '' : 'hidden' }}">
                            <label for="position_id" class="mb-1.5 block text-sm font-medium text-ink">Daftar posisi <span class="text-primary">*</span></label>
                            <select id="position_id" name="position_id" class="form-input">
                                <option value="">Pilih posisi</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}"
                                            data-position-title="{{ $position->title }}"
                                            @selected((string) old('position_id') === (string) $position->id)>
                                        {{ $position->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('position_id')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                        </div>
                    </fieldset>

                    <div class="border-t border-line pt-5">
                        <label for="requested_count" class="mb-2 block text-sm font-medium text-ink">Jumlah peserta <span class="text-primary">*</span></label>
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="inline-flex items-center overflow-hidden rounded-lg border border-line bg-paper">
                                <button type="button" data-count-step="-1" class="flex h-[38px] w-10 items-center justify-center text-base font-medium text-ink transition-colors hover:bg-surface" aria-label="Kurangi jumlah">−</button>
                                <input id="requested_count"
                                       type="number"
                                       name="requested_count"
                                       min="1"
                                       max="50"
                                       value="{{ $defaultCount }}"
                                       required
                                       class="h-[38px] w-14 border-0 border-x border-line bg-paper p-0 text-center text-sm font-semibold tabular-nums text-ink focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                <button type="button" data-count-step="1" class="flex h-[38px] w-10 items-center justify-center text-base font-medium text-ink transition-colors hover:bg-surface" aria-label="Tambah jumlah">+</button>
                            </div>
                            <span class="text-sm text-muted">peserta</span>
                            <div class="flex flex-wrap items-center gap-1.5 sm:ml-2">
                                @foreach ([1, 2, 3, 5] as $preset)
                                    <button type="button"
                                            data-count-preset="{{ $preset }}"
                                            class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-semibold tabular-nums text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                                        {{ $preset }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        @error('requested_count')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            {{-- 2. Kriteria peserta --}}
            <section class="card p-5 sm:p-6" aria-labelledby="step-2-heading">
                <div class="flex items-center gap-2.5 border-b border-line pb-3.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white">2</span>
                    <h2 id="step-2-heading" class="text-[15px] font-semibold text-ink">Kriteria peserta</h2>
                </div>

                <div class="mt-5 space-y-4">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($quickCriteria as $chip)
                            <button type="button"
                                    data-append-criteria="{{ $chip }}"
                                    class="inline-flex items-center rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                                + {{ $chip }}
                            </button>
                        @endforeach
                    </div>

                    <div class="min-w-0">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="criteria" class="text-sm font-medium text-ink">Rincian kriteria <span class="text-primary">*</span></label>
                            <span id="criteria-counter" class="text-xs tabular-nums text-muted">0 / 2.000</span>
                        </div>
                        <textarea id="criteria"
                                  name="criteria"
                                  rows="4"
                                  maxlength="2000"
                                  required
                                  placeholder="Jurusan, jenjang, dan keahlian dasar"
                                  class="form-input">{{ old('criteria') }}</textarea>
                        @error('criteria')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            {{-- 3. Lingkup tugas --}}
            <section class="card p-5 sm:p-6" aria-labelledby="step-3-heading">
                <div class="flex items-center gap-2.5 border-b border-line pb-3.5">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white">3</span>
                    <h2 id="step-3-heading" class="text-[15px] font-semibold text-ink">Lingkup tugas</h2>
                </div>

                <div class="mt-5 min-w-0">
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="duties" class="text-sm font-medium text-ink">Deskripsi tugas <span class="text-primary">*</span></label>
                        <span id="duties-counter" class="text-xs tabular-nums text-muted">0 / 3.000</span>
                    </div>
                    <textarea id="duties"
                              name="duties"
                              rows="4"
                              maxlength="3000"
                              required
                              placeholder="Tugas utama peserta selama magang"
                              class="form-input">{{ old('duties') }}</textarea>
                    @error('duties')<p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>@enderror
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                    <x-button :href="route('staff.requests.index')">Batal</x-button>
                    <x-button type="submit" variant="primary">
                        Kirim ke HR / SDM
                        <x-icon name="arrow-right" :size="16" />
                    </x-button>
                </div>
            </section>
        </div>

        {{-- Kolom kanan: Pratinjau & Alur ringkas --}}
        <aside class="min-w-0 space-y-5 lg:sticky lg:top-20">
            <section class="card overflow-hidden" aria-labelledby="preview-heading">
                <div class="flex items-center justify-between border-b border-line bg-surface px-5 py-3">
                    <h2 id="preview-heading" class="text-xs font-semibold uppercase tracking-wider text-muted">Pratinjau</h2>
                    <x-tag variant="warning">Menunggu SDM</x-tag>
                </div>
                <div class="space-y-4 p-5">
                    <div class="min-w-0">
                        <p id="preview-title" class="break-words text-base font-semibold text-ink">Belum diisi</p>
                        <p id="preview-meta" class="mt-1 break-words text-xs text-muted">{{ $defaultUnitName }} · {{ $defaultPeriodTitle }}</p>
                    </div>

                    <div class="flex items-center justify-between rounded-lg bg-surface px-3.5 py-2.5 text-sm">
                        <span class="text-muted">Kuota</span>
                        <span id="preview-count" class="font-semibold tabular-nums text-ink">{{ $defaultCount }} peserta</span>
                    </div>

                    <div class="border-t border-line pt-3">
                        <p class="text-xs font-semibold text-muted">Kriteria</p>
                        <p id="preview-criteria" class="mt-1 line-clamp-3 break-words whitespace-pre-line text-xs leading-5 text-ink">—</p>
                    </div>

                    <div class="border-t border-line pt-3">
                        <p class="text-xs font-semibold text-muted">Tugas</p>
                        <p id="preview-duties" class="mt-1 line-clamp-3 break-words whitespace-pre-line text-xs leading-5 text-ink">—</p>
                    </div>
                </div>
            </section>

            <section class="card p-5" aria-labelledby="flow-heading">
                <h2 id="flow-heading" class="text-sm font-semibold text-ink">Alur proses</h2>
                <ol class="mt-3.5 space-y-3 text-xs font-medium text-ink">
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-primary font-semibold text-primary">1</span>
                        <span>Masuk ke HR / SDM</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-primary font-semibold text-primary">2</span>
                        <span>Lowongan diterbitkan</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-primary font-semibold text-primary">3</span>
                        <span>Seleksi &amp; approval</span>
                    </li>
                </ol>
            </section>
        </aside>
    </form>
</div>

<script>
    (function () {
        var newWrap = document.getElementById('position-new-wrap');
        var existingWrap = document.getElementById('position-existing-wrap');
        var newTitleInput = document.getElementById('new_position_title');
        var positionSelect = document.getElementById('position_id');
        var unitField = document.getElementById('org_unit_id');
        var periodSelect = document.getElementById('period_id');
        var countInput = document.getElementById('requested_count');
        var criteriaInput = document.getElementById('criteria');
        var dutiesInput = document.getElementById('duties');

        var previewTitle = document.getElementById('preview-title');
        var previewMeta = document.getElementById('preview-meta');
        var previewCount = document.getElementById('preview-count');
        var previewCriteria = document.getElementById('preview-criteria');
        var previewDuties = document.getElementById('preview-duties');
        var criteriaCounter = document.getElementById('criteria-counter');
        var dutiesCounter = document.getElementById('duties-counter');

        function currentMode() {
            var checked = document.querySelector('input[name="position_mode"]:checked');
            return checked ? checked.value : 'new';
        }

        function syncModeCards() {
            var mode = currentMode();
            newWrap.classList.toggle('hidden', mode !== 'new');
            existingWrap.classList.toggle('hidden', mode !== 'existing');
            document.querySelectorAll('[data-mode-card]').forEach(function (card) {
                var active = card.getAttribute('data-mode-card') === mode;
                card.classList.toggle('border-primary', active);
                card.classList.toggle('bg-primary-soft/60', active);
                card.classList.toggle('border-line', !active);
                card.classList.toggle('bg-paper', !active);
            });
            syncPreview();
        }

        function syncPreview() {
            var mode = currentMode();
            var title = '';
            if (mode === 'new') {
                title = (newTitleInput.value || '').trim();
            } else if (positionSelect.selectedIndex > 0) {
                var opt = positionSelect.options[positionSelect.selectedIndex];
                title = opt.getAttribute('data-position-title') || opt.text;
            }
            previewTitle.textContent = title || 'Belum diisi';

            var unitName = unitField.tagName === 'SELECT'
                ? unitField.options[unitField.selectedIndex].text
                : (unitField.getAttribute('data-unit-name') || 'Unit Anda');
            var periodOpt = periodSelect.options[periodSelect.selectedIndex];
            var periodTitle = periodOpt ? (periodOpt.getAttribute('data-period-title') || periodOpt.text) : '';
            previewMeta.textContent = unitName + (periodTitle ? ' · ' + periodTitle : '');

            var count = Math.max(1, Math.min(50, parseInt(countInput.value || '1', 10) || 1));
            previewCount.textContent = count + ' peserta';

            var criteriaVal = (criteriaInput.value || '').trim();
            var dutiesVal = (dutiesInput.value || '').trim();
            previewCriteria.textContent = criteriaVal || '—';
            previewDuties.textContent = dutiesVal || '—';

            criteriaCounter.textContent = criteriaInput.value.length.toLocaleString('id-ID') + ' / 2.000';
            dutiesCounter.textContent = dutiesInput.value.length.toLocaleString('id-ID') + ' / 3.000';
        }

        document.querySelectorAll('[data-position-toggle]').forEach(function (radio) {
            radio.addEventListener('change', syncModeCards);
        });

        document.querySelectorAll('[data-count-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var step = parseInt(btn.getAttribute('data-count-step'), 10);
                var current = parseInt(countInput.value || '1', 10) || 1;
                countInput.value = Math.max(1, Math.min(50, current + step));
                syncPreview();
            });
        });

        document.querySelectorAll('[data-count-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                countInput.value = btn.getAttribute('data-count-preset');
                syncPreview();
            });
        });

        document.querySelectorAll('[data-append-criteria]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var snippet = btn.getAttribute('data-append-criteria');
                var current = criteriaInput.value.trim();
                if (current.toLowerCase().indexOf(snippet.toLowerCase()) === -1) {
                    criteriaInput.value = current ? current + '\n- ' + snippet : '- ' + snippet;
                }
                criteriaInput.focus();
                syncPreview();
            });
        });

        [newTitleInput, positionSelect, unitField, periodSelect, countInput, criteriaInput, dutiesInput].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', syncPreview);
            el.addEventListener('change', syncPreview);
        });

        syncModeCards();
    })();
</script>
@endsection
