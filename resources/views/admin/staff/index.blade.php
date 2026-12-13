@extends('layouts.app')

@section('title', 'Pengguna staf')

@section('subtitle')
    Kelola akun dan penugasan staf internal: buat akun, atur peran serta unit, dan nonaktifkan akses.
@endsection

@section('actions')
    <x-button :href="route('staff.users.create')" variant="primary">
        <x-icon name="users" :size="15" />
        Tambah staf
    </x-button>
@endsection

@section('content')
@php
    $hasFilter = $search !== '' || $selectedRole !== null || $selectedUnit !== null || $selectedStatus !== null;
    $currentUserId = auth('web')->id();
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    <form method="GET" action="{{ route('staff.users.index') }}" class="mb-5 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,0.9fr)_minmax(0,1fr)_minmax(0,0.8fr)_auto]">
        <div>
            <label for="staff-user-q" class="sr-only">Cari nama, username, atau email</label>
            <input id="staff-user-q" type="search" name="q" value="{{ $search }}" placeholder="Cari nama, username, atau email..." class="form-input">
        </div>
        <div>
            <label for="staff-user-role" class="sr-only">Filter peran</label>
            <select id="staff-user-role" name="role" class="form-input">
                <option value="">Semua peran</option>
                @foreach ($roleLabels as $code => $label)
                    <option value="{{ $code }}" @selected($selectedRole === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="staff-user-unit" class="sr-only">Filter unit kerja</label>
            <select id="staff-user-unit" name="unit" class="form-input">
                <option value="">Semua unit kerja</option>
                @foreach ($orgUnits as $unit)
                    <option value="{{ $unit->id }}" @selected($selectedUnit === $unit->id)>{{ $unit->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="staff-user-status" class="sr-only">Filter status akun</label>
            <select id="staff-user-status" name="status" class="form-input">
                <option value="">Semua status</option>
                <option value="active" @selected($selectedStatus === 'active')>Aktif</option>
                <option value="disabled" @selected($selectedStatus === 'disabled')>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" class="flex-1 lg:flex-none">Filter</x-button>
            @if ($hasFilter)
                <x-button :href="route('staff.users.index')">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($users->isEmpty())
        <section class="card max-w-2xl p-6 sm:p-7" aria-labelledby="empty-heading">
            <h2 id="empty-heading" class="text-base font-semibold text-ink">{{ $hasFilter ? 'Tidak ada staf yang sesuai filter' : 'Belum ada pengguna staf' }}</h2>
            <p class="mt-2 text-sm leading-6 text-muted">
                {{ $hasFilter ? 'Coba ubah kata kunci pencarian atau reset filter di atas.' : 'Buat akun staf pertama untuk mulai mengelola penugasan internal.' }}
            </p>
            @if ($hasFilter)
                <x-button :href="route('staff.users.index')" size="sm" class="mt-4">Reset filter</x-button>
            @else
                <x-button :href="route('staff.users.create')" variant="primary" size="sm" class="mt-4">
                    <x-icon name="users" :size="15" />
                    Tambah staf
                </x-button>
            @endif
        </section>
    @else
        <div class="card max-w-full overflow-x-auto" role="region" aria-label="Daftar pengguna staf" tabindex="0">
            <table class="w-full min-w-[840px] text-left text-sm">
                <caption class="sr-only">Nama, penugasan, status, dan tindakan untuk setiap pengguna staf.</caption>
                <thead class="border-b border-line bg-surface/80 text-xs font-semibold uppercase tracking-[0.04em] text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-5">Nama &amp; pengenal</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Penugasan</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Status</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $user)
                        @php $isSelf = $user->id === $currentUserId; @endphp
                        <tr class="transition-colors hover:bg-surface/40">
                            <th scope="row" class="px-4 py-3.5 align-top font-normal sm:px-5">
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$user->name" size="sm" />
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-1.5 font-semibold text-ink">
                                            <span class="truncate">{{ $user->name }}</span>
                                            @if ($isSelf)
                                                <span class="rounded bg-surface px-1.5 py-0.5 text-[11px] font-medium text-muted ring-1 ring-inset ring-line">Anda</span>
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block truncate text-xs text-ink/80">{{ $user->username ? '@'.$user->username : '—' }}</span>
                                        <span class="block truncate text-xs text-muted">{{ $user->email }}</span>
                                    </span>
                                </div>
                            </th>
                            <td class="px-4 py-3.5 align-top sm:px-5">
                                @forelse ($user->staffAssignments as $assignment)
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 py-0.5">
                                        <x-tag :variant="$assignment->valid_to === null ? 'default' : 'neutral'">{{ $roleLabels[$assignment->role_code] ?? $assignment->role_code }}</x-tag>
                                        <span class="text-[13px] text-ink">{{ $assignment->orgUnit?->name ?? 'Seluruh unit organisasi' }}</span>
                                        <span class="text-xs tabular-nums text-muted">
                                            {{ $assignment->valid_from?->format('d M Y') }} &ndash; {{ $assignment->valid_to ? $assignment->valid_to->format('d M Y') : 'sekarang' }}
                                        </span>
                                    </div>
                                @empty
                                    <span class="text-xs text-muted">Tidak ada penugasan.</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-3.5 align-top sm:px-5">
                                @if ($user->disabled_at)
                                    <x-tag variant="neutral">Nonaktif</x-tag>
                                @else
                                    <x-tag variant="green">Aktif</x-tag>
                                @endif
                            </td>
                            <td class="min-w-44 px-4 py-3.5 align-top sm:px-5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-button :href="route('staff.users.edit', $user)" size="sm">Edit</x-button>
                                    @if (! $isSelf)
                                        <form method="POST" action="{{ route('staff.users.toggle', $user) }}"
                                              @if ($user->disabled_at === null) onsubmit="return confirm('Nonaktifkan akun {{ addslashes($user->name) }}?');" @endif>
                                            @csrf
                                            <x-button type="submit" :variant="$user->disabled_at === null ? 'danger' : 'default'" size="sm">
                                                {{ $user->disabled_at === null ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="mt-5">{{ $users->withQueryString()->links() }}</div>
        @endif
    @endif
</div>
@endsection
