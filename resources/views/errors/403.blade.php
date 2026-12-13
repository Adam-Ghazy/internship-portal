@extends('layouts.public')

@section('title', 'Akses tidak diizinkan')

@section('content')
<div class="mx-auto max-w-2xl px-5 py-12 sm:py-20">
    <section class="card p-6 sm:p-8" aria-labelledby="access-heading">
        <x-tag variant="neutral">Kesalahan 403</x-tag>
        <h1 id="access-heading" class="mt-4 text-2xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl">Akses tidak diizinkan</h1>
        <p class="mt-3 max-w-prose text-sm leading-6 text-muted">Akun Anda tidak memiliki kewenangan untuk membuka halaman atau melakukan tindakan ini. Jika Anda memerlukan akses, hubungi admin untuk memeriksa penugasan Anda.</p>
        <div class="mt-6 flex flex-wrap gap-2.5">
            @auth('web')
                <x-button :href="auth('web')->user()->isStaff() ? route('staff.dashboard') : route('dashboard')" variant="primary">Kembali ke dashboard</x-button>
            @endauth
            <x-button :href="route('home')">Ke beranda</x-button>
        </div>
    </section>
</div>
@endsection
