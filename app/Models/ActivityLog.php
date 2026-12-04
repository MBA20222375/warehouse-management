<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $event, ?Model $subject = null, ?string $description = null, ?array $properties = null): self
    {
        $label = $subject ? class_basename($subject).' '.(method_exists($subject, 'activityLabel') ? $subject->activityLabel() : $subject->getKey()) : '';
        $properties = $properties ? collect($properties)->except(['password', 'remember_token'])->map(fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v))->all() : null;

        return static::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description ?? trim($label.' '.$event),
            'properties' => $properties,
        ]);
    }
}
