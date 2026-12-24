<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('sync_runs')]
#[Fillable([
    'project_id',
    'status',
    'duration_ms',
    'memory_peak_mb',
    'stats',
    'error_message'
])]
class SyncRun extends Model
{

    protected function casts(): array
    {
        return [
            'stats' => 'array',
        ];
    }
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
