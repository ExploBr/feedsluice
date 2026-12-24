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
        private array $paramColumns = [],
    ) {
        //
    }

    public function map(array $row): ?ProductDto
    {
        $id = $this->extractString($row, 'id');
        $name = $this->extractString($row, 'name');
        $priceMinor = $this->parseNullablePriceToMinor($this->raw($row, 'price'));

        if ($id === null || $name === null || $priceMinor === null) {
            return null;
        }

        $stock = $this->parseStock($this->raw($row, 'stock'));
        $rawAvailable = $this->raw($row, 'is_available');

        $isAvailable = $rawAvailable !== null
            ? $this->parseBool($rawAvailable) && $stock > 0
            : $stock > 0;

        return new ProductDto(
            id: $id,
            name: $name,
            priceMinor: $priceMinor,
            currency: $this->extractString($row, 'currency') ?? $this->defaultCurrency,
            stock: $stock,
            isAvailable: $isAvailable,

            sku: $this->extractString($row, 'sku'),
            barcode: $this->extractString($row, 'barcode'),
            brand: $this->extractString($row, 'brand'),
            categoryId: $this->extractString($row, 'category_id'),
            categoryName: $this->extractString($row, 'category_name'),

            oldPriceMinor: $this->parseNullablePriceToMinor($this->raw($row, 'old_price')),
            vat: $this->extractString($row, 'vat'),
            description: $this->extractString($row, 'description'),
            url: $this->extractString($row, 'url'),
            condition: $this->extractString($row, 'condition') ?? 'new',

            weightGrams: $this->extractInt($row, 'weight_grams'),
            lengthMm: $this->extractInt($row, 'length_mm'),
            widthMm: $this->extractInt($row, 'width_mm'),
            heightMm: $this->extractInt($row, 'height_mm'),

            images: $this->extractImages($row),
            params: $this->extractParams($row),
        );
    }

    private function parsePriceToMinor(mixed $raw): int
    {
        $clean = preg_replace('/[^\d.]/', '', str_replace(',', '.', (string) $raw));
        $clean = rtrim($clean, '.');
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


    private function raw(array $row, string $dtoField): mixed
    {
        $column = $this->mapping[$dtoField] ?? null;

        if ($column === null || $column === '' || !array_key_exists($column, $row)) {
            return null;
        }

        return $row[$column];
    }


    private function extractString(array $row, string $dtoField): ?string
    {
        $value = $this->raw($row, $dtoField);

        if ($value === null || is_array($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function extractInt(array $row, string $dtoField): ?int
    {
        $value = $this->extractString($row, $dtoField);
        if ($value === null) {
            return null;
        }

        // Вычищаем пробелы и единицы измерения вроде "500 г" -> 500
        $digits = preg_replace('/[^\d]/', '', $value);

        return $digits === '' ? null : (int) $digits;
    }


    private function parseBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = mb_strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'да', 'в наличии', '+'], true);
    }


    private function extractImages(array $row): array
    {
        $raw = $this->raw($row, 'images') ?? ($row['pictures'] ?? null);

        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $urls = preg_split('/[\s,;]+/', trim($raw)) ?: [];

        return array_values(array_filter($urls, fn(string $url) => filter_var($url, FILTER_VALIDATE_URL) !== false));
    }


    private function extractParams(array $row): array
    {
        $params = [];

        if (isset($row['params']) && is_array($row['params'])) {
            $params = $row['params'];
        }

        // 2. Добавляем колонки из Excel/CSV, которые пользователь пометил как характеристики
        foreach ($this->paramColumns as $colName) {
            if (!array_key_exists($colName, $row)) {
                continue;
            }
            $val = trim((string) $row[$colName]);
            if ($val !== '') {
                $params[(string) $colName] = $val;
            }
        }

        return $params;
    }
}
