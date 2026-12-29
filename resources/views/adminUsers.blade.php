@extends('layouts.console')
@section('title','Manage users')
@section('heading')Manage <em>users.</em>@endsection
@section('workspace')
    <div class="sheet">
        @forelse($users as $user)
            <div class="admin-row" style="--order:{{ $loop->index }}">
                <b class="initial">{{ mb_substr($user->first_name,0,1) }}</b>
                <div class="lead">{{ $user->first_name }} {{ $user->last_name }}<small>{{ $user->email }}</small></div>
                <small>Joined {{ $user->created_at?->format('M j, Y') }}</small>
                <span class="tag {{ $user->is_banned ? 'suspended' : 'active' }}">{{ $user->is_admin ? 'Admin' : ($user->is_banned ? 'Suspended' : 'Active') }}</span>
                @unless($user->is_admin)
                    <form method="post" action="{{ route($user->is_banned ? 'unban.user' : 'ban.user',$user->id) }}" data-confirm="{{ $user->is_banned ? 'Restore access?' : 'Suspend account?' }}" data-note="{{ $user->email }}">
                        @csrf @method('PUT')
                        <button class="pill">{{ $user->is_banned ? 'Restore' : 'Suspend' }}</button>
                    </form>
                @endunless
            </div>
        @empty<p class="empty">No users found.</p>@endforelse
    </div>
    @include('components.admin-pages',['items'=>$users])
@endsection
