<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Infrastructure\Php;

class SocketWrapper
{
    /** Seconds to wait for the other side to close the connection. */
    private const CLOSE_TIMEOUT = 5.0;

    public function open(string $uri, int &$errno, string &$errstr, float $timeout)
    {
        return @stream_socket_client($uri, $errno, $errstr, $timeout);

        return @fsockopen($host, $port, $errno, $errstr, $timeout);
    }

    public function write($socket, string $data): int|false
    {
        return fwrite($socket, $data);
    }

    public function flush($socket): void
    {
        fflush($socket);
    }

    /**
     * Closes the connection once the printer has received everything.
     *
     * Printers send status data that nobody reads. Closing a socket with unread
     * data resets the connection, which discards what is still underway: the
     * printer then misses the end of larger receipts, e.g. those with images.
     * So announce the end of the data, and read until the printer hangs up.
     */
    public function close($socket): void
    {
        if (@stream_socket_shutdown($socket, \STREAM_SHUT_WR)) {
            stream_set_blocking($socket, false);
            $deadline = microtime(true) + self::CLOSE_TIMEOUT;

            while (!feof($socket) && ($remaining = $deadline - microtime(true)) > 0) {
                $read = [$socket];
                $write = $except = null;
                if (@stream_select($read, $write, $except, (int) $remaining, (int) (fmod($remaining, 1) * 1_000_000)) === false) {
                    break;
                }
                if ($read !== [] && fread($socket, 8192) === false) {
                    break;
                }
            }
        }

        fclose($socket);
    }
}
