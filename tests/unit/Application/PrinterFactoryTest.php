<?php

declare(strict_types=1);

namespace Tests\Unit\LauLaman\ReceiptPrinter\Application;

use LauLaman\ReceiptPrinter\Application\Printer;
use LauLaman\ReceiptPrinter\Application\PrinterFactory;
use LauLaman\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLaman\ReceiptPrinter\Domain\Enum\FontType;
use LauLaman\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLaman\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\Dpi;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\Margin;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\SupportedFont\CharacterSize;
use LauLaman\ReceiptPrinter\Domain\PrinterSettings;
use LauLaman\ReceiptPrinter\Infrastructure\Transport\BluetoothTransportInterface;
use LauLaman\ReceiptPrinter\Infrastructure\Transport\CupsTransportInterface;
use LauLaman\ReceiptPrinter\Infrastructure\Transport\IppTransportInterface;
use LauLaman\ReceiptPrinter\Infrastructure\Transport\SocketTransportInterface;
use LauLaman\ReceiptPrinter\Infrastructure\Transport\UsbTransportInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

enum FakePrinterModel: string implements PrinterModelInterface
{
    case TEST = 'test-model';
}

final class PrinterFactoryTest extends TestCase
{
    private PrinterFactory $factory;
    private PrinterSettings $settings;

    protected function setUp(): void
    {
        $driver = $this->createMock(PrinterDriverInterface::class);
        $driver->method('supports')->willReturn(true);

        $this->factory = new PrinterFactory($driver);

        $this->settings = new PrinterSettings(
            manufacturer: 'Test',
            model: FakePrinterModel::TEST,
            dpi: new Dpi(203),
            paperWidth: PaperWidth::SMALL,
            margin: new Margin(30),
            supportedFonts: [new SupportedFont(FontType::A, new CharacterSize(12, 24))]
        );
    }

    private function transportOf(Printer $printer): object
    {
        return (new \ReflectionProperty(Printer::class, 'transport'))->getValue($printer);
    }

    #[Test]
    public function itBuildsAPrinterWithSocketTransport(): void
    {
        $printer = $this->factory->socket($this->settings, '127.0.0.1', 9100);

        $this->assertInstanceOf(SocketTransportInterface::class, $this->transportOf($printer));
    }

    #[Test]
    public function itBuildsAPrinterWithUsbTransport(): void
    {
        $printer = $this->factory->usb($this->settings, '/dev/usb/lp0');

        $this->assertInstanceOf(UsbTransportInterface::class, $this->transportOf($printer));
    }

    #[Test]
    public function itBuildsAPrinterWithCupsTransport(): void
    {
        $printer = $this->factory->cups($this->settings, 'mC-Print2');

        $this->assertInstanceOf(CupsTransportInterface::class, $this->transportOf($printer));
    }

    #[Test]
    public function itBuildsAPrinterWithBluetoothTransport(): void
    {
        $printer = $this->factory->bluetooth($this->settings, '00:11:22:33:44:55', 1);

        $this->assertInstanceOf(BluetoothTransportInterface::class, $this->transportOf($printer));
    }

    #[Test]
    public function itBuildsAPrinterWithIppTransport(): void
    {
        $printer = $this->factory->Ipp($this->settings, 'ipp://printer.local');

        $this->assertInstanceOf(IppTransportInterface::class, $this->transportOf($printer));
    }

    #[Test]
    public function itThrowsIfNoDriverSupportsTheModel(): void
    {
        $driver = $this->createMock(PrinterDriverInterface::class);
        $driver->method('supports')->willReturn(false);

        $factory = new PrinterFactory($driver);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/No transformer implemented/');

        $factory->usb($this->settings);
    }

    #[Test]
    public function itThrowsFromCreateWhenTheStarDriverPackageIsMissing(): void
    {
        if (class_exists(\LauLaman\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory::class)) {
            $this->markTestSkipped('laulaman/receipt-printer-driver-star-micronics is installed.');
        }

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/receipt-printer-driver-star-micronics/');

        PrinterFactory::create();
    }
}
