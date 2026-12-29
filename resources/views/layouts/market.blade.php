<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Discover') · Loom</title>
    <link rel="stylesheet" href="/discover/feed.css?v=4">
    <link rel="stylesheet" href="/discover/motion.css?v=5">
    <script defer src="/discover/market.js?v=4"></script>
    <link rel="stylesheet" href="/discover/studio.css">
    <script defer src="/discover/studio.js"></script>
    @stack('market-head')
    @vite('resources/js/app.js')
</head>
<body>
<header>
    <div class="wrap bar">
        <x-loom-logo />
        <form id="browse" action="{{ route('discover') }}" role="search">
            <button aria-label="Search"><x-discover-icon name="search"/></button>
            <input type="search" name="q" aria-label="Search listings" placeholder="Search for anything" maxlength="100" value="{{ request('q') }}">
            <div class="location">
                <x-discover-icon name="pin"/>
                <x-feed-dropdown name="city" label="Location" :options="['' => 'All cities'] + $cities->filter()->mapWithKeys(fn ($city) => [$city => $city])->all()" />
            </div>
            <input type="hidden" name="category" value="{{ request('category') }}">
            <input type="hidden" name="saved" value="{{ request('saved') }}">
        </form>
        <nav>
            <button id="favorites" aria-label="Saved listings on this device" aria-pressed="{{ request()->filled('saved') ? 'true' : 'false' }}"><x-discover-icon name="heart"/></button>
            <a href="/messages" aria-label="Messages" @if(request()->routeIs('messages.index')) aria-current="page" @endif><x-discover-icon name="chat"/><i id="dot" @if(!$unread) hidden @endif></i></a>
            <a class="sell" href="/sell" aria-label="Sell an item">＋<span> Sell an item</span></a>
            <details>
                <summary><b>{{ mb_substr(auth()->user()->first_name, 0, 1) }}</b><span>{{ auth()->user()->first_name }}</span></summary>
                <div class="menu">
                    <a href="/profile">Profile</a>
                    <a href="/my-listings">My listings</a>
                    @if(auth()->user()->is_admin)<a href="/admin/dashboard">Dashboard</a>@endif
                    <form action="{{ route('logout') }}" method="post">@csrf<button>Log out</button></form>
                </div>
            </details>
        </nav>
    </div>
</header>
<main class="wrap">
    @if(session('status') || session('error') || $errors->any())
        <div class="notice {{ session('error') || $errors->any() ? 'problem' : '' }}" role="status">
            {{ session('status') ?? session('error') ?? $errors->first() }}
            <button type="button" aria-label="Dismiss">×</button>
        </div>
    @endif
    @yield('content')
</main>
<dialog id="confirm-action" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title"></h2>
        <p></p>
        <div class="line"><button class="pill" value="cancel" autofocus>Cancel</button><button class="pill solid" value="yes">Confirm</button></div>
    </form>
</dialog>
@unless(request()->routeIs('messages.index'))
<script type="module">
    window.Echo?.private('messages.{{ auth()->id() }}').listen('MessageSent', () => {
        document.getElementById('dot').hidden = false;
    });
</script>
@endunless
</body>
</html>
