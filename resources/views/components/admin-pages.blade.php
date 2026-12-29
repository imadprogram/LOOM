@if($items->hasPages())
    <div class="pages">
        @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">← Previous</a>@endif
        Page {{ $items->currentPage() }} of {{ $items->lastPage() }}
        @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Next →</a>@endif
    </div>
@endif
