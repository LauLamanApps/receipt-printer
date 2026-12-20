# Star Document Markup

[Star Document Markup](https://star-m.jp/products/s_print/sdk/StarDocumentMarkup/manual/en/index.html) describes a
receipt as text. This package converts it to a receipt and back, in PHP, so you do not need the CPUtil tool of Star.

The language comes from Star, but you do not need a Star printer: it works with every driver that supports the same
commands.

```bash
composer require laulamanapps/receipt-printer-star-document-markup
```

## Markup to a receipt

```php
use LauLamanApps\ReceiptPrinter\StarDocumentMarkup\MarkupTransformer;

$receipt = MarkupTransformer::fromMarkup(<<<'MARKUP'
    [align: middle]\
    [magnify: width 2; height 2]\
    Wi-Fi
    [magnify]\
    [align]\
    [column: left Coffee; right 2.50]
    [barcode: type qr; data https://example.com; cell 6]
    [cut: partial]
    MARKUP);

$printer->print($receipt);
```

The result is a normal receipt, the same as one from [the builder](building-receipts.md). The driver of your printer
decides how each command prints.

!!! tip

    Use a heredoc with quotes, `<<<'MARKUP'`. Without them PHP changes the backslashes.

## A receipt to markup

```php
echo MarkupTransformer::toMarkup($receipt);
```

Paste the result in the [Star Document Markup Designer](https://star-document-markup-designer.smcs.site/main/index#designer)
to see what it prints.

The size and error correction of QR codes, the size of barcodes, print density, print speed and sounds are not part of
the result. Markup has no images from a file, so a receipt with `imageFile()` throws an `InvalidArgumentException`.

## Supported tags

| Tag | Parameters |
|---|---|
| `align`, `bold`, `font`, `invert`, `negative`, `underline`, `upperline`, `magnify` or `mag` | `[tag]` without parameters ends the style |
| `plain` | Ends all styles |
| `column` or `col` | `left`, `right`, `short`, `indent` |
| `barcode` or `bc` | `type` (`qr`, `pdf417`, `code39`, `code93`, `code128`, `ean8`, `ean13`, `upca`, `upce`, `itf`) and `data`; for QR also `cell` and `level` |
| `image` | `url`, `width`, `min-width` |
| `logo`, `cut`, `feed`, `space` or `sp`, `drawer` | |

Tags that are not supported are left out.

- A `\` at the end of a line joins it with the next line.
- A line of at least three `-`, `=`, `_`, `*`, `#`, `~` or `.` becomes a separator as wide as the paper.
- Put a value with a `;` or `]` in quotes: `[barcode: type qr; data "WIFI:T:nopass;S:SSID;;"]`. Inside the quotes, put a
  `\` before a `"` or `\`.

## Images

```txt
[image: url https://example.com/logo.png; width 60%; min-width 48mm]\
```

Your server downloads the image, which you first turn on in the driver, as in the [Star driver](star-driver.md#images-from-a-url).
