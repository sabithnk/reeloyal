<?php

namespace App\Listeners;

use App\Events\FriendInvited;
use App\Events\FriendJoined;
use App\Services\GamificationService;
use App\Services\BadgeAwardingService;
use Illuminate\Support\Facades\Log;

class HandleFriendInvitationEvents
{
    protected $gamificationService;
    protected $badgeAwardingService;

    public function __construct(
        GamificationService $gamificationService,
        BadgeAwardingService $badgeAwardingService
    ) {
        $this->gamificationService = $gamificationService;
        $this->badgeAwardingService = $badgeAwardingService;
    }

    /**
     * Handle friend invitation
     */
    public function handleFriendInvited(FriendInvited $event)
    {
        try {
            $user = $event->user;
            $invitedEmail = $event->invitedEmail;

            // Process friend invitation for verification task
            $this->gamificationService->processFriendInvitation($user, $invitedEmail);

            // Check for invitation-related badges
            $this->badgeAwardingService->checkAndAwardBadges($user, 'invitation', [
                'invited_email' => $invitedEmail
            ]);

            Log::info('Friend invitation processed', [
                'user_id' => $user->id,
                'invited_email' => $invitedEmail
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle friend invitation', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle friend joined
     */
    public function handleFriendJoined(FriendJoined $event)
    {
        try {
            $user = $event->user;
            $invitedFriend = $event->invitedFriend;

            // Process friend joined for verification task
            $this->gamificationService->processFriendInvitation($user, $invitedFriend);

            // Check for invitation-related badges
            $this->badgeAwardingService->checkAndAwardBadges($user, 'invitation', [
                'friend_id' => $invitedFriend->id,
                'friend_name' => $invitedFriend->name
            ]);

            Log::info('Friend joined processed', [
                'user_id' => $user->id,
                'friend_id' => $invitedFriend->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle friend joined', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
} 