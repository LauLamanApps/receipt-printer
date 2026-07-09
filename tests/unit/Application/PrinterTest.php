<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Application;

use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;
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
