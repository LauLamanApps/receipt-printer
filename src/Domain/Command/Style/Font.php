<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Style;

use LauLamanApps\ReceiptPrinter\Domain\Command\AbstractContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\LayoutCommand;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;

final readonly class Font extends AbstractContainerCommand implements StyleCommand
{
    public function __construct(
        public FontType $type,
        Command ...$children
    ) {
        parent::__construct(...$children);
    }
}
