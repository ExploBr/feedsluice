<?php

namespace App\Enums;

enum PlatformEnum: string
{
    case Yml = 'yml';
    case Avito = 'avito';
    case Kufar = 'kufar';
    case Wb = 'wb';
    case Ozon = 'ozon';
    case Csv = 'csv';
    

    public function label(): string
    {
        return match ($this) {
            self::Yml => 'Яндекс.Маркет (YML)',
            self::Avito => 'Авито',
            self::Kufar => 'Куфар',
            self::Wb => 'Wildberries',
            self::Ozon => 'Ozon',
            self::Csv => 'CSV-таблица',
        };
    }
}
