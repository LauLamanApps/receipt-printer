<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Enum;

enum ImageWidthUnit: string
{
    case DOTS = '';
    case MILLIMETRES = 'mm';
    case PERCENT = '%';
}
