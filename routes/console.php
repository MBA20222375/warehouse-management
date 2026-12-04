<?php

use App\Models\Batch;
use App\Models\StockLevel;
use App\Models\User;
use App\Notifications\ExpiryNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;

Artisan::command('warehouse:check-expiry {--days=30}', function () {
    $days = (int) $this->option('days');

    $withStock = fn ($q) => $q->whereIn('id', StockLevel::where('quantity', '>', 0)->select('batch_id'));
    $expired = $withStock(Batch::whereNotNull('expires_at')->where('expires_at', '<', today()))->count();
    $expiring = $withStock(Batch::whereNotNull('expires_at')->whereBetween('expires_at', [today(), today()->addDays($days)]))->count();

    if ($expired + $expiring > 0) {
        Notification::send(User::alertRecipients(), new ExpiryNotification($expiring, $expired));
    }

    $this->info("Expiring within {$days} days: {$expiring}. Already expired: {$expired}.");
})->purpose('Notify managers about batches that are expired or about to expire');

Schedule::command('warehouse:check-expiry')->dailyAt('07:00');
