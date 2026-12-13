@extends('layouts.public')

@section('title', 'Alur seleksi')

@section('content')
@php
    $unitExamples = $orgUnits->isNotEmpty()
        ? ' (seperti ' . $orgUnits->join(', ', ', atau ') . ')'
        : '';

    $steps = [
        [
            'number' => '01',
            'actor' => 'Pelamar',
            'title' => 'Buat akun dan pilih posisi magang',
            'summary' => 'Daftar menggunakan akun pelamar pada portal Ruang Magang, lalu tinjau persyaratan jurusan, jenjang pendidikan, kuota, dan batas waktu pendaftaran pada katalog posisi.',
            'detail' => 'Satu akun hanya dapat mengajukan satu lamaran untuk posisi yang sama pada periode berjalan.',
        ],
        [
            'number' => '02',
            'actor' => 'Pelamar',
            'title' => 'Lengkapi profil, pendidikan, dan berkas draf',
            'summary' => 'Isi nomor telepon aktif, tambahkan riwayat pendidikan, dan unggah seluruh dokumen wajib dalam format PDF maksimal 5 MB per berkas.',
            'detail' => 'Menyimpan draf belum mengirimkan lamaran. Anda bebas memperbarui data sampai menekan tombol Kirim lamaran, lalu sistem menerbitkan nomor referensi (APP-XXXXXXXX).',
        ],
        [
            'number' => '03',
            'actor' => 'Tim SDM',
            'title' => 'Pemeriksaan berkas administrasi',
            'summary' => 'Tim SDM memeriksa kelengkapan identitas, kesesuaian persyaratan posisi, dan keabsahan dokumen PDF yang diunggah.',
            'detail' => 'Lamaran yang lolos seleksi administrasi diteruskan kepada penilai unit kerja. Jika ada dokumen yang perlu diperbaiki, SDM dapat mengembalikan status menjadi Perlu revisi.',
        ],
        [
            'number' => '04',
            'actor' => 'Manager Unit',
            'title' => 'Penilaian dan rekomendasi unit kerja',
            'summary' => 'Manager pada unit kerja yang membuka posisi'.$unitExamples.' meninjau kecocokan kompetensi dan berkas pelamar.',
            'detail' => 'Hasil penilaian Manager berupa rekomendasi beserta catatan evaluasi diteruskan untuk tahap persetujuan akhir.',
        ],
        [
            'number' => '05',
            'actor' => 'Senior Manager',
            'title' => 'Persetujuan akhir dan penyesuaian kuota',
            'summary' => 'Senior Manager meninjau rekomendasi Manager serta ketersediaan kuota peserta pada posisi terkait untuk menetapkan keputusan akhir.',
            'detail' => 'Keputusan akhir bersifat final berupa Diterima atau Tidak diterima.',
        ],
        [
            'number' => '06',
            'actor' => 'Tim SDM → Pelamar',
            'title' => 'Pengumuman hasil di akun peserta',
            'summary' => 'Setelah tim SDM memublikasikan keputusan, status hasil seleksi beserta pesan resmi langsung tampil pada halaman Detail lamaran di dashboard Anda.',
            'detail' => 'Hasil seleksi tidak diumumkan secara terbuka dan hanya dapat dilihat pada akun masing-masing pelamar.',
        ],
    ];

    $statusGuide = [
        ['label' => 'Draf', 'variant' => 'neutral', 'desc' => 'Lamaran belum dikirim. Profil, pendidikan, dan dokumen PDF masih dapat diubah atau dihapus.'],
        ['label' => 'Terkirim', 'variant' => 'info', 'desc' => 'Lamaran sudah diterima sistem dengan nomor referensi resmi dan menunggu pemeriksaan SDM.'],
        ['label' => 'Perlu revisi', 'variant' => 'warning', 'desc' => 'Tim SDM meminta perbaikan data atau dokumen. Perbarui berkas pada formulir lamaran lalu kirim ulang selama periode masih dibuka.'],
        ['label' => 'Penilaian Manager', 'variant' => 'default', 'desc' => 'Lamaran lolos administrasi SDM dan sedang dinilai oleh Manager unit kerja tujuan.'],
        ['label' => 'Persetujuan SM', 'variant' => 'default', 'desc' => 'Rekomendasi Manager telah masuk dan sedang menunggu persetujuan akhir Senior Manager.'],
        ['label' => 'Sudah diputuskan', 'variant' => 'green', 'desc' => 'Keputusan akhir telah ditetapkan. Hasil resmi (Diterima / Tidak diterima) tampil di Detail lamaran setelah dipublikasikan SDM.'],
        ['label' => 'Ditarik', 'variant' => 'neutral', 'desc' => 'Lamaran dibatalkan oleh pelamar. Data tetap tersimpan sebagai arsip dan tidak dapat dibuka kembali.'],
    ];

    $docList = $requiredDocuments;
