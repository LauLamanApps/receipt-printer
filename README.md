# Receipt Printer

Print receipts straight from PHP, without a printer driver on the operating system. This is the **SDK**: the receipt
builder and the connections to the printer. A **driver** package per brand turns a receipt into commands for the printer.
There is one for Star Micronics now, and you can [write your own](https://laulamanapps.github.io/receipt-printer/extending/#your-own-driver).

**[Full documentation](https://laulamanapps.github.io/receipt-printer/)** · [Getting started](https://laulamanapps.github.io/receipt-printer/getting-started/) · [Build a receipt](https://laulamanapps.github.io/receipt-printer/building-receipts/) · [Tested printers](https://laulamanapps.github.io/receipt-printer/tested-printers/)

## Installation

For PHP 8.2 or later, with the Star driver:

```bash
composer require laulamanapps/receipt-printer laulamanapps/receipt-printer-driver-star-micronics
```

Using Symfony or Laravel? Install the [package for your framework](#packages) instead.

## Quick reference

```php
use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;

$factory = new PrinterFactory((new PrinterDriverFactory())->create());
$settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
$printer = $factory->socket($settings, '192.168.0.12');

$receipt = ReceiptBuilder::create()
    ->align(Alignment::CENTER)
        ->magnify(2, text: 'CORNER CAFE')
        ->newline()
    ->end()
    ->separator()
    ->column('2 x Cappuccino', '7.00')
    ->bold()
        ->column('TOTAL', '7.00')
    ->end()
    ->feed()
    ->qrCode('https://example.com', 6)
    ->cut()
    ->build();

$printer->print($receipt);
```

A style method without a text opens a block, and `end()` closes it.

| To print           | Use                                                                                    |
|--------------------|----------------------------------------------------------------------------------------|
| Text and lines     | `text()`, `newline()`, `feed()`, `separator()`                                         |
| Styles             | `bold()`, `underline()`, `upperline()`, `negative()`, `magnify()`, `font()`, `align()` |
| A price list       | `column('left', 'right')`                                                              |
| Codes              | `barcode()`, `qrCode()`                                                                |
| Images             | `logo()`, `imageFile()`, `imageUrl()`                                                  |
| End of the receipt | `cut()`, `cut(partial: true)`                                                          |

Every command is in the [API reference](docs/api-reference.md).

| Connection           |                                                                                            |
|----------------------|--------------------------------------------------------------------------------------------|
| Network              | `$factory->socket($settings, '192.168.0.12')`                                              |
| USB, on Linux        | `$factory->usb($settings, '/dev/usb/lp0')`                                                 |
| CUPS, Bluetooth, IPP | [Not tested on a printer yet](https://laulamanapps.github.io/receipt-printer/connections/) |

## Packages

| Package                                                                                                        |                                                   |
|----------------------------------------------------------------------------------------------------------------|---------------------------------------------------|
| [receipt-printer-driver-star-micronics](https://github.com/LauLamanApps/receipt-printer-driver-star-micronics) | Driver for Star printers                          |
| [receipt-printer-star-document-markup](https://github.com/LauLamanApps/receipt-printer-star-document-markup)   | Write a receipt as text, for any driver           |
| [receipt-printer-symfony](https://github.com/LauLamanApps/receipt-printer-symfony)                             | Symfony                                           |
| [receipt-printer-laravel](https://github.com/LauLamanApps/receipt-printer-laravel)                             | Laravel                                           |
| [receipt-printer-cloudprnt](https://github.com/LauLamanApps/receipt-printer-cloudprnt)                         | Star printers collect their jobs from your server |
| [receipt-printer-cloudprnt-symfony](https://github.com/LauLamanApps/receipt-printer-cloudprnt-symfony)         | CloudPRNT for Symfony                             |
| [receipt-printer-cloudprnt-laravel](https://github.com/LauLamanApps/receipt-printer-cloudprnt-laravel)         | CloudPRNT for Laravel                             |

## Contributing

Reports of [printers and connections](https://laulamanapps.github.io/receipt-printer/contributing/) that work, or do not, help the most. Pull requests are welcome;
run `composer test` first.

## License

[MIT](LICENSE)
