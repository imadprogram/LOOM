@extends('layouts.market')

@section('title', $annonce->title)
@push('market-head')
    <script src="/discover/chat-transition.js?v=2"></script>
    <link rel="stylesheet" href="/discover/product.css">
    <link rel="preload" as="image" href="{{ $annonce->coverUrl() }}">
    <script>
        window.addEventListener('pagereveal', event => {
            if (event.viewTransition) document.documentElement.dataset.morph = 'native';
        }, { once: true });
    </script>
    <script defer src="/discover/product.js?v=4"></script>
@endpush

@section('content')
    @php
        $owner = auth()->id() === $annonce->user_id;
        $seller = $annonce->user;
        $count = $annonce->images->count();
        $canReport = !$owner && !auth()->user()->is_admin;
    @endphp
    <a class="back" href="{{ route('discover') }}"><x-discover-icon name="back"/> Back to Discover</a>
    <div class="product">
        <section class="gallery" aria-label="Product photos">
            <button class="hero-image" aria-label="Expand photo" aria-haspopup="dialog">
                <img id="mainImage" style="view-transition-name:listing-{{ $annonce->id }}" fetchpriority="high"
                     src="{{ $annonce->coverUrl() }}" alt="{{ $annonce->title }}">
                <span class="expand"><x-discover-icon name="expand"/></span>
                @if($count > 1)<span class="counter" aria-live="polite">1 / {{ $count }}</span>@endif
            </button>
            @if ($count > 1)
                <div class="thumbs">
                    @foreach ($annonce->images as $image)
                        <button aria-label="Photo {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <img src="{{ asset('storage/'.$image->file_path) }}" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="info" aria-label="Listing details">
            <div class="actions">
                <a href="{{ route('discover', ['category' => $annonce->category_id]) }}">
                    <x-discover-icon :name="$annonce->category->name"/>{{ $annonce->category->name }}
                </a>
                <button class="save" data-id="{{ $annonce->id }}" aria-label="Save listing" aria-pressed="false"><x-discover-icon name="heart"/></button>
                <button id="share" aria-label="Share listing"><x-discover-icon name="share"/></button>
                <output id="share-status"></output>
            </div>
            <h1>{{ $annonce->title }}<span aria-hidden="true">✦</span></h1>
            <p class="price">{{ number_format($annonce->price, $annonce->price == floor($annonce->price) ? 0 : 2) }} €</p>
            <p class="metadata"><x-discover-icon name="pin"/> {{ $annonce->location }} · {{ $annonce->created_at?->diffForHumans() }}</p>
            <div class="description">
                <h2>Description</h2>
                <p>{{ $annonce->description }}</p>
            </div>
            <div class="seller">
                <b aria-hidden="true">{{ mb_substr($seller->first_name, 0, 1) }}{{ mb_substr($seller->last_name, 0, 1) }}</b>
                <div><h2>{{ $seller->first_name }}</h2>
                    @if($seller->created_at)<p>Member since {{ $seller->created_at->format('M Y') }}</p>@endif
                </div>
            </div>
            @if($owner)
                <a class="primary" href="{{ route('edit.listing', $annonce->id) }}">Edit listing</a>
            @else
                <a class="primary"
                   href="{{ route('messages.index', ['user_id'=>$annonce->user_id, 'annonce_id'=>$annonce->id]) }}">
                    <x-discover-icon name="chat"/> Message seller
                </a>
            @endif
            @if($canReport)
                <button id="report" aria-haspopup="dialog"><x-discover-icon name="flag"/> Report listing</button>
            @endif
        </section>
    </div>

    @if($similar->isNotEmpty())
        <section class="similar">
            <h2>Similar <em>finds.</em> <span aria-hidden="true">✦</span></h2>
            <div class="grid">
                @foreach($similar as $item)
                    @include('components.listing-card', ['index' => $loop->index])
                @endforeach
            </div>
        </section>
    @endif

    <dialog id="viewer" aria-label="Expanded photos">
        <form method="dialog"><button aria-label="Close gallery" autofocus>×</button></form>
        @if($count > 1)<button class="previous" aria-label="Previous photo">‹</button>@endif
        <img alt="{{ $annonce->title }}">
        @if($count > 1)<button class="next" aria-label="Next photo">›</button>@endif
    </dialog>
    @if($canReport)
        <dialog id="reportForm" aria-labelledby="report-title">
            <div class="heading">
                <h2 id="report-title">Report listing</h2>
                <form method="dialog"><button aria-label="Close report">×</button></form>
            </div>
            <form action="{{ route('report.product', $annonce->id) }}" method="post">
                @csrf
                <label for="reason">Reason for reporting</label>
                <textarea id="reason" name="reason" rows="5" required maxlength="1000">{{ old('reason') }}</textarea>
                @error('reason')<p role="alert">{{ $message }}</p>@enderror
                <button class="apply">Submit report</button>
            </form>
        </dialog>
    @endif
@endsection
