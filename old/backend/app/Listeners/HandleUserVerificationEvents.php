<?php

namespace App\Listeners;

use App\Events\UserVerified;
use App\Events\UserFullyVerified;
use App\Services\GamificationService;
use App\Services\BadgeAwardingService;
use Illuminate\Support\Facades\Log;

class HandleUserVerificationEvents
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
     * Handle basic verification event
     */
    public function handleBasicVerification(UserVerified $event)
    {
        try {
            $user = $event->user;

            // Award points for basic verification
            $this->gamificationService->awardTaskPoints(
                $user->taskProgress()->where('task_type', 'verification')->first()
            );

            // Check for verification-related badges
            $this->badgeAwardingService->checkAndAwardBadges($user, 'verification', [
                'type' => 'basic',
                'verified_at' => $user->verified_at
            ]);

            Log::info('Basic verification completed', [
                'user_id' => $user->id,
                'verified_at' => $user->verified_at
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle basic verification', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle full verification event
     */
    public function handleFullVerification(UserFullyVerified $event)
    {
        try {
            $user = $event->user;

            // Award points for full verification
            $this->gamificationService->awardTaskPoints(
                $user->taskProgress()->where('task_type', 'full_verification')->first()
            );

            // Check for verification-related badges
            $this->badgeAwardingService->checkAndAwardBadges($user, 'verification', [
                'type' => 'full',
                'verified_at' => $user->fully_verified_at
            ]);

            Log::info('Full verification completed', [
                'user_id' => $user->id,
                'verified_at' => $user->fully_verified_at
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle full verification', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
} 