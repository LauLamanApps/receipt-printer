<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Infrastructure\Php;

use LauLamanApps\ReceiptPrinter\Infrastructure\Php\SocketWrapper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SocketWrapperTest extends TestCase
{
    /** Like a printer: sends its status on connect, then takes its time to read. */
    private const PRINTER = <<<'PHP'
        $server = stream_socket_server('tcp://127.0.0.1:0');
        echo stream_socket_get_name($server, false), "\n";
        $client = stream_socket_accept($server, 10);
        fwrite($client, 'status');
        $received = 0;
        while (!feof($client)) {
            usleep(2000);
            $received += strlen((string) @fread($client, 8192));
        }
        echo $received, "\n";
        PHP;

    #[Test]
    public function closingDoesNotDiscardDataThePrinterHasNotReadYet(): void
    {
        $process = proc_open([\PHP_BINARY, '-r', self::PRINTER], [1 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($process);
        $address = trim((string) fgets($pipes[1]));

        $wrapper = new SocketWrapper();
        $errno = 0;
        $errstr = '';
        $socket = $wrapper->open('tcp://' . $address, $errno, $errstr, 5);
        $this->assertIsResource($socket, $errstr);

        // Make sure there is unread status data when closing.
        $read = [$socket];
        $write = $except = null;
        $this->assertSame(1, stream_select($read, $write, $except, 5));

        $data = str_repeat('x', 300_000);
        $this->assertSame(\strlen($data), $wrapper->write($socket, $data));
        $wrapper->close($socket);

        $this->assertSame((string) \strlen($data), trim((string) fgets($pipes[1])));
        $this->assertIsClosedResource($socket);
        fclose($pipes[1]);
        proc_close($process);
    }
}
