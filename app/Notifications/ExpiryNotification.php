<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ExpiryNotification extends Notification
{
    public function __construct(public int $expiringCount, public int $expiredCount) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'expiry',
            'message' => __(':expiring batches expire soon and :expired have already expired.', [
                'expiring' => $this->expiringCount, 'expired' => $this->expiredCount,
            ]),
            'url' => route('reports.show', 'expiry'),
        ];
    }
}
