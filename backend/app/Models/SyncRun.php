<?php

namespace App\Models;

use App\Enums\StatusEnum;
use App\Enums\TypeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('sync_runs')]
#[Fillable([
    'project_id',
    'project_feed_id',
    'type',
    'status',
    'duration_ms',
    'memory_peak_mb',
    'stats',
    'error_message',
])]
class SyncRun extends Model
{
    protected function casts(): array
    {
        return [
            'duration_ms' => 'integer',
            'memory_peak_mb' => 'integer',
            'stats' => 'array',
            'status' => StatusEnum::class,
            'type' => TypeEnum::class
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function feed(): BelongsTo
    {
        return $this->belongsTo(ProjectFeed::class, 'project_feed_id');
    }
}
