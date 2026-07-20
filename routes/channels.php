<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\ChatConversation;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

/*
|--------------------------------------------------------------------------
| Chat Channels
|--------------------------------------------------------------------------
*/

// Private channel for individual chat conversations
Broadcast::channel('chat.{conversationId}', function ($user, $conversationId) {
    $conversation = ChatConversation::find($conversationId);

    if (!$conversation) {
        return false;
    }

    // Allow access if user owns the conversation or is an admin
    if ($conversation->user_id === $user->id) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
        ];
    }

    // Allow admins to access any conversation
    if ($user->role === 'Admin') {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
        ];
    }

    return false;
});

// Channel for admin notifications about new handoffs
Broadcast::channel('admin.handoffs', function ($user) {
    return $user->role === 'Admin';
});

// Channel for vendor notifications (if vendors can handle chats)
Broadcast::channel('vendor.{vendorId}.chats', function ($user, $vendorId) {
    return $user->role === 'Vendor' && $user->id == $vendorId;
});

/*
|--------------------------------------------------------------------------
| Presence Channels
|--------------------------------------------------------------------------
*/

// Presence channel for active support agents
Broadcast::channel('presence.support-agents', function ($user) {
    if (in_array($user->role, ['Admin', 'Vendor'])) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'avatar' => $user->avatar_url ?? null,
        ];
    }
    return false;
});

/*
|--------------------------------------------------------------------------
| Analytics Channels
|--------------------------------------------------------------------------
*/

// Private channel for analytics updates (Admin and Vendor only)
Broadcast::channel('analytics', function ($user) {
    if (in_array($user->role, ['Admin', 'Vendor'])) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
        ];
    }
    return false;
});
