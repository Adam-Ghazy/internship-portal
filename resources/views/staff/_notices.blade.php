@if (session('status'))
    <div role="status" class="mb-5 flex items-start gap-2.5 rounded-card border border-success/25 bg-success-soft px-4 py-3 text-sm text-success">
        <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0" />
        <span>{{ session('status') }}</span>
    </div>
@endif
@if ($errors->any())
    <div id="staff-errors" role="alert" tabindex="-1" class="mb-5 rounded-card border border-primary/25 bg-primary-soft px-4 py-3.5 text-sm text-primary-hover">
        <h2 class="font-semibold">Tindakan belum dapat diproses</h2>
        <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs leading-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <p class="mt-2.5 text-xs">Periksa isian dan kewenangan Anda, lalu coba kembali.</p>
    </div>
@endif
