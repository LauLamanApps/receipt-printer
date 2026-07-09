<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Contract;

use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;

interface TextNormalizerInterface
{
    public function normalize(string $text, PrinterSettingsInterface $printerSettings): string;
}