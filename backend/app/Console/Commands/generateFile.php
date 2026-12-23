<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\SimpleExcel\SimpleExcelWriter;

#[Signature('app:generate-file')]
#[Description('реалистичный файл')]
class generateFile extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $path = storage_path('app/supplier_dirty.csv');
        $file = file_exists($path);
        if(!$file ){
        $handle = fopen($path, 'w');

        $writeWin1251 = function (array $row) use ($handle) {
            $encoded = array_map(
                fn($v) => mb_convert_encoding((string) $v, 'Windows-1251', 'UTF-8'),
                $row
            );
            fputcsv($handle, $encoded, ';');
        };

        // Имитируем мусорную шапку поставщика до реальных заголовков
        $writeWin1251(['Прайс-лист ООО "Поставщик Плюс"']);
        $writeWin1251(['Актуально на: ' . date('d.m.Y')]);
        $writeWin1251([]);

        // Реальная строка заголовков
        $writeWin1251(['Артикул', 'Наименование товара', 'Цена с НДС', 'Остаток', 'Бренд']);

        for ($i = 1; $i <= 20_000; $i++) {
            $writeWin1251([
                "ART-{$i}",
                "Дрель ударная \"Профи\" модель №{$i}; мощность 800Вт\nКомплект в кейсе",
                number_format(rand(1500, 95000) / 100, 2, ',', ' ') . ' BYN',
                $i % 15 === 0 ? 'под заказ' : rand(0, 50),
                $i % 7 === 0 ? '' : 'Bosch',
            ]);
        }

        fclose($handle);
        }


        $path = storage_path('app/supplier_dirty.xlsx');

        $writer = SimpleExcelWriter::create($path)->noHeaderRow();

        $writer->addRow(['Прайс-лист ООО "Поставщик Плюс"']);
        $writer->addRow(['Актуально на: ' . date('d.m.Y')]);
        $writer->addRow([]);

        $writer->addRow(['Артикул', 'Наименование товара', 'Цена с НДС', 'Остаток', 'Бренд']);

        for ($i = 1; $i <= 20_000; $i++) {
            $writer->addRow([
                "ART-{$i}",
                "Перфоратор аккумуляторный \"Профи\" модель №{$i}; мощность 800Вт\nКомплект в кейсе",
                number_format(rand(1500, 95000) / 100, 2, ',', ' ') . ' BYN',
                $i % 15 === 0 ? 'под заказ' : rand(0, 50),
                $i % 7 === 0 ? '' : 'Bosch',
            ]);
        }

        $writer->close();
    }
}
