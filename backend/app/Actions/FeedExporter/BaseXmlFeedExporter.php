<?php

namespace App\Actions\FeedExporter;

use App\DTO\ProductDto;
use App\Interfaces\FeedExporterInterface;

abstract class BaseXmlFeedExporter implements FeedExporterInterface
{
 
    protected \XMLWriter $writer;
    protected int $writtenCount = 0;
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

        public function open(string $tempPath, array $meta = []): void
    {
        $this->writer = new \XMLWriter();
        $this->writer->openURI($tempPath);
        $this->writer->setIndent(true);
        $this->writer->setIndentString('  ');
        $this->writer->startDocument('1.0', 'UTF-8');
        $this->writeHeader($meta);
    }

    public function writeProduct(ProductDto $product): void
    {
        $this->writeItem($product);
        $this->writtenCount++;

        // Сбрасываем буфер на диск каждые 500 товаров, чтобы не держать в RAM
        if ($this->writtenCount % 500 === 0) {
            $this->writer->flush();
        }
    }

    public function close(): void
    {
        $this->writeFooter();
        $this->writer->endDocument();
        $this->writer->flush();
    }

    protected function tag(string $name, string|int|float|null $value, array $attrs = []): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $this->writer->startElement($name);
        foreach ($attrs as $k => $v) {
            $this->writer->writeAttribute($k, (string) $v);
        }
        $this->writer->text((string) $value);
        $this->writer->endElement();
    }

    abstract protected function writeHeader(array $meta): void;
    abstract protected function writeItem(ProductDto $product): void;
    abstract protected function writeFooter(): void;
}
