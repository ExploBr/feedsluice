<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'column_mapping',
    'import_filter_rules',
])]
class ProjectRule extends Model
{
    protected function casts(): array
    {
        return [
            'column_mapping' => 'array',
            'import_filter_rules' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}