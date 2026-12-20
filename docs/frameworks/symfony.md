# Symfony

```bash
composer require laulamanapps/receipt-printer-symfony
```

Symfony Flex registers the bundle. Without Flex, add it yourself:

```php title="config/bundles.php"
return [
    // ...
    LauLamanApps\ReceiptPrinter\Symfony\LauLamanAppsReceiptPrinterBundle::class => ['all' => true],
];
```

## Configure printers

```yaml title="config/packages/receipt_printer.yaml"
receipt_printer:
    default_printer: front_desk # without it: the first printer
    printers:
        front_desk:
            model: 'mC-Print2'
            paper: small # 58 mm, the default; large is 80 mm
            transport:
                type: socket
                host: 192.168.0.12
        kitchen:
            model: 'TSP650 II'
            paper: large
            transport:
                type: usb
                device: /dev/usb/lp0
```

`type` is `socket`, `usb`, `cups`, `bluetooth`, `ipp` or `cloudprnt`. Their options are in
[connections](../connections.md), the models in [Star driver](../star-driver.md#models). For
another brand, [add its driver](../extending.md#your-own-driver).

## Print

Type-hint `Printer` for the default printer. Any other printer is injected by the name of the argument: `kitchen`
becomes `$kitchenPrinter`.

```php
use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;

final readonly class OrderPrinting
{
    public function __construct(
        private Printer $printer,        // default_printer
        private Printer $kitchenPrinter, // printers.kitchen
    ) {
    }

    public function print(Receipt $receipt, Receipt $ticket): void
    {
        $this->printer->print($receipt);
        $this->kitchenPrinter->print($ticket);
    }
}
```

When the printer is only known at runtime, use the registry:

```php
use LauLamanApps\ReceiptPrinter\Symfony\PrinterRegistry;

/** @var PrinterRegistry $printers */
$printers->getPrinterNames();            // ['front_desk', 'kitchen']
$printers->get('kitchen')->print($ticket);
$printers->getDefault()->print($receipt);
```

`get()` throws an `InvalidArgumentException` for an unknown name; check it with `has()`.

## Images from a URL

```yaml title="config/packages/receipt_printer.yaml"
receipt_printer:
    image_urls:
        enabled: true
        allowed_hosts: ['example.com', '*.example.com']
```

All options are in [Star driver](../star-driver.md#images-from-a-url). The setting also applies to CloudPRNT printers.

## CloudPRNT

Let printers collect their jobs with
[`receipt-printer-cloudprnt-symfony`](../cloudprnt/symfony.md).
