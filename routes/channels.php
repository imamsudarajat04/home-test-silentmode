<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Public channel for client communication
Broadcast::channel('client.{clientId}', function () {
    return true; // Public channel, no authentication needed for clients
});
