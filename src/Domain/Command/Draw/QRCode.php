<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Draw;

use LauLamanApps\ReceiptPrinter\Domain\Enum\QRCodeErrorCorrection;

final readonly class QRCode implements DrawCommand
{
    public function __construct(
        public string $data,
        public int $size = 5,
        public QRCodeErrorCorrection $errorCorrection = QRCodeErrorCorrection::MEDIUM,
    ) {}
}