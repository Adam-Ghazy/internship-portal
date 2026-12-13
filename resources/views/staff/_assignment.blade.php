@php
    $unitAssignments = $assignments->get($application->vacancy?->org_unit_id, collect());
    $managers = $unitAssignments->where('role_code', 'manager');
    $seniorManagers = $unitAssignments->where('role_code', 'sm');
    $formPrefix = 'assignment-' . $application->id;
    $isOldAssignment = (string) old('_application_id') === (string) $application->id;
@endphp
@if ($managers->isEmpty() || $seniorManagers->isEmpty())
    <p class="text-sm leading-6 text-muted">Belum dapat diteruskan. Unit ini memerlukan Manager dan Senior Manager dengan penugasan aktif.</p>
@else
    <form method="POST" action="{{ route('staff.assign', $application) }}" class="space-y-4">
        @csrf
        <input type="hidden" name="_application_id" value="{{ $application->id }}">
        @foreach (['manager_assignment_id' => ['Manager penilai', $managers], 'sm_assignment_id' => ['Senior Manager pemberi approval', $seniorManagers]] as $field => [$label, $options])
            <div>
                <label for="{{ $formPrefix }}-{{ $field }}" class="mb-1.5 block text-sm font-medium text-ink">{{ $label }} <span class="text-muted">(wajib)</span></label>
                <select id="{{ $formPrefix }}-{{ $field }}" name="{{ $field }}" class="form-input w-full" required @if ($isOldAssignment && $errors->has($field)) aria-invalid="true" aria-describedby="{{ $formPrefix }}-{{ $field }}-error" @endif>
                    <option value="">Pilih {{ strtolower($label) }}</option>
                    @foreach ($options as $assignment)
                        <option value="{{ $assignment->id }}" @selected($isOldAssignment && (string) old($field) === (string) $assignment->id)>{{ $assignment->user?->name ?? 'Nama staf tidak tersedia' }}</option>
                    @endforeach
                </select>
                @if ($isOldAssignment && $errors->has($field))
                    <p id="{{ $formPrefix }}-{{ $field }}-error" class="mt-2 text-sm text-primary-hover">{{ $errors->first($field) }}</p>
                @endif
            </div>
        @endforeach
        <div>
            <label for="{{ $formPrefix }}-screening_note" class="mb-1.5 block text-sm font-medium text-ink">Catatan administrasi SDM <span class="text-muted">(opsional)</span></label>
            <textarea id="{{ $formPrefix }}-screening_note" name="screening_note" rows="3" maxlength="5000" placeholder="Contoh: Berkas lengkap, IPK dan jurusan sesuai kualifikasi unit. Mohon penilaian Manager." class="form-input w-full">{{ $isOldAssignment ? old('screening_note') : '' }}</textarea>
            @if ($isOldAssignment && $errors->has('screening_note'))
                <p class="mt-2 text-sm text-primary-hover">{{ $errors->first('screening_note') }}</p>
            @endif
        </div>
        <x-button type="submit" variant="primary" size="sm">Lolos administrasi &amp; teruskan ke Manager</x-button>
    </form>
@endif
