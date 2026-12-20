# Events

CloudPRNT events are in the `LauLamanApps\ReceiptPrinter\CloudPrnt\Event` namespace. In Symfony and Laravel you
listen to them like any other event. In plain PHP they go to [your PSR-14 dispatcher](php.md#track-printers-and-receive-events).

## Jobs

| Event | When | Properties |
|---|---|---|
| `JobQueued` | A job was added | `job` |
| `JobDownloaded` | The printer downloaded it; again on every download | `job` |
| `JobPrinted` | The printer confirmed that it was printed | `job`, `resultCode` |
| `JobFailed` | The printer reported an error | `job`, `resultCode` |

## Printers

These need [tracked printers](printers-and-jobs.md).

| Event | When |
|---|---|
| `PrinterDetected` | An unknown printer polls for the first time |
| `PrinterIdentified` | A printer reported its type, formats or paper width |
| `PrinterPolled` | Every poll, so every few seconds |
| `PrinterStatusChanged` | The status code changed, for example from `200 OK` to `410 Out of paper` |
| `PrinterConditionsChanged` | The conditions changed, for example because the cover was opened |
| `PrinterStartedPrinting`, `PrinterFinishedPrinting` | The printer started or stopped printing between two polls |

A short job can start and finish between two polls. Follow jobs with `JobPrinted`, not with `PrinterFinishedPrinting`.

## Print a failed job again

=== "Symfony"

    ```php
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Event\JobFailed;
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Queue\PrintJobQueueInterface;
    use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

    #[AsEventListener]
    final readonly class RetryTimedOutJobs
    {
        public function __construct(private PrintJobQueueInterface $queue)
        {
        }

        public function __invoke(JobFailed $event): void
        {
            if (str_starts_with($event->resultCode, '520')) { // download timeout
                $this->queue->enqueue($event->job->retry());
            }
        }
    }
    ```

=== "Laravel"

    ```php
    namespace App\Listeners;

    use LauLamanApps\ReceiptPrinter\CloudPrnt\Event\JobFailed;
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Queue\PrintJobQueueInterface;

    final readonly class RetryTimedOutJobs
    {
        public function __construct(private PrintJobQueueInterface $queue)
        {
        }

        public function handle(JobFailed $event): void
        {
            if (str_starts_with($event->resultCode, '520')) { // download timeout
                $this->queue->enqueue($event->job->retry());
            }
        }
    }
    ```

## Warn when the paper runs out

=== "Symfony"

    ```php
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Event\PrinterConditionsChanged;
    use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterCondition;
    use Psr\Log\LoggerInterface;
    use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

    #[AsEventListener]
    final readonly class WarnAboutPaper
    {
        public function __construct(private LoggerInterface $logger)
        {
        }

        public function __invoke(PrinterConditionsChanged $event): void
        {
            if (in_array(PrinterCondition::PaperNearEnd, $event->conditions, true)) {
                $this->logger->warning('Printer {name} is almost out of paper.', [
                    'name' => $event->printer->getName() ?? $event->printer->getMac(),
                ]);
            }
        }
    }
    ```

=== "Laravel"

    ```php
    namespace App\Listeners;

    use LauLamanApps\ReceiptPrinter\CloudPrnt\Event\PrinterConditionsChanged;
    use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterCondition;
    use Psr\Log\LoggerInterface;

    final readonly class WarnAboutPaper
    {
        public function __construct(private LoggerInterface $logger)
        {
        }

        public function handle(PrinterConditionsChanged $event): void
        {
            if (in_array(PrinterCondition::PaperNearEnd, $event->conditions, true)) {
                $this->logger->warning('Printer {name} is almost out of paper.', [
                    'name' => $event->printer->getName() ?? $event->printer->getMac(),
                ]);
            }
        }
    }
    ```

!!! warning "Keep listeners fast"

    A listener runs while the printer waits for its answer. Hand slow work, such as sending an email, to a queue. An
    exception in a listener makes the request of the printer fail.

!!! warning "Queued listeners in Laravel"

    A queued listener for a job event must also implement `ShouldBeEncrypted`. The job holds binary data, which Laravel
    cannot put in its queue otherwise, and then the request of the printer fails.
