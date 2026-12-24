<?php

namespace App\Services;

use App\Actions\FeedExporter\AvitoXmlExporter;
use App\Actions\FeedExporter\YandexYmlExporter;
use App\Actions\FlushBatchToDb;
use App\Actions\RowToProductMapper;
use App\DTO\ProductDto;
use App\Enums\StatusEnum;
use App\Models\Project;
use App\Models\ProjectItem;
use DateTimeInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class FeedBuildService
{
    /**
     * Create a new class instance.
     */
    public function __construct(public FlushBatchToDb $flushBatch)
    {
        //
    }

    public function build(Project $project, string $sourceFilePath): void
    {
        $project->loadMissing(['rule', 'feeds']);
        // 1. Выбираем экспортер ДО цикла
        $exporter = match ($project->output_format) {
            'yandex' => new YandexYmlExporter(),
            'avito' => new AvitoXmlExporter(),
            // 'ozon' => new OzonYmlExporter(),
            // 'kufar' => new KufarXmlExporter(),
            default => throw new \InvalidArgumentException("Неизвестная площадка: {$project->output_format}"),
        };

        $mapper = new RowToProductMapper($project->rule->column_mapping, 'BYN');
        $parser = new SupplierFeedParser();

        // Постоянный путь (ссылка в БД не меняется при обновлении)
        $finalRelativePath = "feeds/{$project->uuid}.xml";
        $finalFullPath = Storage::disk('public')->path($finalRelativePath);
        $tempFullPath = $finalFullPath . '.tmp';

        File::ensureDirectoryExists(dirname($finalFullPath));

        // 2. Потоковая обработка: 1 строка прочитана -> DTO -> записана в .tmp
        [$headers, $rows] = $parser->parse($sourceFilePath);
        $exporter->open($tempFullPath, ['shop_name' => $project->name, 'currency' => 'BYN']);

        $exportedCount = 0;

        $startTime = microtime(true);
        $run = $project->runs()->create([
            'status' => StatusEnum::Processing,
            'duration_ms' => '0',
            'memory_peak_mb' => '0',
            'stats' => [],
            'created_at' => now(),
        ]);


        $syncStartedAt = now();
        $batch = [];
        $seenSkus = [];

        $stats = [
            'total' => 0,
            'added' => 0,
            'unchanged' => 0,
            'updated_price' => 0,
            'removed' => 0,
            'skipped_by_filter' => 0,
            'duplicates_in_file' => 0,
        ];
        try {


            foreach ($rows as $row) {
                $dto = $mapper->map($row);
                if ($dto === null) {
                    $stats['skipped_by_filter']++;
                    continue;
                }
                $externalSku = $dto->sku ?: $dto->id;

                if (isset($seenSkus[$externalSku])) {
                    $stats['duplicates_in_file']++;
                    continue;
                }
                $seenSkus[$externalSku] = true;

                $exporter->writeProduct($dto);
                $exportedCount++;

                $batch[$externalSku] = $dto;

                if (count($batch) >= 500) {
                     
                    $this->flushBatch->handle($project, $batch, $syncStartedAt, $stats);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $this->flushBatch->handle($project, $batch, $syncStartedAt, $stats);
                $batch = [];
            }

            $exporter->close();

            // 3. Атомарная подмена боевого файла (старая ссылка сразу отдаёт свежие данные)
            rename($tempFullPath, $finalFullPath);

            $stats['removed'] = ProjectItem::where('project_id', $project->id)
                ->where('is_active', true)
                ->where('updated_at', '<', $syncStartedAt)
                ->update([
                    'is_active' => false,
                    'stock' => 0,
                ]);
            $stats['total'] = $exportedCount;

            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk('public');

            $project->update([
                'output_file_path' => $disk->url($finalRelativePath),
                'items_count' => $exportedCount,
                'last_synced_at' => now(),
                'status' => StatusEnum::Ready,

            ]);


            $run->update([
                'status' => StatusEnum::Ready,
                'duration_ms' => (int) round((microtime(true) - $startTime) * 1000),
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'finished_at' => now(),
                'stats' => $stats
            ]);
        } catch (\Throwable $e) {

            if (isset($exporter)) {
                try {
                    $exporter->close();
                } catch (\Throwable) {
                }
            }
            @unlink($tempFullPath);
            $project->update(['status' => StatusEnum::Failed]);
            $run->update([
                'status' => StatusEnum::Failed,
                'duration_ms' => (int) round((microtime(true) - $startTime) * 1000),
                'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
            throw $e;
        }
    }




 
}
