<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Layout;

use LauLamanApps\ReceiptPrinter\Domain\Command\AbstractContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;

final readonly class Align extends AbstractContainerCommand implements LayoutCommand
{
    public function __construct(
        public Alignment $mode,
        Command ...$children
    ) {
        parent::__construct(...$children);
    }
}