<?php

declare(strict_types=1);

namespace LauLaman\ReceiptPrinter\Domain\Command\Action;

final readonly class OpenDrawer implements ActionCommand {
    public function __construct(
        public ?bool $id = null,
        public ?int $pulse = null,
        public ?int $delay = null
    ) {}
}