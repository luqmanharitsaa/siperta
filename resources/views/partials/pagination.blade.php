{{-- Paginasi (Figma 2003:9640). Pakai: $paginator->links('partials.pagination') atau ->links('partials.pagination', ['accent' => 'brand']) --}}
@if ($paginator->hasPages())
    @php
        $active = ($accent ?? 'admin') === 'brand' ? 'border-brand-500 bg-brand-500' : 'border-admin-600 bg-admin-600';
        $box = 'flex size-8 items-center justify-center rounded-lg border text-[13px] font-medium';
    @endphp
    <nav class="flex items-center gap-2" role="navigation" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="{{ $box }} cursor-not-allowed border-slate-200 bg-white text-slate-300" aria-disabled="true"><x-icon name="chevron-left" class="size-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $box }} border-slate-200 bg-white text-slate-600 hover:bg-slate-50" aria-label="Halaman sebelumnya"><x-icon name="chevron-left" class="size-4" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $box }} border-slate-200 bg-white text-slate-500">…</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="{{ $box }} {{ $active }} text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $box }} border-slate-200 bg-white text-slate-600 hover:bg-slate-50" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $box }} border-slate-200 bg-white text-slate-600 hover:bg-slate-50" aria-label="Halaman berikutnya"><x-icon name="chevron-right" class="size-4" /></a>
        @else
            <span class="{{ $box }} cursor-not-allowed border-slate-200 bg-white text-slate-300" aria-disabled="true"><x-icon name="chevron-right" class="size-4" /></span>
        @endif
    </nav>
@endif
