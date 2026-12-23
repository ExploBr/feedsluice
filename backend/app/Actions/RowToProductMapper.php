<?php

namespace App\Actions;

use App\DTO\ProductDto;

class RowToProductMapper
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private array $mapping, // ['id' => 'Артикул', 'name' => 'Наименование товара', 'price' => 'Цена с НДС', 'stock' => 'Остаток', 'brand' => 'Бренд']
        private string $defaultCurrency = 'BYN',
    ) {
        //
    }

    public function map(array $row): ?ProductDto
    {
        $id = trim((string) ($row[$this->mapping['id'] ?? ''] ?? ''));
        $name = trim((string) ($row[$this->mapping['name'] ?? ''] ?? ''));

        if ($id === '' || $name === '') {
            return null;
        }

        return new ProductDto(
            id: $id,
            name: $name,
            price: $this->parseNullablePriceToMinor($row[$this->mapping['price'] ?? ''] ?? 0),
            currency: $this->defaultCurrency,
            stock: $this->parseStock($row[$this->mapping['stock'] ?? ''] ?? 0),
            brand: trim((string) ($row[$this->mapping['brand'] ?? ''] ?? '')) ?: null,
        );
    }

    private function parsePriceToMinor(mixed $raw): int
    {
        $clean = preg_replace('/[^\d.]/', '', str_replace(',', '.', (string) $raw));

        return (int) round((float) $clean * 100);
    }

    // Для nullable old_price удобно сделать обёртку:
    private function parseNullablePriceToMinor(mixed $raw): ?int
    {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        $minor = $this->parsePriceToMinor($raw);

        return $minor > 0 ? $minor : null;
    }
    private function parseStock(mixed $raw): int
    {
        // "под заказ" -> 0, "15 шт." -> 15
        $digits = preg_replace('/\D+/', '', (string) $raw);
        return $digits === '' ? 0 : (int) $digits;
    }


}
