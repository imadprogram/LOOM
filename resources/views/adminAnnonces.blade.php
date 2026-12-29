@extends('layouts.console')
@section('title','Manage listings')
@section('heading')Manage <em>listings.</em>@endsection
@section('workspace')
    <div class="sheet">
        @forelse($annonces as $item)
            <div class="admin-row" style="--order:{{ $loop->index }}">
                <img src="{{ $item->coverUrl() }}" alt="">
                <a class="lead" href="{{ route('product.details',$item->id) }}">{{ $item->title }} ↗
                    <small>{{ $item->category?->name }} · {{ $item->user?->first_name }} {{ $item->user?->last_name }} · {{ $item->created_at?->diffForHumans() }}</small>
                </a>
                <b class="money">{{ number_format($item->price,2) }} €</b>
                <span class="tag {{ $item->status }}">{{ ucfirst($item->status) }}</span>
                <form method="post" action="{{ route($item->status==='active' ? 'deactivate.annonce' : 'activate.annonce',$item->id) }}" data-confirm="{{ $item->status==='active' ? 'Suspend listing?' : 'Activate listing?' }}" data-note="{{ $item->title }}">
                    @csrf @method('PATCH')
                    <button class="pill">{{ $item->status==='active' ? 'Suspend' : 'Activate' }}</button>
                </form>
                <form method="post" action="{{ route('delete.annonce',$item->id) }}" data-confirm="Delete listing?" data-note="This permanently removes {{ $item->title }}." data-remove>
                    @csrf @method('DELETE')
                    <button class="pill danger">Delete</button>
                </form>
            </div>
        @empty<p class="empty">No listings found.</p>@endforelse
    </div>
    @include('components.admin-pages',['items'=>$annonces])
@endsection
