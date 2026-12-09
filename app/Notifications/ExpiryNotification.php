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
            // Relative, so the link keeps working on whatever host the app is served from.
            'url' => route('reports.show', 'expiry', absolute: false),
        ];
    }
}
