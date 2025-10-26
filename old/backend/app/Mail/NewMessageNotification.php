<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewMessageNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    public function build()
    {
        $subject = $this->message->type === 'announcement'
            ? "New Announcement: {$this->message->subject}"
            : "New Message: {$this->message->subject}";

        return $this->subject($subject)
            ->markdown('emails.messages.new-message')
            ->with([
                'message' => $this->message,
                'sender' => $this->message->sender,
                'recipient' => $this->message->recipient,
                'chapter' => $this->message->chapter
            ]);
    }
} 