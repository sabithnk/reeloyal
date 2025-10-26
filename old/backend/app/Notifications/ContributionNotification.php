<?php

namespace App\Notifications;

use App\Models\Contribution;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContributionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $contribution;
    protected $action;

    public function __construct(Contribution $contribution, string $action)
    {
        $this->contribution = $contribution;
        $this->action = $action;
    }

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        $message = (new MailMessage)
            ->subject($this->getSubject())
            ->greeting('Hello ' . $notifiable->name)
            ->line($this->getMessage())
            ->line('Contribution Details:')
            ->line('Amount: $' . number_format($this->contribution->amount, 2))
            ->line('Type: ' . $this->contribution->type_label)
            ->line('Status: ' . $this->contribution->status_label)
            ->line('Date: ' . $this->contribution->formatted_payment_date);

        if ($this->contribution->hasReceipt()) {
            $message->action('Download Receipt', $this->contribution->receipt_url);
        }

        return $message;
    }

    public function toArray($notifiable)
    {
        return [
            'contribution_id' => $this->contribution->id,
            'action' => $this->action,
            'amount' => $this->contribution->amount,
            'type' => $this->contribution->type,
            'status' => $this->contribution->status,
            'payment_date' => $this->contribution->payment_date,
        ];
    }

    protected function getSubject()
    {
        switch ($this->action) {
            case 'created':
                return 'New Contribution Received';
            case 'updated':
                return 'Contribution Updated';
            case 'completed':
                return 'Contribution Completed';
            case 'failed':
                return 'Contribution Failed';
            case 'refunded':
                return 'Contribution Refunded';
            case 'receipt_uploaded':
                return 'Receipt Uploaded for Contribution';
            default:
                return 'Contribution Notification';
        }
    }

    protected function getMessage()
    {
        switch ($this->action) {
            case 'created':
                return 'A new contribution has been received.';
            case 'updated':
                return 'Your contribution has been updated.';
            case 'completed':
                return 'Your contribution has been completed successfully.';
            case 'failed':
                return 'Your contribution has failed. Please contact support for assistance.';
            case 'refunded':
                return 'Your contribution has been refunded.';
            case 'receipt_uploaded':
                return 'A receipt has been uploaded for your contribution.';
            default:
                return 'There is an update regarding your contribution.';
        }
    }
} 