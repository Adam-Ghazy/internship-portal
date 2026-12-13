@php
    $footerUser = auth('web')->user();
    $footerIsStaff = $footerUser?->isStaff() ?? false;
@endphp
<footer class="mt-14 border-t border-line bg-paper">
    <div class="mx-auto max-w-content px-5 sm:px-6 lg:px-8">
        <div class="grid gap-8 py-9 md:grid-cols-12">
            <div class="md:col-span-7">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-ink no-underline">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-primary text-[11px] font-bold tracking-tight text-white" aria-hidden="true">IN</span>
                    <span class="text-sm font-semibold tracking-tight text-ink">Ruang Magang</span>
                    <span class="text-xs text-muted">· PT INKA (Persero)</span>
                </a>
                <p class="mt-3 max-w-md text-[13px] leading-6 text-muted">
                    Portal resmi pendaftaran, pemantauan tahapan, dan pengumuman hasil program magang PT Industri Kereta Api (Persero).
                </p>
                <p class="mt-2.5 text-xs text-muted/90">
                    Jl. Yos Sudarso No. 71, Madiun, Jawa Timur 63122
                </p>
            </div>

            <div class="grid grid-cols-2 gap-6 md:col-span-5">
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.06em] text-ink">Portal</h2>
                    <ul class="mt-3 space-y-2 text-[13px]">
                        <li>
                            <a href="{{ route('home') }}" class="text-muted transition-colors hover:text-ink">Beranda</a>
                        </li>
                        <li>
                            <a href="{{ route('vacancies.index') }}" class="text-muted transition-colors hover:text-ink">Posisi magang</a>
                        </li>
                        <li>
                            <a href="{{ route('selection-flow') }}" class="text-muted transition-colors hover:text-ink">Alur seleksi</a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.06em] text-ink">Akses akun</h2>
                    <ul class="mt-3 space-y-2 text-[13px]">
                        @if ($footerUser)
                            <li>
                                <a href="{{ $footerIsStaff ? route('staff.dashboard') : route('dashboard') }}" class="text-muted transition-colors hover:text-ink">
                                    {{ $footerIsStaff ? 'Dashboard staf' : 'Dashboard pelamar' }}
                                </a>
                            </li>
                            @if ($footerIsStaff)
                                <li>
                                    <a href="{{ route('staff.index') }}" class="text-muted transition-colors hover:text-ink">Antrean tinjauan</a>
                                </li>
                            @else
                                <li>
                                    <a href="{{ route('applications.index') }}" class="text-muted transition-colors hover:text-ink">Lamaran saya</a>
                                </li>
                                <li>
                                    <a href="{{ route('applicant.profile.edit') }}" class="text-muted transition-colors hover:text-ink">Profil &amp; pendidikan</a>
                                </li>
                            @endif
                        @else
                            <li>
                                <a href="{{ route('login') }}" class="text-muted transition-colors hover:text-ink">Masuk</a>
                            </li>
                            <li>
                                <a href="{{ route('register') }}" class="text-muted transition-colors hover:text-ink">Daftar akun pelamar</a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-1.5 border-t border-line/80 py-4 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
            <span>© {{ date('Y') }} PT INKA (Persero). Program Magang.</span>
            <span>Sistem Rekrutmen Magang · Madiun</span>
        </div>
    </div>
</footer>
