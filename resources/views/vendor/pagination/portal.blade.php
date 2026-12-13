@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="text-sm text-muted">
            @if ($paginator->firstItem())
                Menampilkan
                <span class="font-semibold tabular-nums text-ink">{{ number_format($paginator->firstItem(), 0, ',', '.') }}</span>
                &ndash;
                <span class="font-semibold tabular-nums text-ink">{{ number_format($paginator->lastItem(), 0, ',', '.') }}</span>
                dari
                <span class="font-semibold tabular-nums text-ink">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
                data
            @endif
        </div>

        <div class="flex items-center justify-between gap-2 sm:justify-end">
            {{-- Tombol sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-surface px-3.5 text-sm font-medium text-muted opacity-60">
                    &lsaquo; Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-paper px-3.5 text-sm font-medium text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                    &lsaquo; Sebelumnya
                </a>
            @endif

            {{-- Nomor halaman (desktop/tablet) --}}
            <div class="hidden items-center gap-1 sm:inline-flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex h-10 min-w-[40px] items-center justify-center px-2 text-sm text-muted">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-10 min-w-[40px] items-center justify-center rounded-[10px] border border-primary bg-primary px-3 text-sm font-semibold tabular-nums text-white">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="inline-flex h-10 min-w-[40px] items-center justify-center rounded-[10px] border border-line bg-paper px-3 text-sm font-medium tabular-nums text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Indikator halaman ringkas di layar kecil --}}
            <span class="text-xs font-medium tabular-nums text-muted sm:hidden">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            {{-- Tombol berikutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-paper px-3.5 text-sm font-medium text-ink transition-colors hover:border-primary hover:bg-primary-soft hover:text-primary-hover">
                    Berikutnya &rsaquo;
                </a>
            @else
                <span aria-disabled="true" class="inline-flex h-10 items-center rounded-[10px] border border-line bg-surface px-3.5 text-sm font-medium text-muted opacity-60">
                    Berikutnya &rsaquo;
                </span>
            @endif
        </div>
    </nav>
@endif