@endphp

{{-- Header halaman editorial --}}
<section aria-labelledby="alur-heading" class="border-b border-line bg-paper">
    <div class="mx-auto max-w-content px-5 py-8 sm:px-6 sm:py-11 lg:px-8">
        <p class="flex items-center gap-2.5 text-[11px] font-semibold uppercase tracking-[0.09em] text-primary">
            <span class="h-[1.5px] w-5 bg-primary" aria-hidden="true"></span>
            Alur Seleksi · PT INKA (Persero)
        </p>

        <h1 id="alur-heading" class="mt-3 max-w-2xl text-2xl font-semibold leading-[1.18] tracking-[-0.02em] text-ink sm:text-[32px]">
            Tahapan seleksi magang dari pendaftaran hingga pengumuman.
        </h1>

        <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-muted">
            Seluruh proses pendaftaran, pemeriksaan berkas, penilaian unit kerja, hingga pengumuman hasil
            dikelola secara terpadu melalui portal Ruang Magang agar peserta dapat memantau perkembangan lamaran dengan jelas.
        </p>

        <dl class="mt-7 grid max-w-2xl gap-5 border-t border-line pt-5 sm:grid-cols-3">
            <div>
                <dt class="text-xs text-muted">Jumlah tahapan</dt>
                <dd class="mt-0.5 text-sm font-semibold text-ink">6 tahap berurutan</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Ketentuan berkas</dt>
                <dd class="mt-0.5 text-sm font-semibold text-ink">PDF, maks. 5 MB / dokumen</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Kanal pengumuman</dt>
                <dd class="mt-0.5 text-sm font-semibold text-ink">Dashboard akun pelamar</dd>
            </div>
        </dl>
    </div>
</section>

