{{-- Overrides Laravel's default pagination links with brand colours. --}}
@if ($paginator->hasPages())
    @php($link = 'inline-flex min-w-9 items-center justify-center rounded-lg px-3 py-1.5 ring-1 ring-border')
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-muted">
            Showing {{ $paginator->firstItem() ?? 0 }} to {{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $link }} text-muted opacity-60" aria-disabled="true">Previous</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }} bg-card hover:bg-primary-light">Previous</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-2 text-muted">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" class="{{ $link }} bg-primary font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $link }} bg-card hover:bg-primary-light">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }} bg-card hover:bg-primary-light">Next</a>
                @else
                    <span class="{{ $link }} text-muted opacity-60" aria-disabled="true">Next</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
