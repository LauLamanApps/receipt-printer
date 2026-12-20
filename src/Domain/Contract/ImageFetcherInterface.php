<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Contract;

/**
 * Downloads the images of ImageUrl commands.
 */
interface ImageFetcherInterface
{
    /**
     * @return string the contents of the image file
     *
     * @throws \RuntimeException when the URL is not allowed or cannot be downloaded
     */
    public function fetch(string $url): string;
}

// The old name, from when this was part of the Star driver. Removed in 2.0.
if (!class_exists(\LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageFetcher::class, false) && !interface_exists(\LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageFetcher::class, false)) {
    class_alias(ImageFetcherInterface::class, \LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageFetcher::class);
}
