# CloudPRNT in Symfony

```bash
composer require laulamanapps/receipt-printer-cloudprnt-symfony
```

## Set up

Symfony Flex registers the bundle. Without Flex, add it yourself:

```php title="config/bundles.php"
return [
    // ...
    LauLamanApps\ReceiptPrinter\CloudPrnt\Symfony\LauLamanAppsReceiptPrinterCloudPrntBundle::class => ['all' => true],
];
```

Keep jobs and printers in your database, and add the route:

```yaml title="config/packages/receipt_printer_cloudprnt.yaml"
receipt_printer_cloudprnt:
    queue: doctrine
    username: '%env(CLOUDPRNT_USERNAME)%'
    password: '%env(CLOUDPRNT_PASSWORD)%'
```

```yaml title="config/routes/receipt_printer_cloudprnt.yaml"
receipt_printer_cloudprnt:
    resource: '@LauLamanAppsReceiptPrinterCloudPrntBundle/config/routes.php'
    prefix: /cloudprnt
    trailing_slash_on_root: false
```

The bundle registers the Doctrine mapping, so you only create the tables:

```bash
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

Now [set up the printer](index.md#set-up-the-printer) with `https://your-app.example/cloudprnt`.

## Print

### To any printer that polls

A printer needs no configuration. When it first polls, the server asks for its model and paper width:

```php
use LauLamanApps\ReceiptPrinter\CloudPrnt\Printer\PrinterRepositoryInterface;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Printer\ReceiptPrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;

final readonly class OrderPrinting
{
    public function __construct(
        private PrinterRepositoryInterface $printers,
        private ReceiptPrinterFactory $receiptPrinters,
    ) {
    }

    public function print(string $mac, Receipt $receipt): void
    {
        $printer = $this->printers->findByMac($mac);
        if ($printer === null) {
            throw new \RuntimeException('This printer has not polled yet.');
        }

        $this->receiptPrinters->create($printer)->print($receipt);
    }
}
```

More about these printers, and what to do when the model is unknown, is in
[printers and jobs](printers-and-jobs.md).

### To a printer from your configuration

With [`receipt-printer-symfony`](../frameworks/symfony.md), a CloudPRNT printer works like any other:

```yaml title="config/packages/receipt_printer.yaml"
receipt_printer:
    printers:
        front_desk:
            model: 'mC-Print2'
            paper: small
            transport:
                type: cloudprnt
                mac: '00:11:62:aa:bb:cc'
```

## Configuration

| Option | Default | |
|---|---|---|
| `queue` | `filesystem` | `filesystem`, `doctrine`, or the id of [your own service](#your-own-job-queue) |
| `queue_dir` | `%kernel.project_dir%/var/cloudprnt` | Folder of the `filesystem` queue |
| `printers` | `doctrine` with `queue: doctrine`, otherwise `none` | Where printers are remembered: `doctrine`, `none`, or the id of your own `PrinterRepositoryInterface` |
| `tables.printer` | `cloudprnt_printer` | Table for printers |
| `tables.print_job` | `cloudprnt_print_job` | Table for jobs |
| `username`, `password` | | What the printer must log in with, see [security](security.md) |
| `authenticator` | | The id of [your own authenticator](security.md#a-login-per-printer), instead of `username` and `password` |

With `printers: none` there are no printer events, no `PrinterRepositoryInterface` and no detected printers.

!!! warning "Renaming a table that has data"

    Write that migration yourself with `ALTER TABLE ... RENAME TO ...`. A generated migration makes new, empty tables
    and drops the old ones.

## Clean up old jobs

The Doctrine queue keeps finished jobs as history. Delete them from a scheduled task:

```php
use LauLamanApps\ReceiptPrinter\CloudPrnt\Symfony\Doctrine\DoctrinePrintJobQueue;

/** @var DoctrinePrintJobQueue $queue */
$queue->purgeCompleted(new \DateTimeImmutable('-30 days'));
```

## Your own job queue

Implement `PrintJobQueueInterface` to keep jobs somewhere else, such as Redis:

```yaml title="config/packages/receipt_printer_cloudprnt.yaml"
receipt_printer_cloudprnt:
    queue: App\CloudPrnt\RedisPrintJobQueue
    printers: doctrine # remember printers as well
```

- The interface documents what each method must do.
- A job stays available until `complete()` or `remove()`, because a printer may download it more than once.
- Keep the `token`, `printerMac`, `payload` (binary) and `mediaType` of a job.
- Add jobs through the autowired `PrintJobQueueInterface`, not through your own class. The bundle wraps your queue to
  send the [job events](events.md).

### Jobs per account

To keep the jobs of your customers apart, store the account with each job and inject `CurrentPrinterAccount`. During a
request of a printer, `get()` returns what your [authenticator](security.md#a-login-per-printer) returned:

```php
public function peek(string $printerMac): ?PrintJob
{
    return $this->firstJob($this->account->get(), $printerMac);
}
```

Use it in `peek()`, `find()`, `markDownloaded()` and `complete()`. It is `null` when your own app calls `enqueue()` or
`remove()`, so find the account there yourself.

## Upgrade from 1.0

Since 1.1 the Doctrine tables store more about a printer. Make and run a migration when you deploy: polls fail while
the new columns are missing.
