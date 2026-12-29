@extends('layouts.studio')
@section('title', 'My listings')
@section('heading')My <em>listings.</em>@endsection
@section('action')<a class="pill solid" href="/sell">＋ New listing</a>@endsection
@section('workspace')
    @php($boosted = $listings->filter(fn ($item) => $item->status === 'active' && $item->boosted_until && now()->lt($item->boosted_until)))
    <div class="line inventory-tools">
        <div class="switches" role="group" aria-label="Listing status">
            @foreach(['all'=>$listings->count(), 'active'=>$listings->where('status','active')->count(), 'boosted'=>$boosted->count(), 'sold'=>$listings->where('status','sold')->count()] as $status=>$count)
                <button data-filter="{{ $status }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ ucfirst($status) }} <small>{{ $count }}</small></button>
            @endforeach
        </div>
        <div class="line inventory-search">
            <label><x-discover-icon name="search"/><input type="search" placeholder="Search listings" aria-label="Search listings"></label>
            <select aria-label="Sort my listings">
                <option value="newest">Newest first</option><option value="oldest">Oldest first</option>
                <option value="low">Price low to high</option><option value="high">Price high to low</option>
            </select>
        </div>
    </div>
    <div class="sheet inventory">
        @foreach($listings as $item)
            @php($featured = $boosted->contains('id', $item->id))
            <div class="stock" data-status="{{ $item->status }}{{ $featured ? ' boosted' : '' }}" data-price="{{ $item->price }}" style="view-transition-name:row-{{ $item->id }};--order:{{ min($loop->index,6) }}">
                <a class="stock-name" href="{{ route('product.details',$item->id) }}">
                    <img src="{{ $item->coverUrl() }}" style="view-transition-name:listing-{{ $item->id }}" alt="">
                    <div><h2>{{ $item->title }}</h2><small>Listed {{ $item->created_at->format('M j, Y') }}</small></div>
                </a>
                <strong class="money">{{ number_format($item->price, $item->price == floor($item->price) ? 0 : 2) }} €</strong>
                <span class="tag {{ $featured ? 'boosted' : $item->status }}">{{ $featured ? 'ϟ Boosted' : ucfirst($item->status) }}</span>
                <div class="line operations">
                    @if($item->status === 'active' && !$featured)
                        <form action="{{ route('boost.checkout',$item->id) }}" method="post" data-confirm="Boost this listing?" data-note="Feature {{ $item->title }} for 7 days for €10. Continue to Stripe checkout.">
                            @csrf<button class="pill"><x-discover-icon name="boost"/>Boost</button>
                        </form>
                    @endif
                    @if($item->status !== 'suspended')
                        <form action="{{ route($item->status === 'sold' ? 'mark.as.active' : 'mark.as.sold',$item->id) }}" method="post" data-confirm="{{ $item->status === 'sold' ? 'Relist this item?' : 'Mark as sold?' }}" data-note="{{ $item->title }}">
                            @csrf @method('PUT')
                            <button class="pill">{{ $item->status === 'sold' ? 'Relist' : 'Mark as sold' }}</button>
                        </form>
                    @endif
                    <a class="pill" href="{{ route('edit.listing',$item->id) }}"><x-discover-icon name="edit"/>Edit</a>
                    <details class="overflow">
                        <summary class="pill" aria-label="More actions for {{ $item->title }}">•••</summary>
                        <form class="menu" action="{{ route('delete.listing',$item->id) }}" method="post" data-remove data-confirm="Delete listing?" data-note="This permanently removes {{ $item->title }}.">
                            @csrf @method('DELETE')
                            <button class="danger">Delete listing</button>
                        </form>
                    </details>
                </div>
            </div>
        @endforeach
        <div class="empty" @if($listings->isNotEmpty()) hidden @endif>
            <h2>{{ $listings->isEmpty() ? 'No listings yet' : 'No matching listings' }}</h2>
            @if($listings->isEmpty())<a href="/sell">Create your first listing ↗</a>@else<button class="pill" data-reset>Clear filters</button>@endif
        </div>
    </div>
@endsection
