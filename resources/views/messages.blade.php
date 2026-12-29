@extends('layouts.market')
@section('title', 'Messages')
@push('market-head')
    <script src="/discover/chat-transition.js?v=2"></script>
    <link rel="stylesheet" href="/discover/messages.css?v=3">
    <script defer src="/discover/messages.js?v=5"></script>
@endpush

@section('content')
<div class="inbox {{ $activeContact ? 'open' : '' }}" data-me="{{ auth()->id() }}" data-contact="{{ $activeContact?->id }}">
    <aside aria-label="Conversations">
        <div class="inbox-heading">
            <a class="chat-back" href="{{ $listing ? route('product.details', $listing->id) : route('discover') }}" aria-label="Go back"><x-discover-icon name="back"/></a>
            <h1>Messages<span aria-hidden="true">✦<sup>✦</sup></span></h1>
        </div>
        <label class="search-contacts">
            <x-discover-icon name="search"/>
            <input id="contact-search" type="search" placeholder="Search conversations" aria-label="Search conversations">
        </label>
        <div id="contacts">
            @foreach($contacts as $contact)
                <a class="contact" data-id="{{ $contact->id }}" href="{{ route('messages.index', ['user_id'=>$contact->id]) }}"
                   @if($contact->id === $activeContact?->id) aria-current="page" @endif>
                    @include('components.chat-avatar', ['person'=>$contact])
                    <div>
                        <div class="row"><b>{{ $contact->first_name }} {{ $contact->last_name }}</b>
                            <time>{{ $contact->preview?->created_at?->format($contact->preview?->created_at?->isToday() ? 'H:i' : 'j M') }}</time>
                        </div>
                        <div class="row"><span class="snippet">{{ $contact->preview?->sender_id === auth()->id() ? 'You: ' : '' }}{{ $contact->preview?->content ?? 'Start a conversation' }}</span>
                            <span class="badge" @if(!$contact->unread_count) hidden @endif>{{ $contact->unread_count }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
            <p class="hint" id="no-contacts" @if($contacts->isNotEmpty()) hidden @endif>{{ $contacts->isEmpty() ? 'No conversations yet.' : 'No matching conversations.' }}</p>
        </div>
    </aside>
    <section id="chat-panel" aria-label="Conversation" @if($activeContact) style="view-transition-name:seller-chat" @endif>
        @if($activeContact)
            <div class="person">
                <a class="chat-back return" href="{{ $listing ? route('product.details', $listing->id) : route('messages.index') }}" aria-label="Go back"><x-discover-icon name="back"/></a>
                @include('components.chat-avatar', ['person'=>$activeContact])
                <div><h2>{{ $activeContact->first_name }} {{ $activeContact->last_name }}</h2>
                    <small>{{ $activeContact->is_online ? 'Online' : 'Offline' }}</small>
                </div>
                <details class="chat-menu">
                    <summary aria-label="Conversation options">•••</summary>
                    <div class="menu">
                        <button type="button" id="latest">Jump to latest</button>
                        <a href="{{ route('messages.index') }}">Close chat</a>
                    </div>
                </details>
            </div>
            @if($listing)
                <a class="listing" href="{{ route('product.details', $listing->id) }}">
                    <img style="view-transition-name:listing-{{ $listing->id }}" src="{{ $listing->coverUrl() }}" alt="">
                    <div><b>{{ $listing->title }}</b><strong>{{ number_format($listing->price, $listing->price == floor($listing->price) ? 0 : 2) }} €</strong></div>
                    <span>View listing ↗</span>
                </a>
            @endif
            <div id="thread" role="log" aria-label="Messages">
                @forelse($messages as $message)
                    @if($loop->first || !$message->created_at->isSameDay($messages[$loop->index - 1]->created_at))
                        <p class="day">{{ $message->created_at->isToday() ? 'Today' : $message->created_at->format('j M Y') }}</p>
                    @endif
                    <div class="bubble {{ $message->sender_id === auth()->id() ? 'mine' : 'theirs' }}" data-message="{{ $message->id }}">
                        <p>{{ $message->content }}</p>
                        <time>{{ $message->created_at->format('H:i') }}{{ $message->sender_id === auth()->id() ? ($message->is_read ? ' ✓✓' : ' ✓') : '' }}</time>
                    </div>
                @empty
                    <p class="hint" id="start">Send a message to start the conversation.</p>
                @endforelse
            </div>
            <div id="typing" hidden aria-label="Typing"><i></i><i></i><i></i></div>
            <p role="alert" hidden id="send-error">Message couldn’t be confirmed. Check the chat before retrying.</p>
            <form id="composer" action="{{ route('messages.store') }}" method="post">
                @csrf
                <input type="hidden" name="receiver_id" value="{{ $activeContact->id }}">
                <input type="hidden" name="annonce_id" value="{{ $listing?->id }}">
                <button type="button" popovertarget="emoji" aria-label="Choose emoji"><x-discover-icon name="smile"/></button>
                <div id="emoji" popover>
                    @foreach(['😊','👍','❤️','👋','😂','🙏','🔥','✅','🤝','😍','👌','🎉'] as $emoji)
                        <button type="button">{{ $emoji }}</button>
                    @endforeach
                </div>
                <input type="text" name="content" placeholder="Write a message…" autocomplete="off" aria-label="Write a message" required>
                <button type="submit" aria-label="Send message"><x-discover-icon name="send"/><span>✓</span></button>
            </form>
        @else
            <div class="welcome-chat">
                <x-discover-icon name="chat"/>
                <h2>{{ $contacts->isEmpty() ? 'Your inbox is empty' : 'Select a conversation' }}</h2>
                <p>{{ $contacts->isEmpty() ? 'Message a seller from any listing.' : 'Choose a chat on the left to read and reply.' }}</p>
                <a href="/home">Browse listings ↗</a>
            </div>
        @endif
    </section>
</div>
@endsection
