@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="usa-pagination">
        <ul class="usa-pagination__list">
            @unless ($paginator->onFirstPage())
                <li class="usa-pagination__item usa-pagination__arrow">
                    <a href="{{ $paginator->previousPageUrl() }}" class="usa-pagination__link usa-pagination__previous-page" aria-label="Previous page"><x-icon name="navigate_before" /><span class="usa-pagination__link-text">Previous</span></a>
                </li>
            @endunless
            @foreach (range(1, $paginator->lastPage()) as $page)
                <li class="usa-pagination__item usa-pagination__page-no">
                    <a href="{{ $paginator->url($page) }}" class="usa-pagination__button {{ $page === $paginator->currentPage() ? 'usa-current' : '' }}" aria-label="Page {{ $page }}" @if ($page === $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                </li>
            @endforeach
            @if ($paginator->hasMorePages())
                <li class="usa-pagination__item usa-pagination__arrow">
                    <a href="{{ $paginator->nextPageUrl() }}" class="usa-pagination__link usa-pagination__next-page" aria-label="Next page"><span class="usa-pagination__link-text">Next</span><x-icon name="navigate_next" /></a>
                </li>
            @endif
        </ul>
    </nav>
@endif
