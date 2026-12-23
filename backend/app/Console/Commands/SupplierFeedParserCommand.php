<?php

namespace App\Console\Commands;

use App\Services\SupplierFeedParser;
use Generator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\SimpleExcel\SimpleExcelReader;

#[Signature('app:supplier-feed-parser')]
#[Description('Command description')]
class SupplierFeedParserCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $startTime = microtime(true);
        $memBefore = memory_get_usage(true);

        $parser = new SupplierFeedParser();
        [$headers, $rows] = $parser->parse(storage_path('app/supplier_dirty.xlsx'));

        // $headers можно сразу отдать на фронт в ЛК для маппинга колонок
        $this->info('Найденные колонки: ' . implode(', ', $headers));

        $count = 0;
        foreach ($rows as $row) {
            // Здесь работает маппинг полей юзера и сборка DTO
            $count++;
        }

        $peakMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
        $elapsed = round(microtime(true) - $startTime, 3);

       $this->info("Обработано строк: {$count} | Время: {$elapsed} сек | Пик RAM: {$peakMb} МБ");
    }


}
