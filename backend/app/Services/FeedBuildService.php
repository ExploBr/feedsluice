<?php

namespace App\Services;

use App\Actions\RowToProductMapper;

class FeedBuildService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function build(FeedConfig $feedConfig, string $sourceFilePath): void
    {
        // 1. Выбираем экспортер ДО цикла
        $exporter = match ($feedConfig->marketplace) {
            'yandex' => new YandexYmlExporter(),
            'avito' => new AvitoXmlExporter(),
            // 'ozon' => new OzonYmlExporter(),
            // 'kufar' => new KufarXmlExporter(),
            default => throw new \InvalidArgumentException("Неизвестная площадка: {$feedConfig->marketplace}"),
        };

        $mapper = new RowToProductMapper($feedConfig->column_mapping, $feedConfig->currency);
        $parser = new SupplierFeedParser();

        // Постоянный путь (ссылка в БД не меняется при обновлении)
        $finalRelativePath = "feeds/{$feedConfig->uuid}.xml";
        $finalFullPath = Storage::disk('public')->path($finalRelativePath);
        $tempFullPath = $finalFullPath . '.tmp';

        File::ensureDirectoryExists(dirname($finalFullPath));

        // 2. Потоковая обработка: 1 строка прочитана -> DTO -> записана в .tmp
        [$headers, $rows] = $parser->parse($sourceFilePath);
        $exporter->open($tempFullPath, ['shop_name' => $feedConfig->shop_name, 'currency' => $feedConfig->currency]);

        $exportedCount = 0;
        try {
            foreach ($rows as $row) {
                $dto = $mapper->map($row);
                if ($dto === null) {
                    continue;
                }

                $exporter->writeProduct($dto);
                $exportedCount++;
            }

            $exporter->close();

            // 3. Атомарная подмена боевого файла (старая ссылка сразу отдаёт свежие данные)
            rename($tempFullPath, $finalFullPath);

            // 4. Обновляем метаданные в БД (ссылка остаётся той же)
            $feedConfig->update([
                'public_url' => Storage::disk('public')->url($finalRelativePath),
                'items_count' => $exportedCount,
                'last_synced_at' => now(),
                'status' => 'ready',
            ]);
        } catch (\Throwable $e) {
            @unlink($tempFullPath); // Удаляем битый временный файл при ошибке
            $feedConfig->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    }
}
