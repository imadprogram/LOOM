@extends('layouts.market')

@push('market-head')
    <script defer src="/discover/feed.js?v=4"></script>
@endpush

@section('content')
    <div class="heading">
        <h1>Discover <em>{{ request()->filled('saved') ? 'saved.' : 'nearby.' }}</em><span aria-hidden="true">✦<sup>✦</sup></span></h1>
        <div class="tools">
            <x-feed-dropdown name="sort" label="Sort listings" :options="['newest' => 'Newest first', 'low' => 'Price low to high', 'high' => 'Price high to low']" />
            <button id="filters" aria-haspopup="dialog"><x-discover-icon name="filters"/> Filters {{ request()->anyFilled(['min','max']) ? '•' : '' }}</button>
        </div>
    </div>
    <div class="categories" aria-label="Categories" role="group">
        <div class="track">
            <button data-category="" aria-pressed="{{ request()->filled('category') ? 'false' : 'true' }}"><x-discover-icon name="grid"/>All items</button>
            @foreach($categories as $category)
                <button data-category="{{ $category->id }}" aria-pressed="{{ request('category') == $category->id ? 'true' : 'false' }}">
                    <x-discover-icon :name="$category->name"/>
                    {{ ['Fashion & Style'=>'Fashion','Home & Furniture'=>'Furniture','Sports & Outdoors'=>'Sports'][$category->name] ?? $category->name }}
                </button>
            @endforeach
        </div>
    </div>
    <dialog aria-labelledby="filter-title">
        <div class="heading"><h2 id="filter-title">Filters</h2><button id="close" aria-label="Close filters">×</button></div>
        <label>Minimum price (€)<input name="min" form="browse" type="number" min="0" step="0.01" placeholder="0" value="{{ request('min') }}"></label>
        <label>Maximum price (€)<input name="max" form="browse" type="number" min="0" step="0.01" placeholder="Any" value="{{ request('max') }}"></label>
        <button form="browse" class="apply">Show results</button>
        <a href="/home">Clear all filters</a>
    </dialog>
    <div id="results" aria-live="polite">
        <div class="grid">
            @forelse($annonces as $item)
                @include('components.listing-card', ['index' => $loop->index])
            @empty
                <div class="empty">
                    <h2>{{ request()->filled('saved') ? 'No saved items here yet' : 'No listings found' }}</h2>
                    <p>{{ request()->filled('saved') ? 'Tap a heart to save a listing on this device.' : 'Try a different search or clear your filters.' }}</p>
                    <a href="/home">Browse all items</a>
                </div>
            @endforelse
        </div>
        @if($annonces->hasPages())
            <div class="pages">
                @if($annonces->previousPageUrl())<a href="{{ $annonces->previousPageUrl() }}">← Previous</a>@endif
                {{ $annonces->currentPage() }} / {{ $annonces->lastPage() }}
                @if($annonces->nextPageUrl())<a href="{{ $annonces->nextPageUrl() }}">Next →</a>@endif
            </div>
        @endif
    </div>
@endsection
