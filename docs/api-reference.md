# API Reference

Every command is a plain object in `LauLamanApps\ReceiptPrinter\Domain\Command`. Build a receipt from
commands, or let the `ReceiptBuilder` (`$b` below) create them:

```php
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$b = ReceiptBuilder::create();
// ... add commands
$receipt = $b->build();
```

Methods that take an optional text, such as `bold()`, wrap that text. Without it they open a block that
`->end()` closes:

```php
$b->bold('One line');            // Bold(Text('One line'))
$b->bold()->text('A')->newline()->text('B')->end();
```

Which commands a printer supports is in [tested printers](./tested-printers.md).

## Table of contents

* [Text and layout](#text-and-layout)
* [Style](#style)
* [Paper and cash drawer](#paper-and-cash-drawer)
* [Barcodes](#barcodes)
* [Logos and images](#logos-and-images)
* [Sound](#sound)
* [Commands without a builder method](#commands-without-a-builder-method)

---

## Text and layout

| Command | Builder | Result |
|---|---|---|
| `new Draw\Text('Hello')` | `$b->text('Hello')` | Text, without a line feed |
| `new Layout\NewLine()` | `$b->newline()` | Line feed |
| `new Draw\Separator()` | `$b->separator()` | A full line of `-` |
| `new Draw\Separator('=')` | `$b->separator('=')` | A full line of `=` |
| `new Draw\Space(3)` | | 3 spaces |
| `new Layout\Align(Alignment::CENTER, new Draw\Text('Hi'))` | `$b->align(Alignment::CENTER)->text('Hi')->end()` | Centred block (`LEFT`, `CENTER`, `RIGHT`) |

### Margins

`new Draw\Margin(2, 3, new Draw\Text('Hi'))` prints its content with a margin of 2 characters on the left and 3
on the right. Start it on a new line. The Star driver keeps at least 36 mm to print on.

### Columns

`column()` prints a left and a right text on one line, the right one aligned to the right. Text that does not
fit wraps, or is replaced by the `short` text of the column.

| Builder | Result |
|---|---|
| `$b->column('1 x Cappuccino', '€4.50')` | Item and price |
| `$b->column('Deposit', fn (ReceiptBuilder $r) => $r->negative('€0.30'))` | A callable builds styled content |
| `$b->column('Extra', '€1.00', indent: 24)` | Indented by 24 dots (2 characters of font A) |

As a command: `new Draw\Column([new Draw\Text('Item')], [new Draw\Text('€4.50')], short: null, indent: null, spacer: ' ')`.

---

## Style

All style commands are blocks in `Domain\Command\Style`.

| Command | Builder | Result |
|---|---|---|
| `new Bold(new Text('Hi'))` | `$b->bold('Hi')` | Bold |
| `new Underline(new Text('Hi'))` | `$b->underline('Hi')` | Underlined |
| `new Upperline(new Text('Hi'))` | `$b->upperline('Hi')` | Line above the text |
| `new Negative(new Text('Hi'))` | `$b->negative('Hi')` | White on black |
| `new Invert(new Text('Hi'))` | `$b->invert('Hi')` or `$b->upsideDown('Hi')` | Upside down |
| `new Font(FontType::B, new Text('Hi'))` | `$b->font(FontType::B, 'Hi')` | Font `A`, `B` or `C`, if the printer has it |
| `new Magnify(2, null, new Text('Hi'))` | `$b->magnify(2, text: 'Hi')` | 2x wide and 2x high |
| `new Magnify(1, 2, new Text('Hi'))` | `$b->magnify(1, 2, 'Hi')` | Normal width, 2x high |

Blocks can be nested:

```php
$b->bold()->magnify(3, text: 'WiFi')->end();
```

---

## Paper and cash drawer

All in `Domain\Command\Action`.

| Command | Builder | Result |
|---|---|---|
| `new Feed()` | `$b->feed()` | Feed 1 line |
| `new Feed(3)` | `$b->feed(3)` | Feed 3 lines |
| `new Cut()` | `$b->cut()` | Feed and cut |
| `new Cut(partial: true)` | `$b->cut(partial: true)` | Feed and partial cut |
| `new Cut(feed: false)` | `$b->cut(feed: false)` | Cut without feeding |
| `new OpenDrawer()` | `$b->openDrawer()` | Open the cash drawer |
| `new PrintDensity(2)` | | Darker print, from -3 (lighter) to +3 (darker) |
| `new PrintSpeed(PrinterSpeed::LOW)` | | Print speed: `HIGH` (default), `MEDIUM` or `LOW` |

---

## Barcodes

All in `Domain\Command\Draw`.

| Command | Builder | Result |
|---|---|---|
| `new Barcode('123456')` | `$b->barcode('123456')` | CODE39, module width 2, height 162 dots, with the text below |
| `new Barcode('123456', BarcodeType::CODE128, 3, 100, false)` | `$b->barcode('123456', BarcodeType::CODE128, 3, 100, false)` | Custom type, width, height, no text |
| `new QRCode('https://example.com')` | `$b->qrCode('https://example.com')` | QR code, cell size 5, error correction `MEDIUM` |
| `new QRCode('Data', 8, QRCodeErrorCorrection::HIGH)` | `$b->qrCode('Data', 8, QRCodeErrorCorrection::HIGH)` | Larger QR code with more error correction |
| `new Pdf417('Data')` | `$b->pdf417('Data')` | PDF417 |
| `new GS1DataBarExpanded('0112345678901231')` | `$b->gs1DataBarExpanded('0112345678901231')` | GS1 DataBar Expanded |

Barcode types: `UPC_E`, `UPC_A`, `EAN8`, `EAN13`, `CODE39`, `ITF`, `CODE128`, `CODE93`.

---

## Logos and images

All in `Domain\Command\Draw`. Images need the `ext-gd` PHP extension; the driver dithers them to black and
white and never prints them wider than the paper.

### Logo

A logo stored in the printer's memory, e.g. with Star's setup utility.

| Command | Builder | Result |
|---|---|---|
| `new Logo(2)` | `$b->logo(2)` | Logo 2 |
| `new Logo(3, 2)` | `$b->logo(3, 2)` | Logo 3 at 2x scale |

### ImageFile

An image file on the server.

| Command | Builder | Result |
|---|---|---|
| `new ImageFile('logo.png', 384, 0)` | `$b->imageFile('logo.png', 384, 0)` | 384 dots wide, height keeps the proportions |
| `new ImageFile('logo.png', 100, 50)` | `$b->imageFile('logo.png', 100, 50)` | 100 x 50 dots |
| `new ImageFile('logo.png', 100, 0, 2)` | `$b->imageFile('logo.png', 100, 0, 2)` | Printed at 2x scale |

### ImageUrl

An image from a `http`, `https` or base64 `data` URL. Your server downloads it, not the printer. Without a
width one pixel becomes one dot; the proportions are always kept. Downloading must be enabled in the driver,
see [Images from a URL](https://github.com/LauLamanApps/receipt-printer-driver-star-micronics#images-from-a-url).

| Command | Builder | Result |
|---|---|---|
| `new ImageUrl('https://example.com/logo.png')` | `$b->imageUrl('https://example.com/logo.png')` | One pixel per dot |
| `new ImageUrl($url, ImageWidth::dots(384))` | `$b->imageUrl($url, 384)` | 384 dots wide |
| `new ImageUrl($url, ImageWidth::percent(60), ImageWidth::millimetres(48))` | `$b->imageUrl($url, ImageWidth::percent(60), ImageWidth::millimetres(48))` | 60% of the paper, at least 48 mm |

`ImageWidth::fromString('48mm')` also reads `384` and `60%`.

---

## Sound

All in `Domain\Command\Sound`. Many printers need an external buzzer or melody speaker for these.

| Command | Result |
|---|---|
| `new Buzzer()` | One beep |
| `new Buzzer(BuzzerPattern::PATTERN, onTimeMs: 200, offTimeMs: 100)` | Beep pattern |
| `new MelodySpeaker([['pitch' => 60, 'duration' => 5, 'volume' => 10]], repeat: 2)` | Melody |

---

## Commands without a builder method

Add any command with `send()`, or create a receipt from commands directly:

```php
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\PrintSpeed;
use LauLamanApps\ReceiptPrinter\Domain\Command\Sound\Buzzer;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterSpeed;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;

$printer->send([], new PrintSpeed(PrinterSpeed::LOW), new Buzzer());

$printer->print(new Receipt([], [new PrintSpeed(PrinterSpeed::LOW), ...$receipt->getCommands()]));
```

Any block command can also be opened with `$b->open(Bold::class)`; extra constructor arguments go in the
second argument, e.g. `$b->open(Magnify::class, [2, 3])`.
