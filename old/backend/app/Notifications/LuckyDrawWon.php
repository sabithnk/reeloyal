<?php

namespace App\Notifications;

use App\Models\LuckyDraw;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;

class LuckyDrawWon extends Notification
{
    use Queueable;

    protected $luckyDraw;
    protected $prizeAmount;

    /**
     * Create a new notification instance.
     *
     * @param  \App\Models\LuckyDraw  $luckyDraw
     * @param  float  $prizeAmount
     * @return void
     */
    public function __construct(LuckyDraw $luckyDraw, float $prizeAmount)
    {
        $this->luckyDraw = $luckyDraw;
        $this->prizeAmount = $prizeAmount;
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
        return (new MailMessage)
            ->subject('Congratulations! You Won a Lucky Draw! 🎉')
            ->greeting('You\'re a Winner!')
            ->line("You've won the lucky draw: {$this->luckyDraw->title}")
            ->line("Prize Amount: {$this->prizeAmount}")
            ->action('View Details', url('/lucky-draws/' . $this->luckyDraw->id))
            ->line('The prize amount has been credited to your wallet.');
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
            'lucky_draw_id' => $this->luckyDraw->id,
            'lucky_draw_title' => $this->luckyDraw->title,
            'prize_amount' => $this->prizeAmount,
            'won_at' => now()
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
            'lucky_draw_id' => $this->luckyDraw->id,
            'lucky_draw_title' => $this->luckyDraw->title,
            'prize_amount' => $this->prizeAmount,
            'won_at' => now()
        ]);
    }
} 