# CloudPRNT in Laravel

```bash
composer require laulamanapps/receipt-printer-cloudprnt-laravel
php artisan migrate
```

For Laravel 11, 12 and 13.

## Set up

Choose a user name and password:

```ini title=".env"
CLOUDPRNT_USERNAME=printer
CLOUDPRNT_PASSWORD=
```

Now [set up the printer](index.md#set-up-the-printer) with the same ones and `https://your-app.example/cloudprnt`. The
package registers that route.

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

With [`receipt-printer-laravel`](../frameworks/laravel.md), a CloudPRNT printer works like any other:

```php title="config/receipt-printer.php"
'printers' => [
    'front_desk' => [
        'model' => 'mC-Print2',
        'paper' => 'small',
        'transport' => ['type' => 'cloudprnt', 'mac' => '00:11:62:aa:bb:cc'],
    ],
],
```

## Configuration

```bash
php artisan vendor:publish --tag=receipt-printer-cloudprnt-config
```

| Option | Default | |
|---|---|---|
| `route` | `/cloudprnt` | The path that printers poll |
| `middleware` | `[]` | Extra middleware. Not `web`: printers have no session or CSRF token |
| `username`, `password` | from `.env` | What the printer must log in with, see [security](security.md) |
| `authenticator` | `null` | [Your own login](security.md#a-login-per-printer), instead of `username` and `password` |
| `allow_without_login` | `false` | Only when something else protects the route |
| `queue` | `database` | `database`, `filesystem`, or [your own class](#your-own-job-queue) |
| `queue_dir` | `storage/app/cloudprnt` | Folder of the `filesystem` queue |
| `printers` | `database` with the database queue, otherwise `none` | Where printers are remembered: `database`, `none`, or your own `PrinterRepositoryInterface` |
| `connection` | the default connection | Database connection |
| `tables.printer` | `cloudprnt_printers` | Table for printers |
| `tables.print_job` | `cloudprnt_print_jobs` | Table for jobs |

Set the connection and table names before you migrate. With `printers` set to `none` there are no printer events and no
detected printers.

## Clean up old jobs

The database queue keeps finished jobs as history. Delete them from your schedule:

```php title="routes/console.php"
use Illuminate\Support\Facades\Schedule;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Laravel\Database\DatabasePrintJobQueue;

Schedule::call(fn (DatabasePrintJobQueue $queue) => $queue->purgeCompleted(now()->subDays(30)))->daily();
```

## Your own job queue

Implement `PrintJobQueueInterface` to keep jobs somewhere else, such as Redis, and set the class as `queue`:

```php title="config/receipt-printer-cloudprnt.php"
'queue' => App\CloudPrnt\RedisPrintJobQueue::class,
'printers' => 'database', // remember printers as well
```

- The interface documents what each method must do.
- A job stays available until `complete()` or `remove()`, because a printer may download it more than once.
- Add jobs through `PrintJobQueueInterface`, not through your own class, and do not bind that interface yourself. The
  package wraps your queue to send the [job events](events.md).
- To keep the jobs of your customers apart, inject `CurrentPrinterAccount`. During a request of a printer, `get()`
  returns what your [authenticator](security.md#a-login-per-printer) returned.
