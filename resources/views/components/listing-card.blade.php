<article style="--delay:{{ min($index, 7) * 45 }}ms">
    <a href="{{ route('product.details', $item->id) }}">
        <div class="photo" style="view-transition-name:listing-{{ $item->id }}">
            <img src="{{ $item->coverUrl() }}" alt="" @if($index >= 8) loading="lazy" @endif>
            @if($item->boosted_until && now()->lt($item->boosted_until))<strong>Featured</strong>@endif
        </div>
        <div class="caption">
            <h2 title="{{ $item->title }}">{{ $item->title }}</h2>
            <b>{{ number_format($item->price, $item->price == floor($item->price) ? 0 : 2) }} €</b>
        </div>
        <p class="card-meta">
            <x-discover-icon name="pin"/>
            <span title="{{ $item->location }}">{{ $item->location }}</span>
            @if($item->created_at)
                <time datetime="{{ $item->created_at->toAtomString() }}" aria-label="{{ $item->created_at->diffForHumans() }}">
                    <span>{{ $item->created_at->diffForHumans() }}</span>
                    <span>{{ $item->created_at->shortAbsoluteDiffForHumans() }}</span>
                </time>
            @endif
        </p>
    </a>
    <button class="save" data-id="{{ $item->id }}" aria-label="Save {{ $item->title }}" aria-pressed="false"><x-discover-icon name="heart"/></button>
</article>
