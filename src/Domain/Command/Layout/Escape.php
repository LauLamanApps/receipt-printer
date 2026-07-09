<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Layout;

use LauLamanApps\ReceiptPrinter\Domain\Command\LeafCommand;

final readonly class Escape implements LeafCommand, LayoutCommand
{
}