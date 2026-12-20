<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Contract;

use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;

/**
 * A driver that knows its own models, so a printer can be chosen by name, e.g.
 * in the configuration of the Symfony and Laravel packages.
 */
interface ConfigurablePrinterDriverInterface extends PrinterDriverInterface
{
    /** @return list<PrinterModelInterface> the value of a model is its name in configuration, e.g. "mC-Print2" */
    public function getModels(): array;

    /** @throws \RuntimeException when the model does not support the paper width */
    public function createSettings(PrinterModelInterface $model, PaperWidth $paperWidth): PrinterSettings;
}
