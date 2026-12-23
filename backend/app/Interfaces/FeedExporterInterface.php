<?php

namespace App\Interfaces;

use App\DTO\ProductDto;

interface FeedExporterInterface
{
    public function open(string $tempPath, array $meta = []): void;
    public function writeProduct(ProductDto $product): void;
    public function close(): void;
}
