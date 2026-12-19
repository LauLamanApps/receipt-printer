# Tested Receipt Printers

Table of contents
#### Manufacturer
- [Star Micronics](#star-micronics)

## Star Micronics

### Star mC-Print2
| Paper With | ✅ Small  | ❌ Large |
|------------|----------|---------|

| Connection |  ❓ Bluetooth | ❓Cups | ❓ IPP | ✅ Socket (TCP) | ✅ USB |
|------------|----------------|-------------|------------|----------------|------|

  ```php
  # Example (tested on macOS)
  $printer = $this->printerFactory->socket(
      PrinterModel::STAR_MC_PRINT2,
      PaperWidth::SMALL,
      '192.168.0.111'
  );
  ```

```php
  # Example (tested on linux)
  $printer = $this->printerFactory->usb(
      PrinterModel::STAR_MC_PRINT2,
      PaperWidth::SMALL,
      '/dev/usb/lp0',
  );
  ```

### Star TSP650 II
| Paper With | ✅ Small  | ✅ Large |
|------------|----------|---------|

| Connection |  ❓ Bluetooth | ❓Cups | ❓ IPP | ❓ Socket (TCP) | ✅ USB |
|------------|----------------|-------------|------------|----------------|-------|
 ```php
  # Example (tested on linux)
  $printer = $this->printerFactory->usb(
      PrinterModel::STAR_MC_PRINT2,
      PaperWidth::SMALL,
      '/dev/rfcomm0',
  );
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

| Printer        | Logo  | Image              |
|----------------|-------|--------------------|
| Star mC-Print2 | ✅     | ✅                   |
| Star mC-Print3 | ✅     | ❓                   |
| Star TSP650 II | ✅     | ❓                   |

### Layout

| Printer        | Align | Bold | Column | Font | Invert | Magnify | Margin | Separator | Text | Underline | Upperline | UpsideDown |
|----------------|-------|------|--------|------|--------|---------|--------|-----------|------|-----------|-----------|------------|
| Star mC-Print2 | ✅     | ✅    | ✅      | ✅    | ✅      | ✅       | ✅      | ✅         | ✅    | ✅         | ✅         | ✅          |
| Star mC-Print3 | ✅     | ✅    | ✅      | ✅    | ✅      | ✅       | ✅      | ✅         | ✅    | ✅         | ✅         | ✅          |
| Star TSP650 II | ✅     | ✅    | ✅      | ✅    | ✅      | ✅       | ✅      | ✅         | ✅    | ✅         | ✅         | ✅          |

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