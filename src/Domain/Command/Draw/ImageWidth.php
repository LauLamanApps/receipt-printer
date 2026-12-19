<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain\Command\Draw;

use LauLamanApps\ReceiptPrinter\Domain\Enum\ImageWidthUnit;

/**
 * Width of a printed image: in printer dots, in millimetres or as a percentage
 * of the printable width.
 */
final readonly class ImageWidth implements \Stringable
{
    private function __construct(
        public float $value,
        public ImageWidthUnit $unit,
    ) {
        if (!is_finite($value) || $value <= 0) {
            throw new \InvalidArgumentException('An image width must be greater than zero.');
        }
    }

    public static function dots(int $dots): self
    {
        return new self($dots, ImageWidthUnit::DOTS);
    }

    public static function millimetres(float $millimetres): self
    {
        return new self($millimetres, ImageWidthUnit::MILLIMETRES);
    }

    /** @param float $percentage of the printable width, e.g. 60 */
    public static function percent(float $percentage): self
    {
        return new self($percentage, ImageWidthUnit::PERCENT);
    }

    /** @param string $width e.g. "384", "48mm" or "60%" */
    public static function fromString(string $width): self
    {
        if (preg_match('/^(\d{1,6}(?:\.\d{1,6})?)\s*(mm|%|)$/Di', trim($width), $match) !== 1) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a valid image width. Use e.g. 384, 48mm or 60%%.', $width));
        }

        return new self((float) $match[1], ImageWidthUnit::from(strtolower($match[2])));
    }

    public function toDots(int $printableWidthDots, int $dpi): int
    {
        $dots = match ($this->unit) {
            ImageWidthUnit::DOTS => $this->value,
            ImageWidthUnit::MILLIMETRES => $this->value / 25.4 * $dpi,
            ImageWidthUnit::PERCENT => $this->value / 100 * $printableWidthDots,
        };

        return max(1, (int) round($dots));
    }

    public function __toString(): string
    {
        return $this->value . $this->unit->value;
    }
}
