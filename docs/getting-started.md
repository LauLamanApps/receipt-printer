# Getting started

Print a first receipt on a printer in your network. You need its IP address, and a server in the same network. Is the
printer somewhere else? Then use [CloudPRNT](cloudprnt/index.md).

The steps use a Star printer, because that is the only [driver](index.md#drivers) so far.

## 1. Install

=== "Symfony"

    ```bash
    composer require laulamanapps/receipt-printer-symfony
    ```

=== "Laravel"

    ```bash
    composer require laulamanapps/receipt-printer-laravel
    php artisan vendor:publish --tag=receipt-printer-config
    ```

=== "Plain PHP"

    ```bash
    composer require laulamanapps/receipt-printer laulamanapps/receipt-printer-driver-star-micronics
    ```

Printing images also needs the `gd` PHP extension.

## 2. Name your printer

=== "Symfony"

    ```yaml title="config/packages/receipt_printer.yaml"
    receipt_printer:
        printers:
            counter:
                model: 'mC-Print2' # or 'mC-Print3', 'TSP650 II'
                paper: small       # 58 mm; large is 80 mm
                transport:
                    type: socket
                    host: 192.168.0.12
    ```

=== "Laravel"

    ```php title="config/receipt-printer.php"
    return [
        'default' => 'counter',

        'printers' => [
            'counter' => [
                'model' => 'mC-Print2', // or 'mC-Print3', 'TSP650 II'
                'paper' => 'small',     // 58 mm; large is 80 mm
                'transport' => [
                    'type' => 'socket',
                    'host' => '192.168.0.12',
                ],
            ],
        ],
    ];
    ```

=== "Plain PHP"

    ```php
    use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
    use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
    use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
    use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
    use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;

    $factory = new PrinterFactory((new PrinterDriverFactory())->create());
    $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);

    $printer = $factory->socket($settings, '192.168.0.12');
    ```

## 3. Print

=== "Symfony"

    ```php
    use LauLamanApps\ReceiptPrinter\Application\Printer;
    use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

    final readonly class ReceiptPrinting
    {
        public function __construct(private Printer $printer)
        {
        }

        public function hello(): void
        {
            $this->printer->print(
                ReceiptBuilder::create()->text('Hello')->newline()->cut()->build()
            );
        }
    }
    ```

=== "Laravel"

    ```php
    use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
    use LauLamanApps\ReceiptPrinter\Laravel\Facades\ReceiptPrinter;

    ReceiptPrinter::printer()->print(
        ReceiptBuilder::create()->text('Hello')->newline()->cut()->build()
    );
    ```

=== "Plain PHP"

    ```php
    use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

    $printer->print(
        ReceiptBuilder::create()->text('Hello')->newline()->cut()->build()
    );
    ```

!!! warning "Printing can fail"

    A printer that cannot be reached gives a `RuntimeException`. Over a socket that takes up to 30 seconds, so print
    from a queue when a visitor is waiting.

## Next

- [Build a receipt](building-receipts.md) with columns, barcodes and QR codes.
- [Choose another connection](connections.md), such as USB.
- Set up [Symfony](frameworks/symfony.md) or [Laravel](frameworks/laravel.md) with several printers.
