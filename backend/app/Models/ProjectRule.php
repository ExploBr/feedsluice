<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'column_mapping',
    'filter_rules',
    'pricing_rules',
    'category_mapping'
])]
class ProjectRule extends Model
{
        protected function casts(): array
    {
        return [
            'column_mapping' => 'array',
            'filter_rules' => 'array',
            'pricing_rules' => 'array',
            'category_mapping' => 'array',
        ];
    }
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
