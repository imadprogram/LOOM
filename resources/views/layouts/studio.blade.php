@extends('layouts.market')
@section('content')
    <div class="studio">
        <a class="return-link" href="@yield('back-url','/home')"><x-discover-icon name="back"/> @yield('back-text','Back to Discover')</a>
        <div class="line page-title">
            <h1>@yield('heading')<span aria-hidden="true">✦<sup>✦</sup></span></h1>
            @yield('action')
        </div>
        @yield('workspace')
    </div>
@endsection
