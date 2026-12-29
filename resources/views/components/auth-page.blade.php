@props(['signup'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $signup ? 'Create account' : 'Log in' }} — Loom</title>
    <link rel="stylesheet" href="/landing/auth.css?v=2">
    <script defer src="/landing/auth.js?v=2"></script>
</head>
<body>
<main class="{{ $signup ? 'signup' : 'login' }}">
    <section>
        <x-loom-logo />
        <h1>@if ($signup)Join <em>Loom.</em>@else Welcome <em>back.</em>@endif</h1>
        <form action="{{ route($signup ? 'submit.signup' : 'submit.login') }}" method="post">
            @csrf
            @if ($signup)
                <div class="names">
                    @foreach (['firstName' => 'First name', 'lastName' => 'Last name'] as $key => $label)
                        <div>
                            <label for="{{ $key }}">{{ $label }}</label>
                            <input id="{{ $key }}" name="{{ $key }}" value="{{ old($key) }}"
                                   autocomplete="{{ $key === 'firstName' ? 'given-name' : 'family-name' }}"
                                   placeholder="Enter {{ strtolower($label) }}" required>
                            @error($key)<small role="alert">{{ $message }}</small>@enderror
                        </div>
                    @endforeach
                </div>
            @endif
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required
                       placeholder="Enter your email" value="{{ old('email') }}">
                @error('email')<small role="alert">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="password">Password</label>
                <div class="password">
                    <input id="password" name="password" type="password" required
                           autocomplete="{{ $signup ? 'new-password' : 'current-password' }}"
                           placeholder="{{ $signup ? 'Create a password' : 'Enter your password' }}">
                    <button type="button" aria-label="Show password" aria-controls="password" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/>
                            <path class="slash" d="M3 3L21 21"/>
                        </svg>
                    </button>
                </div>
                @error('password')<small role="alert">{{ $message }}</small>@enderror
            </div>
            <button type="submit">
                {{ $signup ? 'Create account' : 'Log in' }}
                @unless ($signup)
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12H21M13 4L21 12L13 20"/></svg>
                @endunless
            </button>
        </form>
        @if ($signup)
            <p>Already have an account? <a href="{{ route('login') }}">Log in</a></p>
        @else
            <p>New to Loom? <a href="{{ route('signup') }}">Sign up</a></p>
        @endif
    </section>
    <img src="/landing/{{ $signup ? 'signup' : 'login' }}.webp" width="461" height="661" alt="">
</main>
</body>
</html>
