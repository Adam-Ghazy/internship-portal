@extends('layouts.app')
@section('title', 'Panel staf')
@section('subtitle', 'Pantau tahapan seleksi dan buka pekerjaan sesuai kewenangan Anda.')
@section('actions')
    <x-button :href="route('staff.index')" variant="primary">{{ $isAdmin ? 'Buka antrean lamaran' : 'Buka tugas penilaian' }}</x-button>
@endsection
@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')
    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_300px]">
        <section class="card overflow-hidden" aria-labelledby="stages-heading">
            <div class="border-b border-line px-5 py-4">
                <h2 id="stages-heading" class="text-lg font-semibold">Posisi lamaran dalam proses</h2>
                <p class="mt-1 text-sm leading-6 text-muted">Seluruh lamaran yang dapat Anda akses, bukan jumlah tugas yang perlu dikerjakan.</p>
            </div>
            <dl class="process-track divide-y divide-line px-5">
                @foreach ($stageLabels as $code => $label)
                    <div class="relative flex items-center justify-between gap-4 py-4 pl-5">
                        <dt class="text-sm font-medium">{{ $label }}</dt>
                        <dd class="text-2xl font-semibold tabular-nums">{{ number_format($counts[$code] ?? 0, 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="border-t border-line px-5 py-4 text-xs leading-5 text-muted">Tahap “Sudah diputuskan” dapat mencakup hasil yang belum maupun sudah diumumkan. Periksa publikasi di detail lamaran.</p>
        </section>
        <aside class="space-y-4" aria-label="Panduan pekerjaan staf">
            <section class="card p-5" aria-labelledby="work-heading">
                <h2 id="work-heading" class="font-semibold">{{ $isAdmin ? 'Pekerjaan admin / HR' : 'Penilaian yang ditugaskan' }}</h2>
                @if ($isAdmin)
                    <ol class="mt-3 list-decimal space-y-3 pl-4 text-sm leading-6 text-muted">
                        <li>Buka lamaran menunggu penyaringan. Tetapkan manager dan SM berbeda dari unit terkait.</li>
                        <li>Periksa hasil pada tahap sudah diputuskan. Publikasikan hanya setelah meninjau keputusan dan pesan untuk pelamar.</li>
                    </ol>
                @else
                    <p class="mt-3 text-sm leading-6 text-muted">Kotak masuk hanya menampilkan tinjauan yang menunggu tindakan Anda. SM dapat menilai setelah manager menyelesaikan rekomendasi.</p>
                    <p class="mt-3 text-sm leading-6 text-muted">Catatan penilaian bersifat internal. Hasil akhir baru terlihat oleh pelamar setelah admin memublikasikannya.</p>
                @endif
                <a href="{{ route('staff.index') }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-primary hover:underline">{{ $isAdmin ? 'Lihat antrean' : 'Lihat tugas saya' }} <span aria-hidden="true" class="ml-2">→</span></a>
            </section>
            <section class="border-l-2 border-primary pl-4" aria-labelledby="scope-heading">
                <h2 id="scope-heading" class="text-sm font-semibold">Konteks penugasan</h2>
                <p class="mt-2 text-sm leading-6 text-muted">Peran dan unit aktif menentukan akses Anda. Lihat seluruh penugasan pada ringkasan akun.</p>
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary hover:underline">Penugasan saya</a>
            </section>
        </aside>
    </div>
</div>
@endsection
