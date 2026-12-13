@extends('layouts.public')

@section('title', 'Masuk')

@section('content')
<section aria-labelledby="login-heading" class="mx-auto max-w-[420px] px-5 py-10 sm:py-14">
    <div class="card p-6 sm:p-7">
        <p class="text-xs font-medium text-muted">Portal Magang PT INKA (Persero)</p>
        <h1 id="login-heading" class="mt-1 text-xl font-semibold leading-tight tracking-tight text-ink">Masuk ke akun Anda</h1>
        <p class="mt-2 text-xs text-muted">Kolom bertanda <span aria-hidden="true" class="text-primary">*</span> wajib diisi.</p>

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-lg border border-primary/25 bg-primary-soft px-3.5 py-3 text-sm text-primary-hover">
                <p class="font-semibold">{{ $errors->first() }}</p>
                <p class="mt-1 text-xs leading-5">Periksa kembali kredensial Anda, lalu coba masuk kembali.</p>
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="login" class="mb-1.5 block text-sm font-medium text-ink">Username atau email <span aria-hidden="true" class="text-primary">*</span></label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus
                    class="form-input" aria-invalid="{{ $errors->has('login') ? 'true' : 'false' }}"
                    @if ($errors->has('login')) aria-describedby="login-error" @endif>
                @error('login')
                    <p id="login-error" class="mt-1.5 text-xs text-primary-hover">{{ $message }} Periksa kembali username atau email yang Anda masukkan.</p>
                @enderror
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-ink">Kata sandi <span aria-hidden="true" class="text-primary">*</span></label>
                <input id="password" type="password" name="password" autocomplete="current-password" required
                    class="form-input" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @if ($errors->has('password')) aria-describedby="password-error" @endif>
                @error('password')
                    <p id="password-error" class="mt-1.5 text-xs text-primary-hover">{{ $message }} Masukkan kata sandi akun Anda.</p>
                @enderror
            </div>
            <div>
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 py-1 text-sm text-ink">
                    <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))
                        class="h-4 w-4 rounded border-line text-primary focus:ring-primary" aria-describedby="remember-hint">
                    Ingat saya
                </label>
                <p id="remember-hint" class="text-xs text-muted">Gunakan hanya pada perangkat pribadi.</p>
            </div>
            <x-button type="submit" variant="primary" size="lg" full>Masuk</x-button>
        </form>
        <p class="mt-5 border-t border-line pt-4 text-center text-sm text-muted">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-medium text-primary hover:text-primary-hover hover:underline underline-offset-4">Daftar sekarang</a>
        </p>
    </div>
</section>
@endsection
