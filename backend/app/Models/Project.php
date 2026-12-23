<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'id',
    'user_id',
    'uuid',
    'name',
    'source_type',
    'source_url',
    'output_format',
    'sync_interval_minutes',
    'next_sync_at',
    'last_synced_at',
    'status',
    'output_file_path',
    'items_count'
])]
/*
    $table->index(['status', 'next_sync_at']);
    $table->index('user_id');
*/
class Project extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public function rule(): HasOne
    {
        return $this->hasOne(ProjectRule::class);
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
