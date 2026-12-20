# Build a receipt

`ReceiptBuilder` adds one part after another, and `build()` gives the receipt. It does not know about printers, so the
same receipt prints on every model and every connection.

The images on this page are approximate: a printer uses its own fonts and spacing.

## Lines and blocks

```php
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->text('First line')
    ->newline()
    ->bold('Bold text')
    ->newline()
    ->cut()
    ->build();
```

- `text()` does not end the line. Add `newline()`.
- Style methods with a text, like `bold('Total')`, style that text.
- Without a text they open a block, which `end()` closes. Blocks can be nested.

End a receipt with `cut()`, or `cut(partial: true)` to leave it hanging. It feeds the paper first, so that nothing is
cut off.

## Text styles

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->text('Normal')->newline()
    ->upperline('Upperline')->newline()
    ->bold('Bold')->newline()
    ->underline('Underline')->newline()
    ->negative('White on black')->newline()
    ->upsideDown('Upside down')->newline()
    ->font(FontType::B, 'Font B is narrower')->newline()
    ->magnify(2, text: 'Twice as big')->newline()
    ->magnify(1, 2, 'Only taller')->newline()
    ->magnify(2, 1, 'Only wider')->newline()
    ->bold()->underline('Bold and underlined')->end()->newline()
    ->align(Alignment::CENTER)->text('Center')->newline()->end()
    ->align(Alignment::RIGHT)->text('Right')->newline()->end()
    ->cut(partial: true)
    ->build();
```

![Receipt with every text style](images/text-styles.png){ .receipt }

## Columns

`column()` puts a left and a right text on one line. A text that is too long wraps, or makes room for the `short` one.

```php
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->column('Coffee', '2.50')
    ->column('A name that is too long for one line', '12.00')
    ->column(
        'A name that is too long for one line',
        '12.00',
        short: 'A short name',
    )
    ->column('Page', '12', spacer: '.')
    ->bold()
        ->column('Total', '39.00')
    ->end()
    ->cut(partial: true)
    ->build();
```

![Receipt with columns, wrapped names and a dotted line](images/columns.png){ .receipt }

Use a callable to style a part of a column:

```php
$builder->column('Deposit', fn (ReceiptBuilder $right) => $right->negative('0.30'));
```

## Barcodes and QR codes

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->align(Alignment::CENTER)
        ->text('QR code')
        ->newline()
        ->qrCode('https://github.com/LauLamanApps', 5)
        ->newline()
        ->text('CODE128')
        ->newline()
        ->barcode('ORDER-1042', BarcodeType::CODE128)
        ->newline()
        ->text('EAN13')
        ->newline()
        ->barcode('4006381333931', BarcodeType::EAN13)
        ->newline()
        ->text('PDF417')
        ->newline()
        ->pdf417('ORDER-1042')
    ->end()
    ->cut(partial: true)
    ->build();
```

![Receipt with a QR code and barcodes](images/codes.png){ .receipt }

The image shows a box for the PDF417 code; the printer prints the real one. All types and sizes are in the
[API reference](api-reference.md#barcodes).

## Complete examples

### Store receipt

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->align(Alignment::CENTER)
        ->bold()
            ->magnify(2, text: 'CORNER CAFE')
        ->end()
        ->newline()
        ->text('12 Example Street')
        ->newline()
    ->end()
    ->separator()
    ->column('2 x Cappuccino', '7.00')
    ->column('1 x Apple pie', '4.50')
    ->column('1 x Sparkling water', '3.00')
    ->separator()
    ->bold()
        ->column('TOTAL', '14.50')
    ->end()
    ->newline()
    ->align(Alignment::CENTER)
        ->text('Thank you!')
        ->newline()
        ->barcode('1042', BarcodeType::CODE128)
    ->end()
    ->cut(partial: true)
    ->build();
```

![Store receipt with prices, a total and a barcode](images/store-receipt.png){ .receipt }

### Wi-Fi ticket

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$validUntil = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i');

$receipt = ReceiptBuilder::create()
    ->align(Alignment::CENTER)
        ->bold()
            ->magnify(3, text: 'Wi-Fi')
        ->end()
        ->newline()
        ->text('Network: Guest')
        ->newline()
        ->separator()
        ->magnify(2)
            ->negative('12345-67890')
        ->end()
        ->newline()
        ->font(FontType::B, "Valid until {$validUntil}")
        ->newline()
        ->separator()
        ->qrCode('WIFI:T:WPA;S:Guest;P:12345-67890;;', 6)
    ->end()
    ->cut(partial: true)
    ->build();
```

![Wi-Fi ticket with a QR code](images/wifi.png){ .receipt }

### Kitchen ticket

The builder is a normal object, so you can use it in a loop:

```php
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$order = [
    ['2x Burger', ['no onion']],
    ['1x Fries', []],
    ['1x Salad', ['dressing apart', 'no nuts']],
];

$receipt = ReceiptBuilder::create()
    ->magnify(3, text: 'TABLE 7')
    ->newline()
    ->text(date('H:i'))
    ->newline()
    ->separator('=');

foreach ($order as [$dish, $changes]) {
    $receipt->bold()->magnify(2, text: $dish)->end()->newline();

    foreach ($changes as $change) {
        $receipt->text('  ')->negative(" {$change} ")->newline();
    }
}

$receipt = $receipt->cut()->build();
```

![Kitchen ticket with large text](images/kitchen-ticket.png){ .receipt }

## Without the builder

`send()` prints a few commands at once. The first argument is a list of print settings:

```php
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Cut;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;

$printer->send([], new Text('Hello World!'), new Cut(partial: true));
```

## Next

- [Images and logos](images-and-logos.md)
- [Write a receipt as text](markup.md) with Star Document Markup
- [API reference](api-reference.md) with every command, including the cash drawer and sounds
