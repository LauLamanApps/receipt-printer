<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Draw;

/**
 * An image from a http(s) or data URL. The application downloads it while
 * encoding the receipt, not the printer.
 *
 * Without a width, one pixel becomes one dot. The proportions are always kept.
 */
final readonly class ImageUrl implements DrawCommand
{
    public function __construct(
        public string $url,
        public ?ImageWidth $width = null,
        public ?ImageWidth $minWidth = null,
    ) {
        if (preg_match('#^(https?://|data:)\S+$#Di', $url) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                '"%s" is not a http, https or data URL.',
                \strlen($url) > 100 ? substr($url, 0, 100) . '...' : $url
            ));
        }
    }
}
