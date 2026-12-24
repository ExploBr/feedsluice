<?php

namespace App\Actions;

use App\Models\Project;
use App\Models\ProjectItem;
use DateTimeInterface;

class FlushBatchToDb
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function handle(Project $project, array $batch, DateTimeInterface $syncStartedAt, array &$stats): void
    {
        $skus = array_keys($batch);

        $existingItems = ProjectItem::where('project_id', $project->id)
            ->whereIn('external_sku', $skus)
            ->get(['external_sku', 'price', 'row_hash', 'is_active'])
            ->keyBy('external_sku');


        $toUpsert = [];
        $unchangedSkus = [];
        $nowStr = $syncStartedAt->format('Y-m-d H:i:s');


        foreach ($batch as $sku => $dto) {

            $rowHash = hash('xxh3', implode('|', [
                $dto->name,
                $dto->priceMinor,
                $dto->oldPriceMinor ?? '',
                $dto->stock,
                $dto->categoryName ?? '',
                $dto->isAvailable ? '1' : '0',
            ]));

            $existing = $existingItems->get($sku);

            if ($existing === null) {
                $stats['added']++;
            } else {
                if ($existing->row_hash === $rowHash && $existing->is_active) {
                    $stats['unchanged']++;
                    $unchangedSkus[] = $sku;
                    continue;
                }
                if ((int) $existing->price !== $dto->priceMinor) {
                    $stats['updated_price']++;
                }
            }

            $toUpsert[] = [
                'project_id' => $project->id,
                'external_sku' => $sku,
                'name' => $dto->name,
                'price' => $dto->priceMinor,
                'old_price' => $dto->oldPriceMinor,
                'stock' => $dto->stock,
                'category_name' => $dto->categoryName,
                'row_hash' => $rowHash,
                'is_active' => $dto->isAvailable,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];
        }

        if ($toUpsert !== []) {
            ProjectItem::upsert(
                $toUpsert,
                ['project_id', 'external_sku'],
                ['name', 'price', 'old_price', 'stock', 'category_name', 'row_hash', 'is_active', 'updated_at']
            );
        }


        if ($unchangedSkus !== []) {
            ProjectItem::where('project_id', $project->id)
                ->whereIn('external_sku', $unchangedSkus)
                ->update(['updated_at' => $nowStr]);
        }
    }
}
