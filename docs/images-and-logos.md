# Images and logos

Images need the `gd` PHP extension. The driver turns them into black and white dots and never prints them wider than the
paper.

## An image file

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->align(Alignment::CENTER)
        ->imageFile(__DIR__.'/logo.png', 230, 0)
        ->newline()
        ->text('Thank you!')
        ->newline()
    ->end()
    ->cut(partial: true)
    ->build();
```

The width and height are in printer dots. Height `0` keeps the proportions. A logo in black and white gives the sharpest
result; photos are dithered.

## An image from a URL

```php
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageWidth;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$receipt = ReceiptBuilder::create()
    ->imageUrl(
        'https://example.com/logo.png',
        width: ImageWidth::percent(60),
        minWidth: ImageWidth::millimetres(30),
    )
    ->cut(partial: true)
    ->build();
```

The proportions are always kept. Without a width, one pixel becomes one dot. Your server downloads the image, which you
first [turn on in the driver](star-driver.md#images-from-a-url).

## An image in a string

Do you already have the image in PHP, for example from a database or a chart library? Pass it as a `data:` URL. Nothing
is downloaded, so you don't have to turn anything on:

```php
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;

$png = file_get_contents(__DIR__.'/logo.png'); // or any other source

$receipt = ReceiptBuilder::create()
    ->imageUrl('data:image/png;base64,'.base64_encode($png))
    ->cut(partial: true)
    ->build();
```

The width options are the same as for other URLs. PNG, JPEG, GIF, BMP and WebP work, and the data must be base64 encoded.

## A logo in the printer

Store a logo in the memory of the printer, for example with the setup utility of Star, and print it by its number:

```php
$builder->logo(2);
```

This sends much less data than an image. All options are in the [API reference](api-reference.md#logos-and-images).
