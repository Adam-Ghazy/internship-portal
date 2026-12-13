@extends('layouts.app')

@section('title', 'Lowongan magang')

@section('subtitle')
    {{ $isAdmin
        ? 'Pantau dan atur seluruh lowongan yang tampil di landing page dan katalog publik, termasuk kuota, periode, dan status tayang.'
        : 'Daftar lowongan magang pada unit kerja Anda yang sedang tayang maupun sudah ditutup di portal publik.' }}
@endsection

@section('actions')
    @if ($isAdmin)
        <x-button :href="route('staff.requests.index', ['status' => 'submitted'])" variant="primary">
            <x-icon name="clipboard" :size="15" />
            Terbitkan dari permintaan
        </x-button>
    @endif
    <x-button :href="route('home')">
        <x-icon name="briefcase" :size="15" />
        Lihat landing page
    </x-button>
@endsection

@section('content')
@php
    $hasFilter = $search !== '' || $selectedUnit !== null || $selectedStatus !== null;
    $now = now();
@endphp
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    {{-- Ringkasan metrik lowongan yang sinkron dengan landing page --}}
    <section aria-label="Ringkasan lowongan" class="mb-5 grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <a href="{{ route('staff.vacancies.index', ['status' => 'live']) }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Tayang &amp; dibuka</span>
                <x-icon name="check-circle" :size="15" class="text-success" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($summary['live_count'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Aktif di landing page saat ini</p>
        </a>

        <a href="{{ route('staff.vacancies.index', ['status' => 'published']) }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Total terbit</span>
                <x-icon name="briefcase" :size="15" class="text-primary" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($summary['published_count'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Tampil di katalog /posisi</p>
        </a>

        <a href="{{ route('staff.vacancies.index', ['status' => 'closed']) }}" class="card group flex flex-col justify-between p-4 transition-colors hover:border-ink/25 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted group-hover:text-ink">Ditutup / draf</span>
                <x-icon name="clock" :size="15" class="text-muted/70" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($summary['inactive_count'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Tidak tampil di landing page</p>
        </a>

        <div class="card flex flex-col justify-between p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted">Kuota tayang aktif</span>
                <x-icon name="users" :size="15" class="text-muted/70" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold leading-8 tracking-tight tabular-nums text-ink">{{ number_format($summary['live_quota'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-muted">Total peserta pada posisi dibuka</p>
        </div>
    </section>

    {{-- Tab filter status --}}
    <nav aria-label="Filter status lowongan" class="mb-5 border-b border-line">
        <div class="flex flex-wrap gap-5">
            <a href="{{ route('staff.vacancies.index', array_filter(['unit' => $selectedUnit, 'q' => $search])) }}"
               class="tab {{ $selectedStatus === null ? 'tab-active' : '' }}"
               @if ($selectedStatus === null) aria-current="page" @endif>
                Semua lowongan ({{ number_format($summary['total_all'], 0, ',', '.') }})
            </a>
            @foreach ($statusTabs as $code => $label)
                <a href="{{ route('staff.vacancies.index', array_filter(['status' => $code, 'unit' => $selectedUnit, 'q' => $search])) }}"
                   class="tab {{ $selectedStatus === $code ? 'tab-active' : '' }}"
                   @if ($selectedStatus === $code) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    {{-- Bilah pencarian & filter unit --}}
    <form method="GET" action="{{ route('staff.vacancies.index') }}" class="mb-5 grid gap-2.5 sm:grid-cols-2 {{ $isAdmin ? 'lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_auto]' : 'lg:grid-cols-[minmax(0,1.5fr)_auto]' }}">
        @if ($selectedStatus)
            <input type="hidden" name="status" value="{{ $selectedStatus }}">
        @endif
        <div>
            <label for="vacancy-search" class="sr-only">Cari posisi, kode, atau unit</label>
            <input id="vacancy-search" type="search" name="q" value="{{ $search }}" placeholder="Cari nama posisi, kode, slug, atau unit..." class="form-input">
        </div>
        @if ($isAdmin)
            <div>
                <label for="vacancy-unit" class="sr-only">Filter unit kerja</label>
                <select id="vacancy-unit" name="unit" class="form-input">
                    <option value="">Semua unit kerja</option>
                    @foreach ($orgUnits as $unit)
                        <option value="{{ $unit->id }}" @selected($selectedUnit === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="flex items-center gap-2">
            <x-button type="submit" variant="primary" class="flex-1 lg:flex-none">Cari</x-button>
            @if ($hasFilter)
                <x-button :href="route('staff.vacancies.index')">Reset</x-button>
            @endif
        </div>
    </form>

    <div class="card max-w-full overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-paper px-4 py-3 sm:px-5">
            <p class="text-[13px] text-muted">
                @if ($vacancies->total() > 0)
                    Menampilkan <strong class="font-semibold tabular-nums text-ink">{{ number_format($vacancies->firstItem(), 0, ',', '.') }}–{{ number_format($vacancies->lastItem(), 0, ',', '.') }}</strong>
                    dari <strong class="font-semibold tabular-nums text-ink">{{ number_format($vacancies->total(), 0, ',', '.') }}</strong> lowongan
                @else
                    Menampilkan <strong class="font-semibold text-ink">0</strong> lowongan
                @endif
            </p>
            <span class="text-xs text-muted">Perubahan status langsung memperbarui landing page &amp; katalog</span>
        </div>

        <div class="max-w-full overflow-x-auto" role="region" aria-label="Daftar lowongan magang" tabindex="0">
            <table class="w-full min-w-[920px] text-left text-sm">
                <caption class="sr-only">Posisi, unit, kuota dan pelamar, periode, status tayang, dan tindakan untuk setiap lowongan magang.</caption>
                <thead class="border-b border-line bg-surface/80 text-xs font-semibold uppercase tracking-[0.04em] text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-5">Posisi &amp; unit</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Periode &amp; jadwal</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Kuota &amp; pelamar</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Status tayang</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($vacancies as $item)
                        @php
                            $opensAt = \Illuminate\Support\Carbon::parse($item->opens_at);
                            $closesAt = \Illuminate\Support\Carbon::parse($item->closes_at);
                            $isLive = $item->status === 'published' && $opensAt->lte($now) && $closesAt->gt($now);
                            $isUpcoming = $item->status === 'published' && $opensAt->gt($now);
                            $isPeriodExpired = $item->status === 'published' && $closesAt->lte($now);

                            $statusLabel = match (true) {
                                $isLive => 'Tayang · Dibuka',
                                $isUpcoming => 'Tayang · Segera dibuka',
                                $isPeriodExpired => 'Tayang · Periode tutup',
                                $item->status === 'closed' => 'Ditutup',
                                $item->status === 'draft' => 'Draf',
                                default => 'Diarsipkan',
                            };
                            $statusVariant = match (true) {
                                $isLive => 'green',
                                $isUpcoming => 'default',
                                $isPeriodExpired => 'warning',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="transition-colors hover:bg-surface/40">
                            <th scope="row" class="max-w-xs px-4 py-3.5 align-top font-normal sm:px-5">
                                <span class="block break-words font-semibold text-ink">{{ $item->position_title }}</span>
                                <span class="mt-0.5 block text-xs text-muted">{{ $item->unit_name }} · {{ $item->position_code }}</span>
                                @if ($item->requester_name)
                                    <span class="mt-0.5 block text-xs text-muted/85">Diajukan oleh {{ $item->requester_name }}</span>
                                @endif
                            </th>
                            <td class="px-4 py-3.5 align-top sm:px-5">
                                <span class="block font-medium text-ink">{{ $item->period_title }}</span>
                                <span class="mt-0.5 block text-xs tabular-nums text-muted">
                                    Tutup {{ $closesAt->locale('id')->translatedFormat('d M Y') }}
                                </span>
                                <span class="mt-0.5 block text-xs tabular-nums text-muted/85">
                                    Magang {{ \Illuminate\Support\Carbon::parse($item->starts_on)->locale('id')->translatedFormat('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($item->ends_on)->locale('id')->translatedFormat('d M Y') }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 align-top tabular-nums sm:px-5">
                                <span class="block font-semibold text-ink">{{ number_format((int) $item->accepted_count, 0, ',', '.') }} / {{ number_format((int) $item->quota, 0, ',', '.') }} terisi</span>
                                <span class="mt-0.5 block text-xs text-muted">{{ number_format((int) $item->applicants_count, 0, ',', '.') }} pelamar masuk</span>
                            </td>
                            <td class="px-4 py-3.5 align-top sm:px-5">
                                <x-tag :variant="$statusVariant">{{ $statusLabel }}</x-tag>
                                @if ($item->published_at)
                                    <span class="mt-1.5 block text-xs tabular-nums text-muted">
                                        Terbit {{ \Illuminate\Support\Carbon::parse($item->published_at)->locale('id')->translatedFormat('d M Y, H:i') }}
                                    </span>
                                @endif
                            </td>
                            <td class="min-w-64 px-4 py-3.5 align-top sm:px-5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($item->status === 'published')
                                        <x-button :href="route('vacancies.show', $item->slug)" size="sm">Lihat publik</x-button>
                                    @endif

                                    @if ($isAdmin)
                                        <x-button :href="route('staff.vacancies.edit', $item->id)" size="sm">Edit</x-button>
                                        <x-button :href="route('staff.index', ['stage' => 'all', 'unit' => $item->org_unit_id, 'q' => $item->position_title])" size="sm">
                                            Pelamar ({{ number_format((int) $item->applicants_count, 0, ',', '.') }})
                                        </x-button>

                                        @if ($item->status === 'published')
                                            <form method="POST" action="{{ route('staff.vacancies.close', $item->id) }}" onsubmit="return confirm('Tutup lowongan {{ addslashes($item->position_title) }}? Lowongan tidak lagi tampil di landing page publik.');">
                                                @csrf
                                                <x-button type="submit" variant="danger" size="sm">Tutup</x-button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('staff.vacancies.publish', $item->id) }}">
                                                @csrf
                                                <x-button type="submit" variant="primary" size="sm">Tayangkan</x-button>
                                            </form>
                                        @endif
                                    @else
                                        <x-button :href="route('staff.index', ['q' => $item->position_title])" size="sm">
                                            Lihat antrean
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center">
                                <p class="text-[15px] font-semibold text-ink">
                                    {{ $hasFilter ? 'Tidak ada lowongan yang sesuai filter' : 'Belum ada lowongan magang' }}
                                </p>
                                <p class="mx-auto mt-1.5 max-w-md text-sm leading-6 text-muted">
                                    {{ $hasFilter
                                        ? 'Ubah kata kunci pencarian atau pilih tab status lain.'
                                        : ($isAdmin ? 'Terbitkan lowongan baru dari daftar permintaan kebutuhan magang unit kerja.' : 'Lowongan yang telah diterbitkan oleh HR / SDM untuk unit Anda akan tampil di sini.') }}
                                </p>
                                @if ($hasFilter)
                                    <x-button :href="route('staff.vacancies.index')" size="sm" class="mt-4">Reset filter</x-button>
                                @elseif ($isAdmin)
                                    <x-button :href="route('staff.requests.index')" variant="primary" size="sm" class="mt-4">Buka permintaan magang</x-button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($vacancies->hasPages())
        <div class="mt-5">{{ $vacancies->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
