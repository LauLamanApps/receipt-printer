<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Application;

use LauLamanApps\ReceiptPrinter\Domain\Contract\ConfigurablePrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\BluetoothTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\CupsTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\IppTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\SocketTransportInterface;
use LauLamanApps\ReceiptPrinter\Infrastructure\Transport\UsbTransportInterface;
use LogicException;

final readonly class PrinterFactory
{

    /** @var PrinterDriverInterface[] */
    private array $printerDrivers;

    public function __construct(
        PrinterDriverInterface ...$printerDrivers,
    ) {
        $this->printerDrivers = $printerDrivers;
    }

    /**
     * @deprecated inject all  PrinterDriverInterface[] in constructor
     */
    public static function create(): PrinterFactory
    {
        if (!class_exists(PrinterDriverFactory::class)) {
            throw new LogicException(
                'PrinterFactory::create() requires laulamanapps/receipt-printer-driver-star-micronics. '
                . 'Install it, or inject your drivers through the constructor instead.'
            );
        }

        return new self(...[
            (new PrinterDriverFactory())->create()
        ]);
    }

    /**
     * The settings for a model by its name, from the first driver that has it
     *
     * @throws \InvalidArgumentException when no driver has the model
     */
    public function settings(string $model, PaperWidth $paperWidth): PrinterSettings
    {
        $names = [];
        foreach ($this->printerDrivers as $driver) {
            if (!$driver instanceof ConfigurablePrinterDriverInterface) {
                continue;
            }
            foreach ($driver->getModels() as $candidate) {
                if ($candidate->value === $model) {
                    return $driver->createSettings($candidate, $paperWidth);
                }
                $names[] = $candidate->value;
            }
        }

        throw new \InvalidArgumentException(sprintf(
            'Unknown printer model "%s". Models of the installed drivers: %s.',
            $model,
            implode(', ', $names) ?: '(none)'
        ));
    }

    /**
     * Build a printer with any transport, such as your own
     */
    public function transport(PrinterSettings $settings, PrinterTransportInterface $transport): Printer
    {
        return new Printer($settings, $this->getDriver($settings->model), $transport);
    }

    /**
     * Build a printer with socket/network transport
     */
    public function socket(
        PrinterSettings $settings,
        string $host,
        int $port = 9100
    ): Printer {
        $transformer = $this->getDriver($settings->model);
        $transport = new SocketTransportInterface($host, $port);

        return new Printer($settings, $transformer, $transport);
    }

    /**
     * Build a printer with USB transport (Linux)
     */
    public function usb(
        PrinterSettings $settings,
        string $device = '/dev/usb/lp0'
    ): Printer {
        $transformer = $this->getDriver($settings->model);
        $transport = new UsbTransportInterface($device);

        return new Printer($settings, $transformer, $transport);
    }

    /**
     * Build a printer with CUPS transport (macOS/Linux)
     */
    public function cups(
        PrinterSettings $settings,
        string $printerName
    ): Printer {
        $transformer = $this->getDriver($settings->model);
        $transport = new CupsTransportInterface($printerName);

        return new Printer($settings, $transformer, $transport);
    }

    /**
     * Build a printer with Bluetooth transport
     */
    public function bluetooth(
        PrinterSettings $settings,
        string $address,
        int $channel = 1
    ): Printer {
        $transformer = $this->getDriver($settings->model);
        $transport = new BluetoothTransportInterface($address, $channel);

        return new Printer($settings, $transformer, $transport);
    }

    /**
     * Build a printer with IPP transport
     */
    public function Ipp(
        PrinterSettings $settings,
        string $serial,
    ): Printer {
        $transformer = $this->getDriver($settings->model);
        $transport = new IppTransportInterface($serial);

        return new Printer($settings, $transformer, $transport);
    }

    /**
     * Get the appropriate transformer for the printer model
     */
    private function getDriver(PrinterModelInterface $model): PrinterDriverInterface
    {
        foreach ($this->printerDrivers as $printerTransformer) {
            if ($printerTransformer->supports($model)) {
                return $printerTransformer;
            }
        }

        throw new LogicException("No transformer implemented for model: {$model->name}");
    }
}