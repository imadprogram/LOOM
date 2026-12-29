<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Loom — Local marketplace</title>
    <link rel="stylesheet" href="/landing/loom.css">
    <script defer src="/landing/loom.js"></script>
</head>
<body>
<header>
    <a href="/" class="logo" aria-label="Loom home">
        <svg viewBox="0 0 64 36" aria-hidden="true"><path d="M32 18C22 6 20 4 15 4a14 14 0 0 0 0 28c11 0 23-28 34-28a14 14 0 0 1 0 28c-5 0-8-3-17-14" fill="none" stroke="currentColor" stroke-width="7"/></svg>Loom
    </a>
    <nav>
        <a href="#finds">Explore</a>
        <details>
            <summary>Categories</summary>
            <div class="menu">
                <a href="/?all=1#finds">All listings</a>
                @guest
                    @foreach(['Cameras'=>'camera', 'Sneakers'=>'sneaker', 'Furniture'=>'furniture'] as $name=>$term)
                        <a href="/?q={{ $term }}#finds">{{ $name }}</a>
                    @endforeach
                @endguest
                @foreach($categories as $category)
                    <a href="/?category={{ $category->id }}#finds">{{ $category->name }}</a>
                @endforeach
            </div>
        </details>
        <a href="#guide">How it works</a>
    </nav>
    <div class="account">
        @auth <a href="/home">My feed</a> @else <a href="/login">Log in</a> @endauth
        <a class="sell" href="/sell">＋ Sell an item</a>
    </div>
</header>
<main>
    <section class="hero">
        <div class="copy">
            <h1>Secondhand.<br><em>First choice.</em></h1>
            <p>Buy, sell and chat with people nearby.</p>
            <form action="/#finds" role="search">
                <input type="hidden" name="all" value="1">
                <svg viewBox="0 0 24 24"><circle cx="10" cy="10" r="8"/><path d="m16 16 6 6"/></svg>
                <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="What are you looking for?" aria-label="Search listings">
                <label>
                    <svg viewBox="0 0 24 24"><path d="M20 10q0 5-8 12Q4 15 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <select name="city" aria-label="Location">
                        <option value="">All cities</option>
                        @foreach($cities as $city)
                            <option @selected(request('city') === $city)>{{ $city }}</option>
                        @endforeach
                    </select>
                </label>
                <button aria-label="Search"><svg viewBox="0 0 24 24"><path d="M2 12h19m-8-8 8 8-8 8"/></svg></button>
            </form>
            <div class="popular">Popular
                @foreach(['Cameras'=>'camera','Sneakers'=>'sneaker','Furniture'=>'furniture'] as $label=>$word)
                    <a href="/?q={{ $word }}#finds">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="scene" aria-hidden="true">
            <svg viewBox="0 0 800 540"><path pathLength="1" d="M95 230C-160 355 210 570 385 509S864 367 701 180 311-50 250 110 879 517 673 462 294 140 95 230Z"/></svg>
            <div class="chair object"></div>
            <div class="camera object"></div>
            <div class="shoe object"></div>
            <span class="tag">2,400 DH</span>
            <span class="ask">Still available?</span>
            <span class="reply">Yes! 👋</span>
        </div>
    </section>
    <section id="finds">
        <div class="heading">
            <h2>{{ $browsing ? 'Listings' : 'Fresh finds' }} <span>✦</span></h2>
            <a href="{{ $browsing ? '/#finds' : '/?all=1#finds' }}">{{ $browsing ? 'Reset' : 'View all' }} ↗</a>
        </div>
        @if(request('category'))
            <p>{{ $categories->firstWhere('id', request('category'))?->name }}</p>
        @endif
        <div class="grid">
            @foreach($items as $item)
                <article>
                    <a href="{{ route('product.details', $item->id) }}">
                        <div class="photo">
                            @if($image = $item->images->first())
                                <img src="{{ asset('storage/'.$image->file_path) }}" alt="">
                            @else
                                No photo
                            @endif
                        </div>
                        <h3>{{ $item->title }}</h3>
                        {{ $item->price }} € · {{ $item->location }}
                    </a>
                    <button class="save" data-id="{{ $item->id }}" aria-label="Save {{ $item->title }} on this device" aria-pressed="false">
                        <svg viewBox="0 0 24 24"><path d="M12 21 3 12C-3 4 7-1 12 6c5-7 15-2 9 6Z"/></svg>
                    </button>
                </article>
            @endforeach
            @if($items->isEmpty() && !$browsing)
                @foreach(['Headphones','Jackets','Furniture','Cameras'] as $example)
                    <a href="/?q={{ strtolower(rtrim($example,'s')) }}#finds">
                        <div class="photo example"></div>
                        <h3>{{ $example }}</h3>
                    </a>
                @endforeach
            @endif
        </div>
        @if($items->isEmpty())
            @auth
                <p>{{ $browsing ? 'No matching listings. Try another search.' : 'No listings yet. Be the first to list an item.' }}</p>
            @else
                <p>Explore these example categories or sign in to browse live listings.</p>
            @endauth
        @endif
        @if($browsing)
            <div class="pages">
                @if($items->previousPageUrl()) <a href="{{ $items->previousPageUrl() }}">← Previous</a> @endif
                @if($items->nextPageUrl()) <a href="{{ $items->nextPageUrl() }}">Next →</a> @endif
            </div>
        @endif
    </section>
    <section id="guide">
        <h2>How it works</h2>
        <p>Find an item nearby, sign in to chat with its seller and agree on a price and pickup.</p>
        @guest <a href="/signup">Create an account ↗</a> @else <a href="/sell">Sell an item ↗</a> @endguest
    </section>
</main>
</body>
</html>
