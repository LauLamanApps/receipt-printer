<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Application;

use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Contract\ConfigurablePrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Dpi;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Margin;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont\CharacterSize;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\BluetoothTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\CupsTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\IppTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\SocketTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\UsbTransportInterface;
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
        if (class_exists(\LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory::class)) {
            $this->markTestSkipped('laulamanapps/receipt-printer-driver-star-micronics is installed.');
        }

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/receipt-printer-driver-star-micronics/');

        PrinterFactory::create();
    }

    #[Test]
    public function itFindsTheSettingsOfAModelByName(): void
    {
        $driver = $this->createStub(ConfigurablePrinterDriverInterface::class);
        $driver->method('getModels')->willReturn([FakePrinterModel::TEST]);
        $driver->method('createSettings')->willReturn($this->settings);

        $factory = new PrinterFactory($this->createStub(PrinterDriverInterface::class), $driver);

        $this->assertSame($this->settings, $factory->settings('test-model', PaperWidth::SMALL));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown printer model "nope". Models of the installed drivers: test-model.');
        $factory->settings('nope', PaperWidth::SMALL);
    }

    #[Test]
    public function itBuildsAPrinterWithAnyTransport(): void
    {
        $transport = $this->createStub(PrinterTransportInterface::class);

        $this->assertSame($transport, $this->transportOf($this->factory->transport($this->settings, $transport)));
    }
}
