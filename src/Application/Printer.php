<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Application;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;

final readonly class Printer
{
    public function __construct(
        private PrinterSettingsInterface $settings,
        private PrinterDriverInterface $driver,
        private PrinterTransportInterface $transport
    ) {}

    public function print(Receipt $receipt): void
    {
        $this->send(
            $receipt->getSettings(),
            ...$receipt->getCommands()
        );
    }

    /**
     * Send commands to the printer with optional settings.
     *
     * @param PrintSetting[] $settings
     * @param Command ...$commands
     */
    public function send(array $settings, Command ...$commands): void
    {
        $this->settings->setPrintSettings(new PrintSettings(...$settings));

        $bytes = $this->driver->encode($this->settings, ...$commands);

        $this->transport->write($bytes);
    }
}

