@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="صفحه‌بندی">
    @if ($paginator->onFirstPage())
        <span class="pg off" aria-disabled="true">قبلی</span>
    @else
        <a class="pg" href="{{ $paginator->previousPageUrl() }}" rel="prev">قبلی</a>
    @endif
    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="pg off" aria-hidden="true">{{ $element }}</span>
        @endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="pg on" aria-current="page">{{ fa($page) }}</span>
                @else
                    <a class="pg" href="{{ $url }}">{{ fa($page) }}</a>
                @endif
            @endforeach
        @endif
    @endforeach
    @if ($paginator->hasMorePages())
        <a class="pg" href="{{ $paginator->nextPageUrl() }}" rel="next">بعدی</a>
    @else
        <span class="pg off" aria-disabled="true">بعدی</span>
    @endif
</nav>
@endif
