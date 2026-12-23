<?php

namespace App\DTO;

use Illuminate\Support\Collection;

readonly class ProductDto
{
 
    public function __construct(
        public string $id,
        public string $name,
        public float $price,
        public string $currency,
        public int $stock,
        public ?string $brand = null,
        public ?string $category = null,
        public ?string $description = null,
        public array $images = [],
        public array $params = [],
    ) {}
}
