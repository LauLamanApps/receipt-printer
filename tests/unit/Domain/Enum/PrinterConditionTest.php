<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Domain\Enum;

use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterCondition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PrinterConditionTest extends TestCase
{
    #[Test]
    public function onlyAPaperRollNearItsEndLetsThePrinterPrint(): void
    {
        $printing = array_filter(PrinterCondition::cases(), static fn (PrinterCondition $c): bool => !$c->stopsPrinting());

        $this->assertSame([PrinterCondition::PaperNearEnd], array_values($printing));
    }
}
