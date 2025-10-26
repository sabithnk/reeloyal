<?php

namespace App\Notifications;

use App\Models\Leaderboard;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class LeaderboardAchievement extends Notification
{
    use Queueable;

    protected $leaderboard;
    protected $rank;
    protected $score;

    /**
     * Create a new notification instance.
     *
     * @param  \App\Models\Leaderboard  $leaderboard
     * @param  int  $rank
     * @param  float  $score
     * @return void
     */
    public function __construct(Leaderboard $leaderboard, int $rank, float $score)
    {
        $this->leaderboard = $leaderboard;
        $this->rank = $rank;
        $this->score = $score;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database', 'broadcast', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $message = (new MailMessage)
            ->subject('Leaderboard Achievement! 🏆')
            ->greeting('Great Job!');

        if ($this->rank === 1) {
            $message->line("You're currently in 1st place on the {$this->leaderboard->title} leaderboard!")
                   ->line("Keep up the amazing work!");
        } else {
            $message->line("You've achieved rank #{$this->rank} on the {$this->leaderboard->title} leaderboard!")
                   ->line("Your current score is {$this->score}");
        }

        return $message->action('View Leaderboard', url('/leaderboard/' . $this->leaderboard->id));
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'leaderboard_id' => $this->leaderboard->id,
            'leaderboard_title' => $this->leaderboard->title,
            'rank' => $this->rank,
            'score' => $this->score,
            'achieved_at' => now()
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\BroadcastMessage
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'leaderboard_id' => $this->leaderboard->id,
            'leaderboard_title' => $this->leaderboard->title,
            'rank' => $this->rank,
            'score' => $this->score,
            'achieved_at' => now()
        ]);
    }
} 