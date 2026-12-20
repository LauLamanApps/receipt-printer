# Laravel

For Laravel 11, 12 and 13.

```bash
composer require laulamanapps/receipt-printer-laravel
php artisan vendor:publish --tag=receipt-printer-config
```

Laravel discovers the service provider and the `ReceiptPrinter` facade by itself.

## Configure printers

```php title="config/receipt-printer.php"
return [
    'default' => env('RECEIPT_PRINTER', 'front_desk'),

    'printers' => [
        'front_desk' => [
            'model' => 'mC-Print2',
            'paper' => 'small', // 58 mm; large is 80 mm
            'transport' => [
                'type' => 'socket',
                'host' => env('RECEIPT_PRINTER_HOST', '192.168.0.12'),
            ],
        ],
        'kitchen' => [
            'model' => 'TSP650 II',
            'paper' => 'large',
            'transport' => [
                'type' => 'usb',
                'device' => '/dev/usb/lp0',
            ],
        ],
    ],
];
```

`type` is `socket`, `usb`, `cups`, `bluetooth`, `ipp` or `cloudprnt`. Their options are in
[connections](../connections.md), the models in [Star driver](../star-driver.md#models). For
another brand, [add its driver](../extending.md#your-own-driver). Without `default`, the first
printer is the default one.

## Print

```php
use LauLamanApps\ReceiptPrinter\Laravel\Facades\ReceiptPrinter;

ReceiptPrinter::printer()->print($receipt);          // the default printer
ReceiptPrinter::printer('kitchen')->print($ticket);
```

Or let Laravel inject it. `Printer` gives the default printer, `PrinterManager` gives all of them:

```php
use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

final class ReceiptController
{
    public function store(Printer $printer)
    {
        $printer->print(
            ReceiptBuilder::create()->text('Hello from Laravel')->newline()->cut(partial: true)->build()
        );

        return back();
    }
}
```

## Images from a URL

```php title="config/receipt-printer.php"
'image_urls' => [
    'enabled' => true,
    'allowed_hosts' => ['example.com', '*.example.com'],
],
```

All options are in [Star driver](../star-driver.md#images-from-a-url). The setting also applies to CloudPRNT printers.

## CloudPRNT

Let printers collect their jobs with
[`receipt-printer-cloudprnt-laravel`](../cloudprnt/laravel.md).
