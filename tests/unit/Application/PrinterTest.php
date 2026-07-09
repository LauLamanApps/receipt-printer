<?php

declare(strict_types=1);

namespace Tests\Unit\LauLaman\ReceiptPrinter\Application;

use LauLaman\ReceiptPrinter\Application\Printer;
use LauLaman\ReceiptPrinter\Domain\Command\Command;
use LauLaman\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLaman\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLaman\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLaman\ReceiptPrinter\Domain\Receipt;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class PrinterTest extends TestCase
{
    private PrinterSettingsInterface&MockObject $settings;
    private PrinterDriverInterface&MockObject $driver;
    private PrinterTransportInterface&MockObject $transport;
    private Printer $printer;

    protected function setUp(): void
    {
        $this->settings = $this->createMock(PrinterSettingsInterface::class);
        $this->driver = $this->createMock(PrinterDriverInterface::class);
        $this->transport = $this->createMock(PrinterTransportInterface::class);

        $this->printer = new Printer($this->settings, $this->driver, $this->transport);
    }

    #[Test]
    public function itSendsCommandsThroughTheDriverAndTransport(): void
    {
        $command = $this->createMock(Command::class);

        $this->settings
            ->expects($this->once())
            ->method('setPrintSettings')
            ->with($this->isInstanceOf(PrintSettings::class));

        $this->driver
            ->expects($this->once())
            ->method('encode')
            ->with($this->settings, $command)
            ->willReturn('bytes-to-send');

        $this->transport
            ->expects($this->once())
            ->method('write')
            ->with('bytes-to-send');

        $this->printer->send([], $command);
    }

    #[Test]
    public function itPrintsReceiptsByForwardingCommandsToSend(): void
    {
        $command = $this->createMock(Command::class);

        $receipt = new Receipt(
            settings: [],
            commands: [$command]
        );

        $this->driver
            ->expects($this->once())
            ->method('encode')
            ->with($this->settings, $command)
            ->willReturn('bytes');

        $this->transport
            ->expects($this->once())
            ->method('write')
            ->with('bytes');

        $this->printer->print($receipt);
    }

    #[Test]
    public function itIncludesExtraPrintSettingsWhenSending(): void
    {
        $command = $this->createMock(Command::class);
        $extraSetting = $this->createMock(PrintSetting::class);

        $this->settings
            ->expects($this->once())
            ->method('setPrintSettings')
            ->with($this->callback(
                fn (PrintSettings $settings) => in_array($extraSetting, $settings->all(), true)
            ));

        $this->driver->method('encode')->willReturn('bytes');
        $this->transport->expects($this->once())->method('write')->with('bytes');

        $this->printer->send([$extraSetting], $command);
    }
}
