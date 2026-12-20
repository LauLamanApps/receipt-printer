# Star driver

`laulamanapps/receipt-printer-driver-star-micronics` turns a receipt into StarPRNT commands. The Symfony, Laravel and
CloudPRNT packages install it for you.

## Models

| Model | In configuration | In PHP | Paper | Tested |
|---|---|---|---|---|
| mC-Print2 | `mC-Print2` | `PrinterModel::MC_PRINT2` | 58 mm | yes |
| mC-Print3 | `mC-Print3` | `PrinterModel::MC_PRINT3` | 58 mm, 80 mm | no |
| TSP650 II | `TSP650 II` | `PrinterModel::TSP650_II` | 58 mm, 80 mm | yes |

`PrinterSettingsFactory` throws a `RuntimeException` when a model does not have the paper width. What works on which
printer is in [tested printers](tested-printers.md).

## Characters and code page

Text is sent as it is, except for `€`, which is converted for the code page. A receipt with a `€` selects `CP_858`;
other receipts keep the code page of the printer. Set another one as a print setting of the receipt:

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;

$receipt = ReceiptBuilder::create(new CodePageSetting(CodePage::CP_1252))
    ->text('€ 4.50')
    ->build();
```

`€` is converted for `CP_858` and `CP_1252`. With other code pages it is printed as `E`.

## Images from a URL

Your server downloads these images, not the printer. That is off by default, because the server then opens whatever
address is in the receipt.

=== "Symfony"

    ```yaml title="config/packages/receipt_printer.yaml"
    receipt_printer:
        image_urls:
            enabled: true
            allowed_hosts: ['example.com', '*.example.com'] # empty: every public host
            # allow_private_networks: false # only safe when you control all URLs
            # timeout: 5                    # seconds per image
            # max_bytes: 5000000
    ```

=== "Laravel"

    ```php title="config/receipt-printer.php"
    'image_urls' => [
        'enabled' => true,
        'allowed_hosts' => ['example.com', '*.example.com'], // empty: every public host
        // 'allow_private_networks' => false, // only safe when you control all URLs
        // 'timeout' => 5,                    // seconds per image
        // 'max_bytes' => 5_000_000,
    ],
    ```

=== "Plain PHP"

    ```php
    use LauLamanApps\ReceiptPrinter\Infrastructure\Image\HttpImageFetcher;
    use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;

    $driver = (new PrinterDriverFactory())->create(new HttpImageFetcher(
        allowedHosts: ['example.com', '*.example.com'], // empty: every public host
    ));
    ```

Downloading needs the `curl` PHP extension. It only uses http(s), refuses addresses in private networks, connects
without a proxy, and limits the time and the size. When an image cannot be downloaded, printing throws a
`RuntimeException` and nothing is printed. [`data:` URLs](images-and-logos.md#an-image-in-a-string) always
work, also when this is off.

To download images your own way, implement `ImageFetcherInterface` of the SDK. In Symfony, register it as a service for that interface; in
Laravel, bind it in a service provider. Leave `image_urls` off.

!!! note "Changed in 1.3"

    `HttpImageFetcher` and the interface are now in the SDK, so that every driver can use them. The old names
    `StarMicronics\Image\HttpImageFetcher` and `StarMicronics\Image\ImageFetcher` keep working until 2.0.

## Printer status

A Star printer sends its status when its state changes: over port 9100, over USB and with every CloudPRNT poll.
`AsbStatus` reads it:

```php
use LauLamanApps\ReceiptPrinter\StarMicronics\Status\AsbStatus;

$status = AsbStatus::fromString('29 a 2a 0 0 8 0 2 0 0 0 0');

$status?->conditions();               // [Offline, CoverOpen, PaperEmpty]
$status?->isCompulsionSwitchClosed(); // the sensor of the cash drawer
```

`fromString()` returns `null` for a value that is not an automatic status. Whether a closed switch means an open drawer
depends on the drawer.

### Conditions

`PrinterCondition` is part of the core package, so every driver can use it.

| Condition | Meaning | Stops printing |
|---|---|---|
| `Offline` | The printer is offline, also when switched offline by hand | yes |
| `CoverOpen` | The cover is open | yes |
| `PaperEmpty` | The paper roll is empty | yes |
| `PaperNearEnd` | The roll is almost empty | no |
| `HeadOverheated` | The head is too hot | yes |
| `CutterError` | The cutter failed | yes |
| `MechanicalError` | A mechanical error, or a head thermistor error on some models | yes |
| `UnrecoverableError` | Switch the printer off and on, or have it repaired | yes |

`$condition->stopsPrinting()` gives the last column. With CloudPRNT you get the conditions
[for every printer](cloudprnt/printers-and-jobs.md#paper-cover-and-errors).
