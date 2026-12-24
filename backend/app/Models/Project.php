<?php

namespace App\Models;

use App\Enums\StatusEnum;
use App\Enums\TypeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'uuid',
    'name',
    'source_type',
    'source_url',
    'sync_interval_minutes',
    'next_sync_at',
    'last_synced_at',
    'status',
    'items_count',
])]
class Project extends Model
{
    protected function casts(): array
    {
        return [
            'sync_interval_minutes' => 'integer',
            'next_sync_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'items_count' => 'integer',
            'status' => StatusEnum::class,
            'source_type' => TypeEnum::class
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid(); // или Str::orderedUuid()
            }
        });
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rule(): HasOne
    {
        return $this->hasOne(ProjectRule::class);
    }

    public function feeds(): HasMany
    {
        return $this->hasMany(ProjectFeed::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProjectItem::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }
}
