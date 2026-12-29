<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('messages.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('typing.{first}.{second}', function ($user, $first, $second) {
    return in_array((int) $user->id, [(int) $first, (int) $second], true);
});
