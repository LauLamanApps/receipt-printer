<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Style;

use LauLamanApps\ReceiptPrinter\Domain\Command\AbstractContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\LayoutCommand;

final readonly class Bold extends AbstractContainerCommand implements StyleCommand
{

}