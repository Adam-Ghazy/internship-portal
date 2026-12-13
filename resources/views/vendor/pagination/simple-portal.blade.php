@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-surface px-4 text-sm font-medium text-muted opacity-60">
                &lsaquo; Sebelumnya
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-paper px-4 text-sm font-medium text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                &lsaquo; Sebelumnya
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-paper px-4 text-sm font-medium text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                Berikutnya &rsaquo;
            </a>
        @else
            <span aria-disabled="true" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-surface px-4 text-sm font-medium text-muted opacity-60">
                Berikutnya &rsaquo;
            </span>
        @endif
    </nav>
@endif
