@extends('layouts.console')
@section('title','Admin overview')
@section('heading')Market <em>overview.</em>@endsection
@section('workspace')
    <div class="metrics">
        @foreach(['Members'=>$users,'Active listings'=>$activeListings,'Sold listings'=>$soldListings,'Active boosts'=>$activeBoosts] as $label=>$count)
            <a class="sheet" href="{{ $loop->first ? '/admin/users' : '/admin/annonces' }}" style="--order:{{ $loop->index }}">
                <span>{{ $label }} ↗</span><b>{{ number_format($count) }}</b>
            </a>
        @endforeach
    </div>
    <div class="sheet overview">
        <div class="line"><h2>Newest members</h2><a href="/admin/users">All users ↗</a></div>
        @forelse($newestMembers as $user)
            <div class="admin-row">
                <b class="initial">{{ mb_substr($user->first_name,0,1) }}</b>
                <div class="lead">{{ $user->first_name }} {{ $user->last_name }}<small>{{ $user->email }}</small></div>
                <small>{{ $user->created_at?->diffForHumans() }}</small>
            </div>
        @empty<p class="empty">No members yet.</p>@endforelse
    </div>
    <div class="sheet overview">
        <div class="line"><h2>Latest listings</h2><a href="/admin/annonces">All listings ↗</a></div>
        @forelse($newestAnnonces as $item)
            <a href="{{ route('product.details',$item->id) }}" class="admin-row">
                <img src="{{ $item->coverUrl() }}" alt="">
                <div class="lead">{{ $item->title }}<small>{{ $item->created_at?->diffForHumans() }}</small></div>
                <strong class="money">{{ number_format($item->price,2) }} €</strong>
            </a>
        @empty<p class="empty">No listings yet.</p>@endforelse
    </div>
@endsection
