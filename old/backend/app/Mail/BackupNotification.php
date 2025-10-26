<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackupNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $notificationData;

    /**
     * Create a new message instance.
     */
    public function __construct(array $notificationData)
    {
        $this->notificationData = $notificationData;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject($this->notificationData['title'])
            ->markdown('emails.backup-notification')
            ->with([
                'title' => $this->notificationData['title'],
                'message' => $this->notificationData['message'],
                'data' => $this->notificationData['data'],
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);
    }
} 