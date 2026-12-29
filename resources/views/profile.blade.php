@extends('layouts.studio')
@section('title', 'My profile')
@section('heading')My <em>profile.</em>@endsection
@section('workspace')
    @php($person = auth()->user())
    <div class="account-grid">
        <aside>
            <div class="identity">
                <div class="orbit"><b>{{ mb_substr($person->first_name,0,1) }}{{ mb_substr($person->last_name,0,1) }}</b></div>
                <h2>{{ $person->first_name }} {{ $person->last_name }}</h2>
                @if($person->created_at)<p>Member since {{ $person->created_at->format('Y') }}</p>@endif
            </div>
            <div class="settings-nav">
                <button data-section="personal"><x-discover-icon name="user"/>Personal details</button>
                <button data-section="password"><x-discover-icon name="lock"/>Password</button>
                <a href="/my-listings"><x-discover-icon name="grid"/>My listings ↗</a>
            </div>
        </aside>
        <div>
            <form class="sheet fields" id="personal" action="{{ route('profile.update') }}" method="post">
                @csrf @method('PUT')
                <div><h2>Personal details</h2><p>Update your name and email address.</p></div>
                <div class="pair">
                    <label>First name<input required name="first_name" autocomplete="given-name" value="{{ old('first_name',$person->first_name) }}"></label>
                    <label>Last name<input required name="last_name" autocomplete="family-name" value="{{ old('last_name',$person->last_name) }}"></label>
                </div>
                <label>Email address<input required name="email" type="email" autocomplete="email" value="{{ old('email',$person->email) }}"></label>
                <div class="line footer"><button type="reset">Cancel</button><button class="pill solid">@if(session('status') === 'Profile saved.')<span class="saved-check">✓</span> Saved @else Save changes @endif</button></div>
            </form>
            <form id="password" class="sheet fields" method="post" action="{{ route('profile.password.update') }}" @if($errors->hasAny(['current_password','new_password'])) data-invalid @endif>
                @csrf @method('PUT')
                <h2>Change password</h2>
                @foreach(['current_password'=>'Current password','new_password'=>'New password','new_password_confirmation'=>'Confirm new password'] as $name=>$text)
                    <label>{{ $text }}<input type="password" required name="{{ $name }}" autocomplete="{{ $loop->first ? 'current-password' : 'new-password' }}"></label>
                @endforeach
                <div class="line footer"><button type="reset" data-section="personal">Cancel</button><button class="pill solid">Update password</button></div>
            </form>
            <div class="sheet line password-link"><b><x-discover-icon name="lock"/>Password</b><button class="pill" data-section="password">Change password</button></div>
        </div>
    </div>
@endsection
