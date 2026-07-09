<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Contract;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;

interface PrinterDriverInterface
{
    public function supports(PrinterModelInterface $model): bool;

    public function encode(PrinterSettingsInterface $printerSettings, Command ...$commands): string;
}