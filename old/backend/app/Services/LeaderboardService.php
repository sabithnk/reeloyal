<?php

namespace App\Services;

use App\Models\User;
use App\Models\Leaderboard;
use App\Models\LeaderboardEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use App\Notifications\LeaderboardAchievement;

class LeaderboardService
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Update leaderboard rankings
     */
    public function updateLeaderboardRankings(Leaderboard $leaderboard)
    {
        try {
            DB::beginTransaction();

            // Get all entries and sort by score
            $entries = $leaderboard->entries()
                ->orderBy('score', 'desc')
                ->get();

            $rank = 1;
            $previousScore = null;
            $previousRank = 1;

            foreach ($entries as $entry) {
                // If score is same as previous, use same rank
                if ($previousScore !== null && $entry->score === $previousScore) {
                    $rank = $previousRank;
                } else {
                    $previousRank = $rank;
                }

                // Update rank
                $entry->update(['rank' => $rank]);

                // Check for achievements
                $this->checkLeaderboardAchievements($entry, $rank);

                $previousScore = $entry->score;
                $rank++;
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update leaderboard rankings', [
                'leaderboard_id' => $leaderboard->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check for leaderboard achievements
     */
    protected function checkLeaderboardAchievements(LeaderboardEntry $entry, int $rank)
    {
        try {
            $user = $entry->user;
            $leaderboard = $entry->leaderboard;

            // Check if user has moved into top 3
            if ($rank <= 3) {
                $user->notify(new LeaderboardAchievement(
                    $leaderboard,
                    $rank,
                    $entry->score
                ));

                Log::info('Leaderboard achievement', [
                    'user_id' => $user->id,
                    'leaderboard_id' => $leaderboard->id,
                    'rank' => $rank,
                    'score' => $entry->score
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to check leaderboard achievements', [
                'entry_id' => $entry->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get current leaderboard
     */
    public function getCurrentLeaderboard($type = 'points')
    {
        try {
            $leaderboard = Leaderboard::where('type', $type)
                ->where('is_active', true)
                ->first();

            if (!$leaderboard) {
                return null;
            }

            $entries = $leaderboard->entries()
                ->with('user')
                ->orderBy('rank')
                ->get()
                ->map(function ($entry) {
                    return [
                        'rank' => $entry->rank,
                        'user' => [
                            'id' => $entry->user->id,
                            'name' => $entry->user->name,
                            'avatar' => $entry->user->avatar
                        ],
                        'score' => $entry->score,
                        'metadata' => $entry->metadata
                    ];
                });

            return [
                'id' => $leaderboard->id,
                'type' => $leaderboard->type,
                'title' => $leaderboard->title,
                'description' => $leaderboard->description,
                'start_date' => $leaderboard->start_date,
                'end_date' => $leaderboard->end_date,
                'entries' => $entries
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get current leaderboard', [
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's leaderboard position
     */
    public function getUserLeaderboardPosition(User $user, $type = 'points')
    {
        try {
            $leaderboard = Leaderboard::where('type', $type)
                ->where('is_active', true)
                ->first();

            if (!$leaderboard) {
                return null;
            }

            $entry = $leaderboard->entries()
                ->where('user_id', $user->id)
                ->first();

            if (!$entry) {
                return null;
            }

            return [
                'rank' => $entry->rank,
                'score' => $entry->score,
                'metadata' => $entry->metadata
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get user leaderboard position', [
                'user' => $user,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create new leaderboard
     */
    public function createLeaderboard($data)
    {
        try {
            DB::beginTransaction();

            $leaderboard = Leaderboard::create($data);

            DB::commit();
            return $leaderboard;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create leaderboard', [
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update leaderboard configuration
     */
    public function updateLeaderboardConfiguration($leaderboardId, $data)
    {
        try {
            DB::beginTransaction();

            $leaderboard = Leaderboard::findOrFail($leaderboardId);
            $leaderboard->update($data);

            DB::commit();
            return $leaderboard;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update leaderboard configuration', [
                'leaderboard_id' => $leaderboardId,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Deactivate leaderboard
     */
    public function deactivateLeaderboard($leaderboardId)
    {
        try {
            DB::beginTransaction();

            $leaderboard = Leaderboard::findOrFail($leaderboardId);
            $leaderboard->is_active = false;
            $leaderboard->save();

            DB::commit();
            return $leaderboard;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to deactivate leaderboard', [
                'leaderboard_id' => $leaderboardId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get leaderboard history
     */
    public function getLeaderboardHistory($type = 'points', $limit = 10)
    {
        try {
            $leaderboards = Leaderboard::where('type', $type)
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();

            return $leaderboards;
        } catch (\Exception $e) {
            Log::error('Failed to get leaderboard history', [
                'type' => $type,
                'limit' => $limit,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's leaderboard history
     */
    public function getUserLeaderboardHistory(User $user, $type = 'points', $limit = 10)
    {
        try {
            $entries = LeaderboardEntry::where('user_id', $user->id)
                ->whereHas('leaderboard', function ($query) use ($type) {
                    $query->where('type', $type);
                })
                ->with('leaderboard')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();

            return $entries;
        } catch (\Exception $e) {
            Log::error('Failed to get user leaderboard history', [
                'user_id' => $user->id,
                'type' => $type,
                'limit' => $limit,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 