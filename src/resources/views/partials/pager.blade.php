@if($rows->hasPages() || $rows->currentPage() > 1)
    <nav class="pager" aria-label="ページ送り">
        @if($rows->currentPage() > 1)
            <a href="{{ $rows->url(min($rows->currentPage() - 1, $rows->lastPage())) }}"><x-icon name="left" />前へ</a>
        @else
            <span></span>
        @endif
        <span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }} ページ</span>
        @if($rows->hasMorePages())
            <a href="{{ $rows->nextPageUrl() }}">次へ<x-icon name="right" /></a>
        @else
            <span></span>
        @endif
    </nav>
@endif
