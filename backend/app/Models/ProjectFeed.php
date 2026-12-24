<?php

namespace App\Models;

use App\Enums\PlatformEnum;
use App\Enums\StatusEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'project_id',
    'uuid',
    'name',
    'platform',
    'is_active',
    'filter_rules',
    'pricing_rules',
    'category_mapping',
    'platform_settings',
    'status',
    'output_file_path',
    'exported_items_count',
    'last_generated_at',
    'error_message',
])]
class ProjectFeed extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'filter_rules' => 'array',
            'pricing_rules' => 'array',
            'category_mapping' => 'array',
            'platform_settings' => 'array',
            'exported_items_count' => 'integer',
            'last_generated_at' => 'datetime',
            'status' => StatusEnum::class,
            'platform' => PlatformEnum::class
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
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }
}