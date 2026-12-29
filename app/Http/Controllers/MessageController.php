<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Annonce;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'user_id' => 'nullable|integer|min:1',
            'annonce_id' => 'nullable|integer|min:1',
        ]);
        $me = $request->user()->id;
        $other = $request->integer('user_id');
        $messages = collect();
        $listing = null;

        if ($other) {
            $messages = Message::where(fn ($q) => $q->where('sender_id', $me)->where('receiver_id', $other))
                ->orWhere(fn ($q) => $q->where('sender_id', $other)->where('receiver_id', $me))
                ->orderBy('id')->get();

            $this->markRead($other, $messages->last()?->id ?? 0);
            $listingId = $request->integer('annonce_id') ?: $messages->last(fn ($m) => $m->annonce_id)?->annonce_id;
            if ($listingId) {
                $listing = Annonce::with('images')->whereIn('user_id', [$me, $other])->find($listingId);
            }
        }

        // One row per conversation, including the latest message and its unread count.
        $threads = Message::where('sender_id', $me)->orWhere('receiver_id', $me)
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS contact_id', [$me])
            ->selectRaw('MAX(id) AS latest_id, SUM(CASE WHEN receiver_id = ? AND NOT is_read THEN 1 ELSE 0 END) AS unread', [$me])
            ->groupBy('contact_id')->orderByDesc('latest_id')->get()->keyBy('contact_id');
        $latest = Message::whereIn('id', $threads->pluck('latest_id'))->get()->keyBy('id');
        $ids = $threads->keys();
        if ($other && !$threads->has($other)) {
            $ids->prepend($other);
        }
        $users = User::whereIn('id', $ids)->get()->keyBy('id');
        $online = DB::table('sessions')->whereIn('user_id', $ids)
            ->where('last_activity', '>', now()->subMinutes(5)->timestamp)->pluck('user_id')->flip();
        $contacts = $ids->map(fn ($id) => $users->get($id))->filter();
        foreach ($contacts as $contact) {
            $thread = $threads->get($contact->id);
            $contact->preview = $latest->get($thread?->latest_id);
            $contact->unread_count = $thread?->unread ?? 0;
            $contact->is_online = $online->has($contact->id);
        }
        $activeContact = $users->get($other);
        abort_if($other && !$activeContact, 404);

        $cities = Annonce::where('status', 'active')->distinct()->orderBy('location')->pluck('location');
        $unread = $contacts->sum('unread_count') > 0;

        return view('messages', compact('contacts', 'activeContact', 'messages', 'listing', 'cities', 'unread'));
    }

    public function markRead(int $sender, int $through)
    {
        Message::where('receiver_id', auth()->id())->where('sender_id', $sender)
            ->where('id', '<=', $through)->where('is_read', false)->update(['is_read' => true]);

        return response()->noContent();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'receiver_id' => 'required|integer|exists:users,id',
            'annonce_id' => 'nullable|integer|exists:annonces,id',
        ]);
        $message = Message::create(['sender_id' => auth()->id()] + $validated);

        MessageSent::dispatch($message);

        return response()->json($message);
    }
}
