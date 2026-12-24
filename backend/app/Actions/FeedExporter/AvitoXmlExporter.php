<?php

namespace App\Actions\FeedExporter;

use App\DTO\ProductDto;

class AvitoXmlExporter extends BaseXmlFeedExporter
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    protected function writeHeader(array $meta): void
    {
        $this->writer->startElement('Ads');
        $this->writer->writeAttribute('formatVersion', '3');
        $this->writer->writeAttribute('target', 'Avito.ru');
    }

    protected function writeItem(ProductDto $product): void
    {
        if ($product->stock <= 0) {
            return; // На Авито обычно не выгружают товары с 0 остатком
        }

        $this->writer->startElement('Ad');
        $this->tag('Id', $product->id);
        $this->tag('Title', mb_substr($product->name, 0, 50));
        $this->tag('Price', (int) round($product->priceMinor));
        $this->tag('Brand', $product->brand);
        $this->writer->endElement(); // Ad
    }

    protected function writeFooter(): void
    {
        $this->writer->endElement(); // Ads
    }
}
