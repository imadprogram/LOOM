@extends('layouts.market')
@section('content')
<div class="studio console">
    <aside class="admin-tabs">
        <small>Administration</small>
        @foreach(['dashboard'=>['grid','Overview'], 'users'=>['user','Users'], 'annonces'=>['Electronics','Listings'], 'reports'=>['flag','Reports']] as $path=>[$icon,$label])
            <a href="/admin/{{ $path }}" @if(request()->is('admin/'.$path)) aria-current="page" @endif><x-discover-icon :name="$icon"/>{{ $label }}</a>
        @endforeach
        <a href="/home"><x-discover-icon name="back"/>Discover</a>
    </aside>
    <div class="admin-body">
        <div class="page-title"><h1>@yield('heading')<span aria-hidden="true">✦</span></h1></div>
        @yield('workspace')
    </div>
</div>
@endsection
