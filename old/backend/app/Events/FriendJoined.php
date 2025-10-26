<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Queue\SerializesModels;

class FriendJoined
{
    use SerializesModels;

    public $user;
    public $invitedFriend;

    /**
     * Create a new event instance.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\User  $invitedFriend
     * @return void
     */
    public function __construct(User $user, User $invitedFriend)
    {
        $this->user = $user;
        $this->invitedFriend = $invitedFriend;
    }
} 