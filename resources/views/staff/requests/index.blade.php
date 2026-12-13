@extends('layouts.app')

@section('title', 'Permintaan magang')

@section('subtitle')
    {{ $isAdmin ? 'Daftar pengajuan kebutuhan anak magang dari Manager unit untuk diproses dan diterbitkan sebagai lowongan.' : 'Ajukan kebutuhan anak magang baru ke HR / SDM dan pantau status pemrosesannya.' }}
@endsection

@section('actions')
    @if ($canRequest)
        <x-button :href="route('staff.requests.create')" variant="primary">
            <x-icon name="clipboard" :size="15" />
            Ajukan kebutuhan magang
        </x-button>
    @endif
@endsection

@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    <nav aria-label="Filter status permintaan" class="mb-5 border-b border-line">
        <div class="flex flex-wrap gap-5">
            <a href="{{ route('staff.requests.index') }}" class="tab {{ ! $status ? 'tab-active' : '' }}" @if (! $status) aria-current="page" @endif>Semua status</a>
            @foreach (['submitted' => 'Menunggu SDM', 'processing' => 'Diproses SDM', 'fulfilled' => 'Lowongan terbit', 'cancelled' => 'Dibatalkan'] as $code => $label)
                <a href="{{ route('staff.requests.index', ['status' => $code]) }}" class="tab {{ $status === $code ? 'tab-active' : '' }}" @if ($status === $code) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    <div class="card max-w-full overflow-hidden">
        <div class="max-w-full overflow-x-auto" role="region" aria-label="Daftar permintaan kebutuhan magang" tabindex="0">
            <table class="w-full min-w-[860px] text-left text-sm">
                <caption class="sr-only">Posisi, unit, pemohon, jumlah kebutuhan, status, dan aksi untuk setiap permintaan magang.</caption>
                <thead class="border-b border-line bg-surface/80 text-xs font-semibold uppercase tracking-[0.04em] text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-5">Posisi</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Unit &amp; pemohon</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Kebutuhan</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Status</th>
                        <th scope="col" class="px-4 py-3 sm:px-5">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($requests as $item)
                        @php
                            $publishedVacancy = $item->vacancies->first();
                            $statusLabel = match (true) {
                                $item->status === 'fulfilled' && $publishedVacancy && $publishedVacancy->status !== 'published' => 'Lowongan ditutup',
                                default => $statusLabels[$item->status] ?? $item->status,
                            };
                            $badgeVariant = match (true) {
                                $item->status === 'fulfilled' && (! $publishedVacancy || $publishedVacancy->status === 'published') => 'green',
                                $item->status === 'submitted' => 'warning',
                                $item->status === 'processing' => 'info',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="transition-colors hover:bg-surface/40">
                            <th scope="row" class="max-w-xs px-4 py-3.5 align-top font-normal sm:px-5">
                                <span class="block break-words font-semibold text-ink">{{ $item->position?->title ?? 'Posisi tidak tersedia' }}</span>
                                <span class="mt-0.5 block break-words text-xs text-muted">{{ $item->period?->title ?? 'Periode tidak tersedia' }}</span>
                            </th>
                            <td class="px-4 py-3.5 align-top sm:px-5">
                                <span class="block font-medium text-ink">{{ $item->orgUnit?->name ?? 'Unit tidak tersedia' }}</span>
                                <span class="mt-0.5 block text-xs text-muted">{{ $item->requester?->name ?? 'Pemohon tidak tersedia' }}</span>
                                @if ($item->created_at)
                                    <span class="mt-0.5 block text-xs tabular-nums text-muted">{{ $item->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top tabular-nums sm:px-5">
                                <span class="font-semibold text-ink">{{ $item->requested_count }}</span>
                                <span class="text-xs text-muted">peserta</span>
                            </td>
                            <td class="px-4 py-3.5 align-top sm:px-5">
                                <x-tag :variant="$badgeVariant">{{ $statusLabel }}</x-tag>
                            </td>
                            <td class="min-w-60 px-4 py-3.5 align-top sm:px-5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($isAdmin && in_array($item->status, ['submitted', 'processing'], true))
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        <form method="POST" action="{{ route('staff.requests.publish', $item->id) }}">
                                            @csrf
                                            <x-button type="submit" variant="primary" size="sm">Terbitkan lowongan</x-button>
                                        </form>
                                        @if ($item->status === 'submitted')
                                            <form method="POST" action="{{ route('staff.requests.process', $item->id) }}">
                                                @csrf
                                                <x-button type="submit" size="sm">Tandai diproses</x-button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('staff.requests.cancel', $item->id) }}" onsubmit="return confirm('Tolak permintaan magang ini?');">
                                            @csrf
                                            <x-button type="submit" variant="danger" size="sm">Tolak</x-button>
                                        </form>
                                    @elseif ($isAdmin && $item->status === 'fulfilled' && $publishedVacancy)
                                        @if ($publishedVacancy->status === 'published')
                                            <x-button :href="route('vacancies.show', $publishedVacancy->slug)" size="sm">Lihat lowongan</x-button>
                                            <x-button :href="route('staff.vacancies.edit', $publishedVacancy->id)" size="sm">Kelola</x-button>
                                            <form method="POST" action="{{ route('staff.vacancies.close', $publishedVacancy->id) }}" onsubmit="return confirm('Tutup lowongan ini dari landing page publik?');">
                                                @csrf
                                                <x-button type="submit" variant="danger" size="sm">Tutup</x-button>
                                            </form>
                                        @else
                                            <x-button :href="route('staff.vacancies.edit', $publishedVacancy->id)" size="sm">Kelola</x-button>
                                            <form method="POST" action="{{ route('staff.vacancies.publish', $publishedVacancy->id) }}">
                                                @csrf
                                                <x-button type="submit" variant="primary" size="sm">Tayangkan</x-button>
                                            </form>
                                        @endif
                                    @elseif ($isAdmin && $item->status === 'cancelled')
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        <form method="POST" action="{{ route('staff.requests.reopen', $item->id) }}">
                                            @csrf
                                            <x-button type="submit" size="sm">Buka kembali</x-button>
                                        </form>
                                    @elseif ($canRequest && $item->status === 'submitted')
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        <form method="POST" action="{{ route('staff.requests.cancel', $item->id) }}" onsubmit="return confirm('Batalkan permintaan magang ini?');">
                                            @csrf
                                            <x-button type="submit" variant="danger" size="sm">Batalkan</x-button>
                                        </form>
                                    @elseif ($canRequest && $item->status === 'fulfilled' && $publishedVacancy)
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        @if ($publishedVacancy->status === 'published')
                                            <x-button :href="route('vacancies.show', $publishedVacancy->slug)" size="sm">Lihat lowongan</x-button>
                                        @endif
                                        <x-button :href="route('staff.index', ['q' => $item->position?->title])" size="sm">Lihat pelamar</x-button>
                                    @elseif ($canRequest && $item->status === 'processing')
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        <x-button :href="route('staff.vacancies.index')" size="sm">Pantau lowongan</x-button>
                                    @elseif ($canRequest && $item->status === 'cancelled')
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        <x-button :href="route('staff.requests.create')" size="sm">Ajukan baru</x-button>
                                    @else
                                        <x-button :href="route('staff.requests.show', $item->id)" size="sm">Detail</x-button>
                                        <x-button :href="route('staff.vacancies.index')" size="sm">Lowongan</x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center">
                                <p class="text-[15px] font-semibold text-ink">Belum ada permintaan kebutuhan magang</p>
                                <p class="mx-auto mt-1.5 max-w-md text-sm leading-6 text-muted">
                                    {{ $canRequest ? 'Ajukan kebutuhan anak magang baru agar HR / SDM dapat membuka lowongan untuk unit Anda.' : 'Pengajuan kebutuhan anak magang baru dari Manager unit akan tampil di sini.' }}
                                </p>
                                @if ($canRequest)
                                    <x-button :href="route('staff.requests.create')" variant="primary" size="sm" class="mt-4">Ajukan kebutuhan magang</x-button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($requests->hasPages())
        <div class="mt-5">{{ $requests->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
