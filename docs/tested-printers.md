# Tested Receipt Printers

Table of contents
#### Manufacturer
- [Star Micronics](#star-micronics)

## Star Micronics

✅ tested on the printer, ❌ does not work, ❓ not tested yet.

### Star mC-Print2

| Paper width | ✅ Small (58 mm) | ❌ Large (80 mm), the printer has no such paper |
|-------------|-----------------|------------------------------------------------|

| Connection | ❓ Bluetooth | ❓ CUPS | ❓ IPP | ✅ Socket (TCP) | ✅ USB (Linux) | ✅ CloudPRNT |
|------------|-------------|--------|-------|----------------|---------------|-------------|

```php
use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;

$factory = new PrinterFactory((new PrinterDriverFactory())->create());
$settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);

$printer = $factory->socket($settings, '192.168.0.111'); // tested on macOS
$printer = $factory->usb($settings, '/dev/usb/lp0');     // tested on Linux
```

CloudPRNT needs [`receipt-printer-cloudprnt`](https://github.com/LauLamanApps/receipt-printer-cloudprnt).

### Star mC-Print3

Not tested on the printer yet.

### Star TSP650 II

| Paper width | ✅ Small (58 mm) | ✅ Large (80 mm) |
|-------------|-----------------|-----------------|

| Connection | ❓ Bluetooth | ❓ CUPS | ❓ IPP | ❓ Socket (TCP) | ✅ USB (Linux) | ❓ CloudPRNT |
|------------|-------------|--------|-------|----------------|---------------|-------------|

```php
$settings = (new PrinterSettingsFactory())->create(PrinterModel::TSP650_II, PaperWidth::LARGE);
$printer = $factory->usb($settings, '/dev/usb/lp0');
```

<hr>

## Supported Commands by Printer
### Barcodes

| Printer        | Barcode UPC_E | Barcode UPC_A | Barcode EAN8 | Barcode EAN13 | Barcode CODE39 | Barcode ITF | Barcode CODE128 | Barcode CODE93 | GS1DataBarExpanded | Pdf417 | Qr code |
|----------------|---------------|---------------|--------------|---------------|----------------|-------------|-----------------|----------------|--------------------|--------|---------|
| Star mC-Print2 | ✅             | ✅             | ✅            | ✅             | ✅              | ✅           | ✅               | ✅              | ✅                  | ✅      | ✅       |
| Star mC-Print3 | ✅             | ✅             | ✅            | ✅             | ✅              | ✅           | ✅               | ✅              | ✅                  | ✅      | ✅       |
| Star TSP650 II | ✅             | ✅             | ✅            | ✅             | ✅              | ✅           | ✅               | ✅              | ✅                  | ✅      | ✅       |

### Graphics

> [!Note]
> Images need the `ext-gd` PHP extension.

| Printer        | Logo | Image file | Image from a string | Image from a web address |
|----------------|------|------------|---------------------|--------------------------|
| Star mC-Print2 | ✅    | ✅          | ✅                   | ❓                        |
| Star mC-Print3 | ✅    | ❓          | ❓                   | ❓                        |
| Star TSP650 II | ✅    | ❓          | ❓                   | ❓                        |

An [image from a string](images-and-logos.md#an-image-in-a-string) is a `data:` URL. It was tested with a PNG, at its own
size and at 100% of the width.

### Layout

| Printer        | Align | Bold | Column | Font | Invert (upside down) | Magnify | Margin | Negative | Separator | Text | Underline | Upperline |
|----------------|-------|------|--------|------|--------|---------|--------|----------|-----------|------|-----------|-----------|
| Star mC-Print2 | ✅     | ✅    | ✅      | ✅    | ✅      | ✅       | ❓      | ✅        | ✅         | ✅    | ✅         | ✅         |
| Star mC-Print3 | ✅     | ✅    | ✅      | ✅    | ✅      | ✅       | ❓      | ✅        | ✅         | ✅    | ✅         | ✅         |
| Star TSP650 II | ✅     | ✅    | ✅      | ✅    | ✅      | ✅       | ❓      | ✅        | ✅         | ✅    | ✅         | ✅         |

### Paper

| Printer        | Cut | Partial cut | Feed | OpenDrawer | PrintDensity | PrintSpeed |
|----------------|-----|-------------|------|------------|--------------|------------|
| Star mC-Print2 | ✅   | ✅           | ✅    | ❓          | ❓            | ❓          | 
| Star mC-Print3 | ✅   | ✅           | ✅    | ❓          | ❓            | ❓          |
| Star TSP650 II | ✅   | ✅           | ✅    | ❓          | ❓            | ❓          |


### Sound

> [!Note]
> to play sound, an external buzzer might be required.

| Printer        | Buzzer | MelodySpeaker |
|----------------|--------|---------------|
| Star mC-Print2 | ❓      | ❓             |
| Star mC-Print3 | ❓      | ❓             |
| Star TSP650 II | ❓      | ❓             |