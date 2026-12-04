<?php

namespace App\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($m) => ActivityLog::record('created', $m, null, $m->getAttributes()));

        static::updated(function ($m) {
            $changes = collect($m->getChanges())->except(['updated_at', 'stock', 'password', 'remember_token'])->all();
            if ($changes) {
                ActivityLog::record('updated', $m, null, $changes);
            }
        });

        static::deleted(fn ($m) => ActivityLog::record('deleted', $m));
    }

    public function activityLabel(): string
    {
        return (string) ($this->name ?? $this->number ?? $this->code ?? $this->getKey());
    }
}
