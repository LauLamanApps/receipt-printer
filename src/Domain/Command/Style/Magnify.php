<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Style;

use LauLamanApps\ReceiptPrinter\Domain\Command\AbstractContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\LayoutCommand;

final readonly class Magnify extends AbstractContainerCommand implements StyleCommand
{
    public function __construct(
        public int $width,
        public ?int $height = null,
        Command ...$children
    ) {
        parent::__construct(...$children);
    }
}