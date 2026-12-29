<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Account suspended · Loom</title>
    <link rel="stylesheet" href="/discover/feed.css">
    <link rel="stylesheet" href="/discover/studio.css">
</head>
<body class="restricted">
<main class="studio">
    <x-loom-logo/>
    <div class="orbit"><b><x-discover-icon name="lock"/></b></div>
    <h1>Account <em>suspended.</em></h1>
    <p>An administrator suspended your account. You can’t buy, sell or send messages while the suspension is in place.</p>
    @auth
        <form action="{{ route('logout') }}" method="post">@csrf<button class="pill solid">Log out</button></form>
    @else
        <a class="pill solid" href="/">Back to Loom</a>
    @endauth
</main>
</body>
</html>
