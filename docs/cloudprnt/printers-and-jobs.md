# Printers and jobs

The server remembers each printer that polls as a `CloudPrntPrinter`. In Laravel this works by default, in
Symfony with `queue: doctrine`, and in plain PHP you [add a tracker](php.md#track-printers-and-receive-events).

In Symfony and Laravel you inject `PrinterRepositoryInterface` and `ReceiptPrinterFactory`. Below they are `$printers` and
`$receiptPrinters`.

## Find printers

```php
foreach ($printers->all() as $printer) {
    $printer->getMac();        // "00:11:62:aa:bb:cc"
    $printer->getName();       // null until you name it
    $printer->isOnline();      // polled in the last 60 seconds
    $printer->isReady();       // can print now
    $printer->getStatusCode(); // "200 OK"
    $printer->getLastSeenAt();
}
```

Printers do not report a name. Give them one:

```php
$printer = $printers->findByMac('00:11:62:aa:bb:cc');
$printer->rename('Front desk');
$printers->save($printer);
```

## Model and paper width

The server asks a printer for its type, the formats it accepts and its paper width. `ReceiptPrinterFactory` uses the
answers:

```php
$receiptPrinters->create($printer)->print($receipt);
```

It throws `PrinterNotConfigured` when the model or paper width is unknown or not supported, or when the printer does not
accept StarPRNT. A printer with an interface card, such as the IFBD-HI01X, reports the card instead of the model. Then
set the values yourself, which always wins:

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;

$printer->configure('TSP650 II', PaperWidth::LARGE); // null: as reported
$printers->save($printer);
```

Ask the printer again, for example after you changed its paper, with `$printer->requestIdentification()` and `save()`.

## Paper, cover and errors

```php
foreach ($printer->getConditions() as $condition) {
    $condition->name;            // "PaperNearEnd"
    $condition->stopsPrinting(); // false only for PaperNearEnd
}
```

These come from the last poll, so they are old when the printer is not online. A status that cannot be read gives no
conditions. [All conditions](../star-driver.md#conditions) are in the Star driver; `getAsbStatus()` gives the complete
status.

## Jobs

| Status | Meaning |
|---|---|
| `queued` | Waits for the next poll |
| `downloaded` | The printer has it, and has not reported back |
| `printed` | The printer confirmed it |
| `failed` | The printer reported an error, see the result code |

A printer gets its jobs one by one, in order. A failed job is not offered again, so it does not block the rest. To print
it after all, add it again with `$queue->enqueue($job->retry())`, for example
[when a job fails](events.md#print-a-failed-job-again).

In Symfony, jobs are `DoctrinePrintJob` entities, and in Laravel `CloudPrntJob` models. You can query them like any
other. They stay as history until you clean them up, in [Symfony](symfony.md#clean-up-old-jobs) or
[Laravel](laravel.md#clean-up-old-jobs).