<div class="mx-auto max-w-content px-5 py-9 sm:px-6 lg:px-8 lg:py-11">
    <div class="grid items-start gap-8 lg:grid-cols-12">
        {{-- Kolom utama: 6 tahapan & panduan status --}}
        <div class="lg:col-span-8">
            <section aria-labelledby="tahapan-heading">
                <h2 id="tahapan-heading" class="text-xl font-semibold tracking-tight text-ink">Urutan proses seleksi</h2>
                <p class="mt-1 text-sm text-muted">
                    Setiap lamaran bergerak secara berurutan sesuai tahapan berikut.
                </p>

                <ol class="mt-5 space-y-3.5">
                    @foreach ($steps as $step)
                        <li class="card p-5">
                            <div class="flex flex-col gap-3.5 sm:flex-row sm:items-start">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-primary/20 bg-primary-soft text-xs font-semibold tabular-nums text-primary">
                                    {{ $step['number'] }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="text-[15px] font-semibold leading-snug text-ink">{{ $step['title'] }}</h3>
                                        <span class="rounded-md bg-surface px-2 py-0.5 text-xs font-medium text-muted">{{ $step['actor'] }}</span>
                                    </div>
                                    <p class="mt-2 text-sm leading-6 text-ink/85">{{ $step['summary'] }}</p>
                                    <p class="mt-2.5 border-t border-line/80 pt-2.5 text-xs leading-5 text-muted">{{ $step['detail'] }}</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Panduan arti status lamaran --}}
            <section aria-labelledby="status-heading" class="mt-10">
                <h2 id="status-heading" class="text-xl font-semibold tracking-tight text-ink">Arti status lamaran di akun Anda</h2>
                <p class="mt-1 text-sm text-muted">
                    Anda dapat memantau perkembangan lamaran kapan saja melalui menu <strong class="font-medium text-ink">Lamaran saya</strong> atau <strong class="font-medium text-ink">Dashboard</strong>.
                </p>

                <div class="card mt-5 divide-y divide-line overflow-hidden">
                    @foreach ($statusGuide as $item)
                        <div class="grid gap-2.5 px-5 py-4 sm:grid-cols-[170px_minmax(0,1fr)] sm:items-baseline">
                            <div>
                                <x-tag :variant="$item['variant']">{{ $item['label'] }}</x-tag>
                            </div>
                            <p class="text-sm leading-6 text-ink/85">{{ $item['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Kolom samping: dokumen, ketentuan penting, dan CTA --}}
        <aside class="space-y-5 lg:sticky lg:top-20 lg:col-span-4">
            <section aria-labelledby="dokumen-heading" class="card p-5">
                <h2 id="dokumen-heading" class="text-[15px] font-semibold text-ink">Dokumen yang perlu disiapkan</h2>
                <p class="mt-1.5 text-sm leading-6 text-muted">
                    Daftar dokumen wajib dapat berbeda di tiap posisi, namun umumnya meliputi:
                </p>
                @if ($docList->isNotEmpty())
                    <ul class="mt-3.5 space-y-2 text-sm text-ink">
                        @foreach ($docList as $docLabel)
                            <li class="flex items-center gap-2.5">
                                <x-icon name="file-text" :size="15" class="shrink-0 text-primary" />
                                <span>{{ $docLabel }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3.5 text-sm text-muted">Belum ada daftar dokumen wajib yang ditetapkan pada sistem.</p>
                @endif
                <p class="mt-4 border-t border-line/80 pt-3.5 text-xs leading-5 text-muted">
                    Semua berkas wajib berformat <strong class="font-medium text-ink">PDF</strong> dengan ukuran maksimal <strong class="font-medium text-ink">5 MB</strong> per dokumen.
                    Periksa kembali daftar dokumen wajib pada halaman detail masing-masing posisi.
                </p>
            </section>

            <section aria-labelledby="ketentuan-heading" class="card p-5">
                <h2 id="ketentuan-heading" class="text-[15px] font-semibold text-ink">Hal penting untuk diketahui</h2>
                <ul class="mt-3.5 space-y-2.5 text-sm leading-6 text-muted">
                    <li class="flex gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Data profil dan berkas hanya dapat diubah saat lamaran berstatus <strong class="font-medium text-ink">Draf</strong> atau <strong class="font-medium text-ink">Perlu revisi</strong>.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Penarikan lamaran hanya tersedia sebelum masuk tahap peninjauan unit (<strong class="font-medium text-ink">Sedang ditinjau</strong>).</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Lamaran yang sudah ditarik bersifat permanen dan tidak dapat dibuka kembali untuk posisi yang sama.</span>
                    </li>
                </ul>
            </section>

            <section aria-labelledby="cta-heading" class="card border-primary/20 bg-paper p-5">
                <h2 id="cta-heading" class="text-[15px] font-semibold text-ink">Siap mengajukan lamaran?</h2>
                <p class="mt-1.5 text-sm leading-6 text-muted">
                    @if ($openVacanciesCount > 0)
                        Saat ini tersedia <strong class="font-semibold text-ink">{{ $openVacanciesCount }} posisi magang</strong> yang sedang membuka pendaftaran.
                    @else
                        Pantau katalog posisi untuk melihat pembukaan periode magang berikutnya.
                    @endif
                </p>
                <div class="mt-4 flex flex-col gap-2.5">
                    <x-button :href="route('vacancies.index')" variant="primary" full>
                        Lihat katalog posisi
                        <x-icon name="arrow-right" :size="16" />
                    </x-button>
                    @auth('web')
                        @if (auth('web')->user()->isStaff())
                            <x-button :href="route('staff.dashboard')" full>Buka dashboard staf</x-button>
                        @else
                            <x-button :href="route('applications.index')" full>Lihat lamaran saya</x-button>
                        @endif
                    @else
                        <x-button :href="route('register')" full>Daftar akun pelamar</x-button>
                    @endauth
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
