@extends('layouts.app')

@section('back')
    <a href="{{ route('staff.users.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-muted transition-colors hover:text-ink">
        <x-icon name="arrow-left" :size="15" />
        Kembali ke pengguna staf
    </a>
@endsection

@section('title', 'Tambah staf')

@section('subtitle')
    Buat akun dan penugasan staf baru beserta peran serta unitnya.
@endsection

@section('content')
<div class="mx-auto max-w-content px-4 pb-12 sm:px-6">
    @include('staff._notices')

    <form method="POST" action="{{ route('staff.users.store') }}" class="card max-w-2xl p-6 sm:p-8">
        @csrf
        @include('admin.staff._form', ['user' => null, 'assignment' => null])
    </form>
</div>
@endsection