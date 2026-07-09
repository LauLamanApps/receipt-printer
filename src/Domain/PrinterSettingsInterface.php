<?php

declare(strict_types=1);

namespace LauLaman\ReceiptPrinter\Domain;

use LauLaman\ReceiptPrinter\Domain\Enum\FontType;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;

interface PrinterSettingsInterface
{
    public function setPrintSettings(PrintSettings $printSettings): void;
    public function getPrintSetting(string $printSetting): ?PrintSetting;
    public function getPrintSettings(): ?PrintSettings;
    public function getSupportedFont(FontType $font): SupportedFont;
}
