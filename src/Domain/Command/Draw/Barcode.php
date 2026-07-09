<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Draw;

use LauLamanApps\ReceiptPrinter\Domain\Command\Barcode\BarcodeCommand;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;

final readonly class Barcode implements DrawCommand
{
    public function __construct(
        public string $data,
        public BarcodeType $type = BarcodeType::CODE39,
        public int $width = 2,
        public int $height = 162,
        public bool $hri = true
    ) {}
}