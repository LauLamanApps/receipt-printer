# Extend

## Your own connection

A connection has one method, which gets all bytes of the receipt. This one keeps them, which is useful in tests:

```php
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;

final class InMemoryTransport implements PrinterTransportInterface
{
    public string $bytes = '';

    public function write(string $data): void
    {
        $this->bytes .= $data;
    }
}

$transport = new InMemoryTransport();
$printer = $factory->transport($settings, $transport);
```

The example uses `$factory` and `$settings` from [getting started](getting-started.md#2-name-your-printer). Throw a
`RuntimeException` when the data cannot be delivered, like the other connections do.

## Your own driver

A driver makes another brand work. The builder, Star Document Markup, the socket and USB connections, and the Symfony
and Laravel packages then work without changes.

List the models in an enum. The value is the name that you use in configuration:

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;

enum AcmeModel: string implements PrinterModelInterface
{
    case A1 = 'Acme A1';
}
```

The driver creates the settings of each model, and turns commands into bytes. This one knows text, new lines and cuts:

```php
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Cut;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\ContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\NewLine;
use LauLamanApps\ReceiptPrinter\Domain\Contract\ConfigurablePrinterDriverInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Dpi;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Margin;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont\CharacterSize;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;

final class AcmeDriver implements ConfigurablePrinterDriverInterface
{
    public function getModels(): array
    {
        return AcmeModel::cases();
    }

    public function supports(PrinterModelInterface $model): bool
    {
        return $model instanceof AcmeModel;
    }

    public function createSettings(PrinterModelInterface $model, PaperWidth $paperWidth): PrinterSettings
    {
        return new PrinterSettings(
            manufacturer: 'Acme',
            model: $model,
            dpi: new Dpi(203),
            paperWidth: $paperWidth,
            margin: new Margin(30), // dots
            supportedFonts: [new SupportedFont(FontType::A, new CharacterSize(12, 24))],
        );
    }

    public function encode(PrinterSettingsInterface $printerSettings, Command ...$commands): string
    {
        $bytes = '';
        foreach ($commands as $command) {
            $bytes .= match (true) {
                $command instanceof Text => $command->value,
                $command instanceof NewLine => "\n",
                $command instanceof Cut => "\x1dV\x00", // see the manual of the printer
                // Styles and alignment hold the commands they apply to
                $command instanceof ContainerCommand => $this->encode($printerSettings, ...$command->children()),
                default => throw new \LogicException('Unsupported command '.$command::class),
            };
        }

        return $bytes;
    }
}
```

For images from a URL, accept an `ImageFetcherInterface` in your driver. The SDK has `HttpImageFetcher`, which downloads
them safely.

Add the driver, and use its models by name:

=== "Symfony"

    Register the driver as a service. With autoconfiguration, the default in `services.yaml`, that is all. Otherwise tag
    it with `laulamanapps_receipt_printer.driver`.

    ```yaml title="config/packages/receipt_printer.yaml"
    receipt_printer:
        printers:
            bar:
                model: 'Acme A1'
                paper: large
                transport:
                    type: socket
                    host: 192.168.0.13
    ```

=== "Laravel"

    ```php title="app/Providers/AppServiceProvider.php"
    public function register(): void
    {
        $this->app->tag(AcmeDriver::class, 'receipt-printer.driver');
    }
    ```

    ```php title="config/receipt-printer.php"
    'printers' => [
        'bar' => [
            'model' => 'Acme A1',
            'paper' => 'large',
            'transport' => ['type' => 'socket', 'host' => '192.168.0.13'],
        ],
    ],
    ```

=== "Plain PHP"

    ```php
    use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
    use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;

    $factory = new PrinterFactory(new AcmeDriver()); // add more drivers as extra arguments

    $printer = $factory->socket($factory->settings('Acme A1', PaperWidth::LARGE), '192.168.0.13');
    ```

Did you make a driver for a brand? Publish it as a package, and
[tell us](https://github.com/LauLamanApps/receipt-printer/issues) so that we can add it to the
[list of drivers](index.md#drivers).

## Your own CloudPRNT storage

Jobs and printers can be kept anywhere, see
your own job queue in [Symfony](cloudprnt/symfony.md#your-own-job-queue) or
[Laravel](cloudprnt/laravel.md#your-own-job-queue), and
[tracking printers](cloudprnt/php.md#track-printers-and-receive-events).
