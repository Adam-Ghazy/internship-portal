@extends('layouts.app')

@section('back')
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke Dashboard
    </a>
@endsection

@section('title', 'Profil & pendidikan')

@section('subtitle')
    Lengkapi identitas kontak dan riwayat pendidikan Anda sebelum melamar lowongan magang. Data ini otomatis terisi pada setiap lamaran baru.
@endsection

@section('actions')
    <x-button :href="route('vacancies.index')">
        <x-icon name="briefcase" :size="15" />
        Cari lowongan
    </x-button>
@endsection

@section('content')
@php
    $recovered = old('profile_page_form') === '1';
    $educationRows = $recovered ? old('educations', []) : $educations;
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @if (session('status'))
        <div role="status" class="mb-5 flex items-start gap-2.5 rounded-card border border-success/25 bg-success-soft px-4 py-3 text-sm text-success">
            <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-card border border-primary/25 bg-primary-soft px-4 py-3.5 text-sm leading-6 text-primary-hover">
            <h2 class="font-semibold">Data belum dapat disimpan.</h2>
            <p class="mt-1 text-xs">Periksa kembali kolom yang ditandai di bawah, lalu simpan ulang.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_310px]">
        <form id="applicant-profile-form" action="{{ route('applicant.profile.update') }}" method="POST" class="card min-w-0 p-5 sm:p-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="profile_page_form" value="1">

            <section aria-labelledby="identity-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="identity-heading" class="text-lg font-semibold text-ink">Identitas &amp; kontak</h2>
                        <p class="mt-1 text-sm text-muted">Digunakan tim rekrutmen untuk menghubungi Anda selama proses seleksi.</p>
                    </div>
                    <x-tag :variant="$hasPhone ? 'green' : 'neutral'">{{ $hasPhone ? 'Lengkap' : 'Belum lengkap' }}</x-tag>
                </div>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="mb-1.5 block text-sm font-medium text-ink">Nama lengkap <span aria-hidden="true" class="text-primary">*</span></label>
                        <input id="name" name="name" type="text" maxlength="160" required value="{{ old('name', $user->name) }}" class="form-input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                        @error('name')
                            <p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-ink">Email akun</label>
                        <input id="email" type="email" value="{{ $user->email }}" disabled class="form-input cursor-not-allowed bg-surface text-muted">
                        <p class="mt-1.5 text-xs text-muted">Email mengikuti akun terdaftar Anda.</p>
                    </div>

                    <div>
                        <label for="phone" class="mb-1.5 block text-sm font-medium text-ink">Nomor telepon / WhatsApp <span aria-hidden="true" class="text-primary">*</span></label>
                        <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="32" required value="{{ old('phone', $profile->phone) }}" placeholder="Contoh: 081234567890" class="form-input" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" aria-describedby="phone-hint">
                        <p id="phone-hint" class="mt-1.5 text-xs text-muted">Gunakan nomor aktif yang mudah dihubungi.</p>
                        @error('phone')
                            <p class="mt-1.5 text-sm text-primary-hover">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section aria-labelledby="education-heading" class="mt-8 border-t border-line pt-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="education-heading" class="text-lg font-semibold text-ink">Riwayat pendidikan</h2>
                        <p id="education-hint" class="mt-1 text-sm text-muted">Tambahkan pendidikan yang sedang ditempuh atau pendidikan terakhir Anda.</p>
                    </div>
                    <x-tag :variant="$hasEducation ? 'green' : 'neutral'">{{ $hasEducation ? count($educations) . ' riwayat' : 'Belum diisi' }}</x-tag>
                </div>

                @error('educations')
                    <p id="educations-error" class="mt-3 text-sm text-primary-hover">{{ $message }}</p>
                @enderror

                <div id="education-rows" class="mt-5 space-y-4">
                    @foreach ($educationRows as $index => $education)
                        @include('applications._education', [
                            'index' => $index,
                            'number' => $loop->iteration,
                            'education' => $education,
                        ])
                    @endforeach
                </div>

                <div id="education-empty" class="mt-4 rounded-lg border border-dashed border-line bg-surface/60 px-5 py-6 text-center" @if (count($educationRows)) hidden @endif>
                    <p class="text-sm font-medium text-ink">Belum ada riwayat pendidikan</p>
                    <p class="mt-1 text-xs text-muted">Klik tombol di bawah untuk menambahkan kampus atau sekolah Anda.</p>
                </div>

                <div class="mt-4">
                    <x-button id="add-education" type="button" size="sm" aria-describedby="education-hint">
                        + Tambah riwayat pendidikan
                    </x-button>
                </div>
                <p id="education-announcement" role="status" class="sr-only"></p>
            </section>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6">
                <p class="text-xs leading-5 text-muted">
                    @if ($draftCount > 0)
                        Perubahan ini juga otomatis menyinkronkan {{ $draftCount }} draf lamaran Anda yang belum dikirim.
                    @else
                        Data profil tersimpan akan otomatis terisi saat Anda melamar posisi magang.
                    @endif
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <x-button :href="route('dashboard')">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan profil &amp; pendidikan</x-button>
                </div>
            </div>
        </form>

        <aside class="space-y-5 lg:sticky lg:top-20">
            <section aria-labelledby="readiness-heading" class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="readiness-heading" class="text-sm font-semibold text-ink">Kesiapan melamar</h2>
                    <x-tag :variant="$profileComplete ? 'green' : 'neutral'">
                        {{ $profileComplete ? 'Siap melamar' : 'Perlu dilengkapi' }}
                    </x-tag>
                </div>

                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success-soft text-success">
                            <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        <div>
                            <p class="font-medium text-ink">Akun terdaftar</p>
                            <p class="text-xs text-muted">{{ $user->email }}</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span @class([
                            'mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                            'bg-success-soft text-success' => $hasPhone,
                            'bg-surface text-muted ring-1 ring-inset ring-line' => ! $hasPhone,
                        ])>
                            @if ($hasPhone)
                                <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            @else
                                2
                            @endif
                        </span>
                        <div>
                            <p class="font-medium text-ink">Nomor telepon aktif</p>
                            <p class="text-xs text-muted">{{ $hasPhone ? $profile->phone : 'Wajib diisi sebelum mengirim lamaran' }}</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span @class([
                            'mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                            'bg-success-soft text-success' => $hasEducation,
                            'bg-surface text-muted ring-1 ring-inset ring-line' => ! $hasEducation,
                        ])>
                            @if ($hasEducation)
                                <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            @else
                                3
                            @endif
                        </span>
                        <div>
                            <p class="font-medium text-ink">Riwayat pendidikan</p>
                            <p class="text-xs text-muted">{{ $hasEducation ? count($educations) . ' data pendidikan tersimpan' : 'Sangat disarankan untuk seleksi unit' }}</p>
                        </div>
                    </li>
                </ul>

                @if ($profileComplete)
                    <div class="mt-4 border-t border-line pt-4">
                        <x-button :href="route('vacancies.index')" variant="primary" size="sm" full>
                            Pilih posisi magang
                            <x-icon name="arrow-right" :size="15" />
                        </x-button>
                    </div>
                @endif
            </section>

            <section class="card p-5">
                <h3 class="text-sm font-semibold text-ink">Catatan berkas</h3>
                <p class="mt-2 text-xs leading-5 text-muted">
                    Dokumen seperti KTP, CV, dan Transkrip (PDF maks. 5 MB) diunggah pada masing-masing lamaran sesuai ketentuan posisi yang Anda pilih.
                </p>
            </section>
        </aside>
    </div>
