<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'external_sku',
    'name',
    'price',
    'old_price',
    'stock',
    'category_name',
    'row_hash',
    'is_active',
])]

/*
    $table->unique(['project_id', 'external_sku']);
    $table->index(['project_id', 'is_active']);
*/
class ProjectItem extends Model
{
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }


    protected function priceRub(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes) => round($attributes['price'] / 100, 2),
            set: fn(float $value) => ['price' => (int) round($value * 100)],
        );
    }

    protected function oldPriceRub(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes): ?float => isset($attributes['old_price'])
                ? round($attributes['old_price'] / 100, 2)
                : null,
            set: fn(?float $value): array => [
                'old_price' => $value !== null ? (int) round($value * 100) : null,
            ],
        );
    }
}
