<?php

declare(strict_types=1);

namespace LauLaman\ReceiptPrinter\Domain\Contract;

use LauLaman\ReceiptPrinter\Domain\PrinterSettingsInterface;

interface TextNormalizerInterface
{
    public function normalize(string $text, PrinterSettingsInterface $printerSettings): string;
}