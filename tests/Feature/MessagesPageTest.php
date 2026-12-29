<?php

use App\Models\Annonce;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\ViewErrorBag;

function inboxData(): array
{
    return [
        'errors' => new ViewErrorBag,
        'contacts' => collect(),
        'activeContact' => null,
        'messages' => collect(),
        'listing' => null,
        'cities' => collect(['Safi']),
        'unread' => false,
    ];
}

test('inbox and read acknowledgements require authentication', function () {
    $this->get('/messages')->assertRedirect(route('login'));
    $this->post('/messages/read/1/2')->assertRedirect(route('login'));
});

test('empty inbox has no composer', function () {
    $this->withoutVite()->actingAs((new User(['first_name' => 'Imad']))->forceFill(['id' => 2]));
    $this->view('messages', inboxData())->assertSee('Your inbox is empty')
        ->assertSee('Browse listings')->assertDontSee('id="composer"', false);
});

test('active conversation renders listing, message history and correct recipient', function () {
    $this->withoutVite()->actingAs((new User(['first_name' => 'Imad']))->forceFill(['id' => 2]));
    $message = (new Message(['sender_id' => 8, 'receiver_id' => 2, 'content' => '<b>Hello</b>']))
        ->forceFill(['id' => 75, 'created_at' => now()]);
    $contact = (new User(['first_name' => 'Yassine', 'last_name' => 'Amrani']))
        ->forceFill(['id' => 8, 'preview' => $message, 'unread_count' => 0, 'is_online' => true]);
    $item = (new Annonce(['title' => 'Camera', 'price' => 420]))->forceFill(['id' => 14])
        ->setRelation('images', collect());
    $data = inboxData();
    $data['contacts']->push($contact);
    $data['activeContact'] = $contact;
    $data['messages']->push($message);
    $data['listing'] = $item;
    $this->view('messages', $data)->assertSee('Yassine Amrani')->assertSee('Online')
        ->assertSee('class="chat-back"', false)->assertSee('class="chat-back return"', false)
        ->assertSee('id="typing" hidden', false)->assertSee('/discover/chat-transition.js')
        ->assertSee('420 €')->assertSee(route('product.details', 14))
        ->assertSee('view-transition-name:listing-14')->assertSee('view-transition-name:seller-chat')
        ->assertSee('name="receiver_id" value="8"', false)->assertSee('name="annonce_id" value="14"', false)
        ->assertSee('<b>Hello</b>')->assertDontSee('<b>Hello</b>', false);
});

test('new chats support an empty history without a listing', function () {
    $this->withoutVite()->actingAs((new User(['first_name' => 'Imad']))->forceFill(['id' => 2]));
    $contact = (new User(['first_name' => 'Sara', 'last_name' => 'Bennani']))
        ->forceFill(['id' => 9, 'preview' => null, 'is_online' => false, 'unread_count' => 0]);
    $data = inboxData();
    $data['contacts']->push($contact);
    $data['activeContact'] = $contact;
    $this->view('messages', $data)->assertSee('Offline')->assertDontSee('View listing')
        ->assertSee('Send a message to start the conversation.')->assertSee('name="receiver_id" value="9"', false);
});
