<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CoinRewardNotification extends Notification
{
    use Queueable;

    protected $amount;

    protected $reason;

    public function __construct($amount, $reason)
    {
        $this->amount = $amount;
        $this->reason = $reason;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => '🪙 New Coin Reward!',
            'message' => 'You received '.$this->amount.' coins! Reason: '.$this->reason,
            'link' => route('coins.index', [], false),
            'amount' => $this->amount,
            'reason' => $this->reason,
        ];
    }
}
