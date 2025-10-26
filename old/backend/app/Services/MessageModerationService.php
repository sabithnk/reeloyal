<?php

namespace App\Services;

use App\Models\Message;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MessageModerationService
{
    protected $bannedWords = [];
    protected $suspiciousPatterns = [];

    public function __construct()
    {
        // Load banned words and patterns from configuration
        $this->bannedWords = config('moderation.banned_words', []);
        $this->suspiciousPatterns = config('moderation.suspicious_patterns', []);
    }

    /**
     * Process a new message for moderation
     */
    public function processMessage(Message $message): void
    {
        try {
            // Skip moderation for system messages
            if ($message->type === Message::TYPE_SYSTEM) {
                return;
            }

            // Check for banned words
            if ($this->containsBannedWords($message->content)) {
                $this->handleBannedContent($message);
                return;
            }

            // Check for suspicious patterns
            if ($this->containsSuspiciousPatterns($message->content)) {
                $this->handleSuspiciousContent($message);
                return;
            }

            // Check for spam
            if ($this->isSpam($message)) {
                $this->handleSpam($message);
                return;
            }

            // Message passed moderation
            $message->update([
                'metadata' => array_merge($message->metadata ?? [], [
                    'moderation_status' => 'approved',
                    'moderated_at' => now()->toIso8601String()
                ])
            ]);
        } catch (\Exception $e) {
            Log::error('Message moderation failed: ' . $e->getMessage(), [
                'message_id' => $message->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Check if message contains banned words
     */
    protected function containsBannedWords(string $content): bool
    {
        $content = strtolower($content);
        
        foreach ($this->bannedWords as $word) {
            if (str_contains($content, strtolower($word))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if message contains suspicious patterns
     */
    protected function containsSuspiciousPatterns(string $content): bool
    {
        foreach ($this->suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if message is spam
     */
    protected function isSpam(Message $message): bool
    {
        // Check message frequency
        $recentMessages = Message::where('user_id', $message->user_id)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->count();

        if ($recentMessages > 10) {
            return true;
        }

        // Check for repeated content
        $repeatedContent = Message::where('user_id', $message->user_id)
            ->where('content', $message->content)
            ->where('created_at', '>=', now()->subHours(24))
            ->count();

        if ($repeatedContent > 3) {
            return true;
        }

        return false;
    }

    /**
     * Handle banned content
     */
    protected function handleBannedContent(Message $message): void
    {
        DB::transaction(function () use ($message) {
            // Delete the message
            $message->delete();

            // Create system message
            $message->conversation->messages()->create([
                'user_id' => $message->user_id,
                'content' => 'A message was removed due to inappropriate content.',
                'type' => Message::TYPE_SYSTEM
            ]);

            // Log the incident
            Log::warning('Banned content detected', [
                'message_id' => $message->id,
                'user_id' => $message->user_id,
                'conversation_id' => $message->conversation_id
            ]);

            // Notify admins if needed
            $this->notifyAdmins($message, 'banned_content');
        });
    }

    /**
     * Handle suspicious content
     */
    protected function handleSuspiciousContent(Message $message): void
    {
        DB::transaction(function () use ($message) {
            // Flag the message for review
            $message->update([
                'metadata' => array_merge($message->metadata ?? [], [
                    'moderation_status' => 'flagged',
                    'moderated_at' => now()->toIso8601String(),
                    'flag_reason' => 'suspicious_pattern'
                ])
            ]);

            // Log the incident
            Log::info('Suspicious content flagged for review', [
                'message_id' => $message->id,
                'user_id' => $message->user_id,
                'conversation_id' => $message->conversation_id
            ]);

            // Notify admins if needed
            $this->notifyAdmins($message, 'suspicious_content');
        });
    }

    /**
     * Handle spam
     */
    protected function handleSpam(Message $message): void
    {
        DB::transaction(function () use ($message) {
            // Delete the message
            $message->delete();

            // Create system message
            $message->conversation->messages()->create([
                'user_id' => $message->user_id,
                'content' => 'A message was removed due to spam detection.',
                'type' => Message::TYPE_SYSTEM
            ]);

            // Log the incident
            Log::warning('Spam detected', [
                'message_id' => $message->id,
                'user_id' => $message->user_id,
                'conversation_id' => $message->conversation_id
            ]);

            // Notify admins if needed
            $this->notifyAdmins($message, 'spam');
        });
    }

    /**
     * Notify admins about moderation issues
     */
    protected function notifyAdmins(Message $message, string $issue): void
    {
        $conversation = $message->conversation;
        
        // Get conversation admins
        $admins = $conversation->participants()
            ->where('role', 'admin')
            ->with('user')
            ->get()
            ->pluck('user');

        foreach ($admins as $admin) {
            // Send notification to admin
            // This will be implemented in the notification system
        }
    }

    /**
     * Review flagged message
     */
    public function reviewFlaggedMessage(Message $message, string $action, ?string $reason = null): void
    {
        if (($message->metadata['moderation_status'] ?? '') !== 'flagged') {
            throw new \Exception('Message is not flagged for review');
        }

        switch ($action) {
            case 'approve':
                $this->approveMessage($message);
                break;
            case 'delete':
                $this->deleteMessage($message, $reason);
                break;
            case 'warn':
                $this->warnUser($message, $reason);
                break;
            default:
                throw new \Exception('Invalid review action');
        }
    }

    /**
     * Approve flagged message
     */
    protected function approveMessage(Message $message): void
    {
        $message->update([
            'metadata' => array_merge($message->metadata ?? [], [
                'moderation_status' => 'approved',
                'moderated_at' => now()->toIso8601String(),
                'reviewed_at' => now()->toIso8601String()
            ])
        ]);
    }

    /**
     * Delete flagged message
     */
    protected function deleteMessage(Message $message, ?string $reason): void
    {
        DB::transaction(function () use ($message, $reason) {
            // Delete the message
            $message->delete();

            // Create system message
            $message->conversation->messages()->create([
                'user_id' => $message->user_id,
                'content' => 'A message was removed by a moderator.' . ($reason ? " Reason: $reason" : ''),
                'type' => Message::TYPE_SYSTEM
            ]);
        });
    }

    /**
     * Warn user about flagged message
     */
    protected function warnUser(Message $message, ?string $reason): void
    {
        DB::transaction(function () use ($message, $reason) {
            // Create warning message
            $message->conversation->messages()->create([
                'user_id' => $message->user_id,
                'content' => 'A moderator has issued a warning about your message.' . ($reason ? " Reason: $reason" : ''),
                'type' => Message::TYPE_SYSTEM
            ]);

            // Update message metadata
            $message->update([
                'metadata' => array_merge($message->metadata ?? [], [
                    'moderation_status' => 'warned',
                    'moderated_at' => now()->toIso8601String(),
                    'reviewed_at' => now()->toIso8601String(),
                    'warning_reason' => $reason
                ])
            ]);
        });
    }
} 