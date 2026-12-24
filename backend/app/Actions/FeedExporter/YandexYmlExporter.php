<?php

namespace App\Actions\FeedExporter;

use App\DTO\ProductDto;

class YandexYmlExporter extends BaseXmlFeedExporter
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
        $this->writer->startDtd('yml_catalog', null, 'shops.dtd');
        $this->writer->endDtd();

        $this->writer->startElement('yml_catalog');
        $this->writer->writeAttribute('date', date('Y-m-d\TH:i:sP'));
        $this->writer->startElement('shop');
        $this->tag('name', $meta['shop_name'] ?? 'Магазин');

        $this->writer->startElement('currencies');
        $this->tag('currency', ' ', ['id' => $meta['currency'] ?? 'BYN', 'rate' => '1']);
        $this->writer->endElement();

        $this->writer->startElement('offers');
    }

    protected function writeItem(ProductDto $product): void
    {
        $this->writer->startElement('offer');
        $this->writer->writeAttribute('id', $product->id);
        $this->writer->writeAttribute('available', $product->stock > 0 ? 'true' : 'false');

        $this->tag('name', $product->name);
        $this->tag('price', $product->priceMinor);
        $this->tag('currencyId', $product->currency);
        $this->tag('vendor', $product->brand);
        $this->tag('count', $product->stock);

        $this->writer->endElement(); // offer
    }

    protected function writeFooter(): void
    {
        $this->writer->endElement(); // offers
        $this->writer->endElement(); // shop
        $this->writer->endElement(); // yml_catalog
    }
}
