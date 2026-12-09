<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    public function __construct(public Product $product) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'product_id' => $this->product->id,
            'message' => __(':name is low on stock (:stock left, minimum :min).', [
                'name' => $this->product->name, 'stock' => $this->product->stock, 'min' => $this->product->reorder_level,
            ]),
            // Relative, so the link keeps working on whatever host the app is served from.
            'url' => route('products.edit', $this->product, absolute: false),
        ];
    }
}
