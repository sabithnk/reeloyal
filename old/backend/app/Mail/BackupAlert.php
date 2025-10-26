<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackupAlert extends Mailable
{
    use Queueable, SerializesModels;

    public $alerts;

    /**
     * Create a new message instance.
     */
    public function __construct(array $alerts)
    {
        $this->alerts = $alerts;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Backup System Alert')
            ->markdown('emails.backup-alert')
            ->with([
                'alerts' => $this->alerts,
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);
    }
} 