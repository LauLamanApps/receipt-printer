<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\PrinterSetting;

use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont\CharacterSize;

final readonly class SupportedFont
{
    public function __construct(
        public FontType $font,
        public CharacterSize $characterSize
    ) {
    }
}