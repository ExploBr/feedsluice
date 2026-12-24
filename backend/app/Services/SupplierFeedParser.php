<?php

namespace App\Services;

use Generator;
use RuntimeException;
use SimpleXMLElement;
use Spatie\SimpleExcel\SimpleExcelReader;
use XMLReader;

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
            'xml' => $this->parseXml($filePath),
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
                    if (array_filter($row, fn($v) => trim((string) $v) !== '') === []) {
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

    private function parseXml(string $filePath, int $sampleSize = 20): array
    {
        $reader = new XMLReader();

        if (!$reader->open($filePath, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Не удалось открыть XML-файл');
        }

        $categories = [];
        $foundOffer = false;

        // 1. Попутно собираем <category>, пока не дойдём до первого <offer>
        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($reader->name === 'category') {
                $id = trim((string) $reader->getAttribute('id'));
                $parentId = trim((string) $reader->getAttribute('parentId'));
                $name = trim($reader->readString());

                if ($id !== '' && $name !== '') {
                    $categories[$id] = [
                        'name' => $name,
                        'parent_id' => $parentId !== '' ? $parentId : null,
                    ];
                }
                continue;
            }

            if ($reader->name === 'offer') {
                $foundOffer = true;
                break;
            }
        }

        if (!$foundOffer) {
            $reader->close();

            return [[], (function (): Generator{
                yield from []; })()];
        }

        $resolvedCategories = $this->resolveCategoryPaths($categories);

        $buffer = [];
        $allKeys = [];

        do {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'offer') {
                $row = $this->parseOfferXml($reader->readOuterXml(), $resolvedCategories);
                if ($row !== null) {
                    $buffer[] = $row;
                    foreach (array_keys($row) as $key) {
                        $allKeys[$key] = true;
                    }
                }
            }
        } while (count($buffer) < $sampleSize && $reader->next('offer'));

        unset($allKeys['params']);
        $headers = array_keys($allKeys);

 
        $generator = (function () use ($reader, $buffer, $resolvedCategories): Generator{
            try {
                foreach ($buffer as $bufferedRow) {
                    yield $bufferedRow;
                }

                while ($reader->next('offer')) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->name !== 'offer') {
                        continue;
                    }

                    $row = $this->parseOfferXml($reader->readOuterXml(), $resolvedCategories);
                    if ($row !== null) {
                        yield $row;
                    }
                }
            } finally {
                $reader->close();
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


    private function normalizeOffer(SimpleXMLElement $offer, array $categories = []): array
    {
        $row = [];

        foreach ($offer->attributes() as $attrName => $attrValue) {
            $row[$attrName] = trim((string) $attrValue);
        }

        $pictures = [];
        $params = [];

        foreach ($offer->children() as $tagName => $child) {
            if ($tagName === 'picture') {
                $url = trim((string) $child);
                if ($url !== '') {
                    $pictures[] = $url;
                }
                continue;
            }

            if ($tagName === 'param') {
                $paramName = trim((string) $child['name']);
                if ($paramName !== '') {
                    $unit = trim((string) $child['unit']);
                    $val = trim((string) $child);
                    $params[$paramName] = $unit !== '' ? "{$val} {$unit}" : $val;
                }
                continue;
            }

            $val = trim((string) $child);
            if ($val !== '') {
                $row[$tagName] = $val;
            }
        }

        if ($pictures !== []) {
            $row['pictures'] = $pictures;
        }

        if ($params !== []) {
            $row['params'] = $params;
        }

        if (isset($row['categoryId']) && isset($categories[$row['categoryId']])) {
            $row['category_name'] = $categories[$row['categoryId']];
        }

        return $row;
    }


    private function parseOfferXml(string $offerXml, array $categories): ?array
    {
        if ($offerXml === '') {
            return null;
        }
        $cleanXml = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $offerXml) ?? $offerXml;

        $prevUseErrors = libxml_use_internal_errors(true);
        try {
            $element = new SimpleXMLElement($cleanXml);
            return $this->normalizeOffer($element, $categories);
        } catch (\Throwable) {
            return null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
        }
    }


    private function resolveCategoryPaths(array $categories): array
    {
        $resolved = [];

        foreach ($categories as $id => $cat) {
            $path = [$cat['name']];
            $parentId = $cat['parent_id'];
            $visited = [$id => true];

            while ($parentId !== null && isset($categories[$parentId]) && !isset($visited[$parentId])) {
                $visited[$parentId] = true;
                array_unshift($path, $categories[$parentId]['name']);
                $parentId = $categories[$parentId]['parent_id'];
            }

            $resolved[(string) $id] = implode(' / ', $path);
        }

        return $resolved;
    }
}
