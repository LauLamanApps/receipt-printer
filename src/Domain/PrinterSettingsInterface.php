<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain;

use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;

interface PrinterSettingsInterface
{
    public function setPrintSettings(PrintSettings $printSettings): void;
    public function getPrintSetting(string $printSetting): ?PrintSetting;
    public function getPrintSettings(): ?PrintSettings;
    public function getSupportedFont(FontType $font): SupportedFont;
}
