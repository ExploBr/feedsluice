<?php

namespace App\Enums;

enum StatusEnum: string
{
    case Ready = 'ready';
    case Queued = 'queued';
    case Processing = 'processing';
    case Failed = 'failed';
}
