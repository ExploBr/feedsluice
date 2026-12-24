<?php

namespace App\DTO;

use Illuminate\Support\Collection;

readonly class ProductDto
{

    public function __construct(
        // Обязательное ядро
        public string $id,
        public string $name,
        public int $priceMinor,
        public string $currency,
        public int $stock,
        public bool $isAvailable,

        // Идентификация и категории
        public ?string $sku = null,
        public ?string $barcode = null,
        public ?string $brand = null,
        public ?string $categoryId = null,
        public ?string $categoryName = null,

        // Коммерция и описание
        public ?int $oldPriceMinor = null,
        public ?string $vat = null,
        public ?string $description = null,
        public ?string $url = null,
        public string $condition = 'new',

        // Логистика и габариты
        public ?int $weightGrams = null,
        public ?int $lengthMm = null,
        public ?int $widthMm = null,
        public ?int $heightMm = null,

        // Медиа и динамические характеристики
        public array $images = [],
        public array $params = [],
    ) {}
}
