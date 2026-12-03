{{-- Previous / next for a paginated account list. --}}
@if ($page->hasPages())
  <nav class="au-chips" aria-label="{{ __('aurelle.account.pages') }}" style="justify-content:space-between">
    @if ($page->previousPageUrl())<a class="au-chip" href="{{ $page->previousPageUrl() }}">← {{ __('aurelle.account.newer') }}</a>@else<span></span>@endif
    <span class="au-mini">{{ __('aurelle.account.page_of', ['page' => $page->currentPage(), 'pages' => $page->lastPage()]) }}</span>
    @if ($page->nextPageUrl())<a class="au-chip" href="{{ $page->nextPageUrl() }}">{{ __('aurelle.account.older') }} →</a>@else<span></span>@endif
  </nav>
@endif
