<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting;

use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;

final class CurrentFont implements PrintSetting
{
    public function __construct(
        public FontType $font
    ) {
    }
}