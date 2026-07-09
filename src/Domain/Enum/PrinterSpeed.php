<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Enum;

enum PrinterSpeed
{
    case HIGH;
    case MEDIUM;
    case LOW;
}