</div>

<template id="education-template">
    @include('applications._education', ['index' => '__ROW__', 'number' => '', 'education' => [], 'template' => true])
</template>

<script>
(() => {
    const rows = document.getElementById('education-rows');
    const addButton = document.getElementById('add-education');
    const announcement = document.getElementById('education-announcement');
    let nextIndex = Math.max(-1, ...[...rows.querySelectorAll('[name]')].map(field => Number(field.name.match(/^educations\[(\d+)\]/)?.[1] ?? -1))) + 1;

    const syncCustomInstitution = row => {
        const select = row.querySelector('[data-institution-select]');
        const box = row.querySelector('[data-custom-institution]');
        const input = row.querySelector('[data-custom-institution-input]');
        if (!select || !box || !input) return;
        const isOther = select.value === '__other__';
        box.hidden = !isOther;
        input.required = isOther;
    };

    const updateRows = () => {
        const educationRows = [...rows.querySelectorAll('[data-education-row]')];
        educationRows.forEach((row, index) => {
            row.querySelector('[data-education-number]').textContent = index + 1;
            row.querySelector('[data-remove-education]').setAttribute('aria-label', `Hapus pendidikan ${index + 1}`);
            syncCustomInstitution(row);
        });
        document.getElementById('education-empty').hidden = educationRows.length > 0;
    };

    rows.addEventListener('change', event => {
        const select = event.target.closest('[data-institution-select]');
        if (select) syncCustomInstitution(select.closest('[data-education-row]'));
    });

    addButton.addEventListener('click', () => {
        const fragment = document.getElementById('education-template').content.cloneNode(true);
        fragment.querySelectorAll('*').forEach(element => {
            ['id', 'name', 'for', 'aria-describedby'].forEach(attribute => {
                const value = element.getAttribute(attribute);
                if (value) element.setAttribute(attribute, value.replaceAll('__ROW__', String(nextIndex)));
            });
        });
        nextIndex += 1;
        const newRow = fragment.querySelector('[data-education-row]');
        rows.append(fragment);
        updateRows();
        const select = newRow.querySelector('[data-institution-select]');
        if (select && select.value === '__other__') {
            newRow.querySelector('[data-custom-institution-input]')?.focus();
        } else {
            select?.focus();
        }
        announcement.textContent = 'Baris pendidikan ditambahkan.';
    });

    rows.addEventListener('click', event => {
        const removeButton = event.target.closest('[data-remove-education]');
        if (!removeButton) return;
        const row = removeButton.closest('[data-education-row]');
        const nextFocus = row.nextElementSibling?.querySelector('select') || row.previousElementSibling?.querySelector('[data-remove-education]');
        row.remove();
        updateRows();
        (nextFocus || addButton).focus();
        announcement.textContent = 'Baris pendidikan dihapus.';
    });

    updateRows();
})();
</script>
@endsection
