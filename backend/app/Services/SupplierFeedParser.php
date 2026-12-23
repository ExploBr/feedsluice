<?php

namespace App\Services;

use Generator;
use Spatie\SimpleExcel\SimpleExcelReader;

class SupplierFeedParser
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }


    public function parse(string $filePath): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'csv', 'txt' => $this->parseCsv($filePath),
            'xlsx' => $this->parseXlsx($filePath),
            default => throw new \InvalidArgumentException("Неподдерживаемый формат: {$ext}"),
        };
    }



    private function parseCsv(string $filePath): array
    {

        $sample = file_get_contents($filePath, false, null, 0, 8192) ?: '';
        $encoding = $this->detectEncoding($sample);
        $utf8Sample = $encoding === 'UTF-8'
            ? $sample
            : mb_convert_encoding($sample, 'UTF-8', $encoding);

        $delimiter = $this->detectDelimiter($utf8Sample);

        $handle = fopen($filePath, 'rb');
        if ($encoding !== 'UTF-8') {
            stream_filter_append($handle, "convert.iconv.{$encoding}/UTF-8//IGNORE");
        } elseif (str_starts_with($sample, "\xEF\xBB\xBF")) {
            fseek($handle, 3);
        }
        $headers = [];
        while (($row = fgetcsv($handle, null, $delimiter)) !== false) {
            $nonEmpty = array_filter($row, fn($v) => trim((string) $v) !== '');
            if (count($nonEmpty) >= 3) {
                $headers = array_map(fn($h) => trim((string) $h), $row);
                break;
            }
        }
        $generator = (function () use ($handle, $delimiter, $headers): Generator{
            $headerCount = count($headers);
            try {
                while (($row = fgetcsv($handle, null, $delimiter)) !== false) {
                    if (array_filter($row) === []) {
                        continue;
                    }
                    $row = array_pad(array_slice($row, 0, $headerCount), $headerCount, null);
                    yield array_combine($headers, $row);
                }
            } finally {
                fclose($handle);
            }
        })();

        return [$headers, $generator];
    }

    private function parseXlsx(string $filePath): array
    {
        $reader = SimpleExcelReader::create($filePath)->noHeaderRow();
        /** @var Generator $iterator */
        $iterator = $reader->getRows()->getIterator();

        $headers = [];
        while ($iterator->valid()) {
            $row = $iterator->current();
            $iterator->next();

            $nonEmpty = array_filter($row, fn($v) => trim((string) $v) !== '');
            if (count($nonEmpty) >= 3) {
                $headers = array_map(fn($h) => trim((string) $h), $row);
                break;
            }
        }

        $generator = (function () use ($iterator, $headers): Generator{
            $headerCount = count($headers);

            while ($iterator->valid()) {
                $row = $iterator->current();
                $iterator->next();

                if (array_filter($row, fn($v) => trim((string) $v) !== '') === []) {
                    continue;
                }

                $row = array_pad(array_slice($row, 0, $headerCount), $headerCount, null);
                yield array_combine($headers, $row);
            }
        })();

        return [$headers, $generator];
    }

    private function detectEncoding(string $sample): string
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $sample);

        if (mb_check_encoding($clean, 'UTF-8')) {
            return 'UTF-8';
        }

        $detected = mb_detect_encoding($clean, ['Windows-1251', 'CP866', 'KOI8-R', 'ISO-8859-1'], true);

        return $detected ?: 'Windows-1251';
    }

    private function detectDelimiter(string $utf8Sample): string
    {
        $lines = array_slice(explode("\n", $utf8Sample), 0, 15);
        $candidates = [';' => 0, ',' => 0, "\t" => 0, '|' => 0];
        foreach ($lines as $line) {
            foreach ($candidates as $char => &$count) {
                $count += substr_count($line, $char);
            }
        }

        arsort($candidates);

        return (string) array_key_first($candidates);
    }
}
