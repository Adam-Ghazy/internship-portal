@php
    $education = $education ?? [];
    $template = $template ?? false;
    $institutionTypes = $institutionTypes ?? \App\Http\Controllers\ApplicantDashboardController::INSTITUTION_TYPES;
    $fieldPrefix = 'educations.'.$index.'.';
    $idPrefix = 'education-'.$index.'-';
    $selectedInstitution = (string) ($education['institution_id'] ?? ($institutions->isEmpty() ? '__other__' : ''));
    $isOtherInstitution = $selectedInstitution === '__other__';
@endphp
<fieldset data-education-row class="min-w-0 rounded-lg border border-line bg-surface/50 p-4 sm:p-5">
    <div class="flex items-center justify-between gap-3">
        <legend class="text-sm font-semibold text-ink">Pendidikan <span data-education-number>{{ $number }}</span></legend>
        <button type="button" data-remove-education aria-label="Hapus pendidikan {{ $number }}" class="text-xs font-medium text-muted transition-colors hover:text-primary">
            Hapus baris
        </button>
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="{{ $idPrefix }}institution_id" class="mb-1.5 block text-sm font-medium text-ink">Institusi / kampus / sekolah <span aria-hidden="true" class="text-primary">*</span></label>
            <select id="{{ $idPrefix }}institution_id" name="educations[{{ $index }}][institution_id]" required data-institution-select class="form-input"
                aria-invalid="{{ ! $template && $errors->has($fieldPrefix.'institution_id') ? 'true' : 'false' }}"
                @if (! $template && $errors->has($fieldPrefix.'institution_id')) aria-describedby="{{ $idPrefix }}institution_id-error" @endif>
                @if ($institutions->isNotEmpty())
                    <option value="">Pilih institusi</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}" @selected($selectedInstitution === (string) $institution->id)>{{ $institution->name }}</option>
                    @endforeach
                @endif
                <option value="__other__" @selected($isOtherInstitution)>+ Tulis nama institusi lainnya</option>
            </select>
            @if (! $template && $errors->has($fieldPrefix.'institution_id'))
                <p id="{{ $idPrefix }}institution_id-error" class="mt-1.5 text-sm text-primary-hover">{{ $errors->first($fieldPrefix.'institution_id') }}</p>
            @endif
        </div>

        <div data-custom-institution class="grid gap-4 sm:col-span-2 sm:grid-cols-3" @if (! $isOtherInstitution) hidden @endif>
            <div class="sm:col-span-2">
                <label for="{{ $idPrefix }}custom_institution_name" class="mb-1.5 block text-sm font-medium text-ink">Nama institusi <span aria-hidden="true" class="text-primary">*</span></label>
                <input id="{{ $idPrefix }}custom_institution_name" name="educations[{{ $index }}][custom_institution_name]" type="text" maxlength="200" data-custom-institution-input @if ($isOtherInstitution) required @endif value="{{ $education['custom_institution_name'] ?? '' }}" placeholder="Contoh: Politeknik Negeri Madiun" class="form-input"
                    aria-invalid="{{ ! $template && $errors->has($fieldPrefix.'custom_institution_name') ? 'true' : 'false' }}"
                    @if (! $template && $errors->has($fieldPrefix.'custom_institution_name')) aria-describedby="{{ $idPrefix }}custom_institution_name-error" @endif>
                @if (! $template && $errors->has($fieldPrefix.'custom_institution_name'))
                    <p id="{{ $idPrefix }}custom_institution_name-error" class="mt-1.5 text-sm text-primary-hover">{{ $errors->first($fieldPrefix.'custom_institution_name') }}</p>
                @endif
            </div>
            <div>
                <label for="{{ $idPrefix }}custom_institution_type" class="mb-1.5 block text-sm font-medium text-ink">Jenis institusi</label>
                <select id="{{ $idPrefix }}custom_institution_type" name="educations[{{ $index }}][custom_institution_type]" class="form-input">
                    @foreach ($institutionTypes as $typeCode => $typeLabel)
                        <option value="{{ $typeCode }}" @selected(($education['custom_institution_type'] ?? 'university') === $typeCode)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="{{ $idPrefix }}education_level" class="mb-1.5 block text-sm font-medium text-ink">Jenjang <span aria-hidden="true" class="text-primary">*</span></label>
            <select id="{{ $idPrefix }}education_level" name="educations[{{ $index }}][education_level]" required class="form-input"
                aria-invalid="{{ ! $template && $errors->has($fieldPrefix.'education_level') ? 'true' : 'false' }}"
                @if (! $template && $errors->has($fieldPrefix.'education_level')) aria-describedby="{{ $idPrefix }}education_level-error" @endif>
                <option value="">Pilih jenjang</option>
                @foreach ($educationLevels as $level)
                    <option value="{{ $level }}" @selected(($education['education_level'] ?? '') === $level)>{{ $level }}</option>
                @endforeach
            </select>
            @if (! $template && $errors->has($fieldPrefix.'education_level'))
                <p id="{{ $idPrefix }}education_level-error" class="mt-1.5 text-sm text-primary-hover">{{ $errors->first($fieldPrefix.'education_level') }}</p>
            @endif
        </div>
        <div>
            <label for="{{ $idPrefix }}major" class="mb-1.5 block text-sm font-medium text-ink">Jurusan / program studi <span aria-hidden="true" class="text-primary">*</span></label>
            <input id="{{ $idPrefix }}major" name="educations[{{ $index }}][major]" type="text" maxlength="160" required value="{{ $education['major'] ?? '' }}" placeholder="Contoh: Teknik Informatika" class="form-input"
                aria-invalid="{{ ! $template && $errors->has($fieldPrefix.'major') ? 'true' : 'false' }}"
                @if (! $template && $errors->has($fieldPrefix.'major')) aria-describedby="{{ $idPrefix }}major-error" @endif>
            @if (! $template && $errors->has($fieldPrefix.'major'))
                <p id="{{ $idPrefix }}major-error" class="mt-1.5 text-sm text-primary-hover">{{ $errors->first($fieldPrefix.'major') }}</p>
            @endif
        </div>
        <div class="sm:col-span-2">
            <label for="{{ $idPrefix }}is_active" class="mb-1.5 block text-sm font-medium text-ink">Status pendidikan <span aria-hidden="true" class="text-primary">*</span></label>
            <select id="{{ $idPrefix }}is_active" name="educations[{{ $index }}][is_active]" required class="form-input"
                aria-invalid="{{ ! $template && $errors->has($fieldPrefix.'is_active') ? 'true' : 'false' }}"
                @if (! $template && $errors->has($fieldPrefix.'is_active')) aria-describedby="{{ $idPrefix }}is_active-error" @endif>
                <option value="1" @selected((string) ($education['is_active'] ?? '1') === '1')>Masih menempuh pendidikan</option>
                <option value="0" @selected(in_array($education['is_active'] ?? '1', [false, 0, '0'], true))>Sudah selesai / lulus</option>
            </select>
            @if (! $template && $errors->has($fieldPrefix.'is_active'))
                <p id="{{ $idPrefix }}is_active-error" class="mt-1.5 text-sm text-primary-hover">{{ $errors->first($fieldPrefix.'is_active') }}</p>
            @endif
        </div>
        @foreach (['grade' => 'Nilai / IPK', 'grade_scale' => 'Skala nilai'] as $field => $label)
            <div>
                <label for="{{ $idPrefix.$field }}" class="mb-1.5 block text-sm font-medium text-ink">{{ $label }} <span class="font-normal text-muted">(opsional)</span></label>
                <input id="{{ $idPrefix.$field }}" name="educations[{{ $index }}][{{ $field }}]" type="number" step="0.01" min="{{ $field === 'grade' ? '0' : '0.01' }}" max="9999.99" inputmode="decimal" value="{{ $education[$field] ?? '' }}" placeholder="{{ $field === 'grade' ? '3.75' : '4.00' }}" class="form-input"
                    aria-invalid="{{ ! $template && $errors->has($fieldPrefix.$field) ? 'true' : 'false' }}"
                    aria-describedby="{{ $idPrefix }}grade-hint{{ ! $template && $errors->has($fieldPrefix.$field) ? ' '.$idPrefix.$field.'-error' : '' }}">
                @if (! $template && $errors->has($fieldPrefix.$field))
                    <p id="{{ $idPrefix.$field }}-error" class="mt-1.5 text-sm text-primary-hover">{{ $errors->first($fieldPrefix.$field) }}</p>
                @endif
            </div>
        @endforeach
    </div>
    <p id="{{ $idPrefix }}grade-hint" class="mt-3 text-xs leading-5 text-muted">Kosongkan keduanya jika belum ada nilai. Jika diisi, masukkan nilai dan skalanya, misalnya 3.50 dari 4.00 atau 85 dari 100.</p>
</fieldset>
