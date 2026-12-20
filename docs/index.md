# Receipt Printer

Print receipts straight from PHP. You do not install a printer driver on the operating system: PHP makes the commands
for the printer and sends them itself.

The library is not tied to one brand. Each brand has its own driver package. There is one for **Star Micronics** now,
and you can [write one](extending.md#your-own-driver) for other printers.

```php
$receipt = ReceiptBuilder::create()
    ->align(Alignment::CENTER)
        ->magnify(2, text: 'CORNER CAFE')
        ->newline()
    ->end()
    ->column('2 x Cappuccino', '7.00')
    ->column('1 x Apple pie', '4.50')
    ->cut(partial: true)
    ->build();

$printer->print($receipt);
```

[Get started](getting-started.md){ .md-button .md-button--primary }
[See what a receipt can hold](building-receipts.md){ .md-button }

## How it works together

```mermaid
flowchart LR
    B[Receipt builder] --> R[Receipt]
    M[Star Document Markup] --> R
    R --> D[Driver]
    D --> C[Connection]
    C --> P[Printer]
```

| Part | What it does | Brand |
|---|---|---|
| **SDK** | [Builds the receipt](building-receipts.md) from commands such as "bold", "column" and "cut", and has the [connections](connections.md) | Any |
| **Driver** | Turns those commands into the bytes that a printer understands. It knows the models and paper widths of its brand | One per brand |
| **Connection** | Delivers the bytes, for example over the network or USB | Most work for any brand |
| **Extras** | Other ways to write or deliver a receipt, and packages for your framework | See below |

A receipt knows nothing about printers. To print it on another brand, you change the driver and keep the receipt.

### Drivers

| Brand | Package |
|---|---|
| Star Micronics | [receipt-printer-driver-star-micronics](star-driver.md) |
| Another brand | [Write your own](extending.md#your-own-driver) |

### Extras

- **[Star Document Markup](markup.md)** writes a receipt as text. Star designed the language, but the package turns it
  into a normal receipt. It prints on every printer whose driver supports the same commands.
- **[CloudPRNT](cloudprnt/index.md)** lets the printer collect its receipts from your server. This is **only for Star
  printers**, because the printer itself must speak the protocol.
- **[Symfony](frameworks/symfony.md) and [Laravel](frameworks/laravel.md)** packages set up printers in your
  configuration. They come with the Star driver, and use the models of every driver that you add.

## Which packages do I need?

With a Star printer:

| You use | Install |
|---|---|
| Symfony | `laulamanapps/receipt-printer-symfony` |
| Symfony with CloudPRNT | also `laulamanapps/receipt-printer-cloudprnt-symfony` |
| Laravel | `laulamanapps/receipt-printer-laravel` |
| Laravel with CloudPRNT | also `laulamanapps/receipt-printer-cloudprnt-laravel` |
| Plain PHP | `laulamanapps/receipt-printer` and `laulamanapps/receipt-printer-driver-star-micronics` |
| Plain PHP with CloudPRNT | `laulamanapps/receipt-printer-cloudprnt` |
| Star Document Markup | also `laulamanapps/receipt-printer-star-document-markup` |

Composer installs the packages they depend on.

## All packages

| Package | What it does |
|---|---|
| [receipt-printer](https://github.com/LauLamanApps/receipt-printer) | The SDK: the receipt builder, and the socket, USB, CUPS, Bluetooth and IPP connections |
| [receipt-printer-driver-star-micronics](https://github.com/LauLamanApps/receipt-printer-driver-star-micronics) | The driver for Star printers |
| [receipt-printer-star-document-markup](https://github.com/LauLamanApps/receipt-printer-star-document-markup) | Reads and writes Star Document Markup, for any driver |
| [receipt-printer-symfony](https://github.com/LauLamanApps/receipt-printer-symfony) | Printers as Symfony services |
| [receipt-printer-laravel](https://github.com/LauLamanApps/receipt-printer-laravel) | Printers in Laravel, with a facade |
| [receipt-printer-cloudprnt](https://github.com/LauLamanApps/receipt-printer-cloudprnt) | A server for Star CloudPRNT, without a framework |
| [receipt-printer-cloudprnt-symfony](https://github.com/LauLamanApps/receipt-printer-cloudprnt-symfony) | CloudPRNT for Symfony, with Doctrine storage and events |
| [receipt-printer-cloudprnt-laravel](https://github.com/LauLamanApps/receipt-printer-cloudprnt-laravel) | CloudPRNT for Laravel, with database storage and events |

All packages need PHP 8.2 or later and have the MIT license. Not every printer and connection has been tried on paper:
see [tested printers](tested-printers.md).
