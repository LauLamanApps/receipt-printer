# CloudPRNT in plain PHP

`receipt-printer-cloudprnt` has the protocol without a framework. You connect three requests to it.

```bash
composer require laulamanapps/receipt-printer-cloudprnt
```

## Answer the printer

The printer uses one URL with three methods:

```php
use LauLamanApps\ReceiptPrinter\CloudPrnt\Protocol\JobConfirmation;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Protocol\JobRequest;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Protocol\PollRequest;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Queue\FilesystemPrintJobQueue;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Server\CloudPrntServer;

$queue = new FilesystemPrintJobQueue('/var/cloudprnt');
$server = new CloudPrntServer($queue);

$mac = (string) ($_GET['mac'] ?? '');
$token = $_GET['token'] ?? null;

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST': // Any jobs?
        $poll = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($poll)) {
            http_response_code(400);
            break;
        }
        header('Content-Type: application/json');
        echo json_encode($server->poll(PollRequest::fromArray($poll))->toArray());
        break;

    case 'GET': // Download the job
        $job = $server->getJob(new JobRequest($mac, $token, $_GET['type'] ?? null));
        if ($job === null) {
            http_response_code(404);
            break;
        }
        header('Content-Type: '.$job->mediaType);
        echo $job->payload;
        break;

    case 'DELETE': // The result
        $server->confirmJob(new JobConfirmation($mac, $token, rawurldecode($_GET['code'] ?? '200 OK')));
        break;
}
```

Check the [user name and password](security.md#user-name-and-password) first, for all three methods.

## Print

A CloudPRNT printer is a normal `Printer`. Its connection adds jobs to the queue:

```php
use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Transport\CloudPrntQueueTransport;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;

$printer = new Printer(
    (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL),
    (new PrinterDriverFactory())->create(),
    new CloudPrntQueueTransport($queue, '00:11:62:aa:bb:cc'),
);

$printer->print($receipt);
```

## Track printers and receive events

Implement `PrinterRepositoryInterface` for your database, with `findByMac()`, `all()` and `save()`. Give it to a
`PrinterTracker`, with any PSR-14 event dispatcher:

```php
use LauLamanApps\ReceiptPrinter\CloudPrnt\Printer\PrinterTracker;
use LauLamanApps\ReceiptPrinter\CloudPrnt\Queue\EventDispatchingPrintJobQueue;

$queue = new EventDispatchingPrintJobQueue(new FilesystemPrintJobQueue('/var/cloudprnt'), $dispatcher);
$tracker = new PrinterTracker($printerRepository, $dispatcher);

$server = new CloudPrntServer($queue, $tracker);
```

Now you know [every printer that polls](printers-and-jobs.md) and receive [events](events.md).

## Queues

| Class | Keeps jobs |
|---|---|
| `FilesystemPrintJobQueue` | As one JSON file per job |
| `InMemoryPrintJobQueue` | In memory, for tests |
| `EventDispatchingPrintJobQueue` | In another queue, and sends events |

They print in order, per printer, and delete finished jobs. Implement `PrintJobQueueInterface` to keep them somewhere
else or longer.

## Upgrade from 1.3

`AsbStatus` moved to the Star driver and `PrinterCondition` to the core package. Their old names in the
`CloudPrnt\Printer` namespace still work, and are removed in 2.0.
