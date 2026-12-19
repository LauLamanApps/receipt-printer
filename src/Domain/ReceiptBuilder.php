<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain;

use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Cut;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Feed;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\OpenDrawer;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Barcode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Column;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\GS1DataBarExpanded;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageUrl;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageWidth;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Logo;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Pdf417;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\QRCode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Separator;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\Align;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\NewLine;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Bold;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Font;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Invert;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Magnify;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Negative;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Underline;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Upperline;
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\QRCodeErrorCorrection;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;

final class ReceiptBuilder
{
    /**
     * @var array<PrintSetting>
     */
    private array $printSettings = [];

    /** @var Command */
    private array $stack = [[]];
    private array $currentOpen = [];

    public static function create(PrintSetting ...$settings): self
    {
        $self = new self();
        $self->printSettings = $settings;


        return $self;
    }

    private function &current(): array
    {
        return $this->stack[array_key_last($this->stack)];
    }

    public function open(string $class, array $args = []): self
    {
        $this->currentOpen[] = [$class, $args];
        $this->stack[] = [];
        return $this;
    }

    /**
     * Ends the current block
     */
    public function end(): self
    {
        if (count($this->stack) < 2) {
            throw new \LogicException('No open block to end.');
        }

        $children = array_pop($this->stack);
        [$class, $args] = array_pop($this->currentOpen);
        $args = array_merge($args, $children);
        $this->current()[] = new $class(...$args);

        return $this;
    }
    // --------------------
    // Layout commands
    // --------------------

    public function newline(): self
    {
        $this->current()[] = new NewLine();
        return $this;
    }

// ========================================================================================================================================================================
    // --------------------
    // Style commands
    // --------------------

    /**
     * Sets the text alignment
     */
    public function align(Alignment $mode): self
    {
        return $this->open(Align::class, [$mode]);
    }

    /**
     * Make text bold
     */
    public function bold(?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Bold::class);
        }
        $this->current()[] = new Bold(new Text($text));
        return $this;
    }

    /**
     * Sets the font type
     */
    public function font(FontType $font, ?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Font::class, [$font]);
        }
        $this->current()[] = new Font($font, new Text($text));
        return $this;
    }

    /**
     * Inverts upside-down printing
     */
    /**
     * Print white text on a black background (alias of negative()).
     */
    public function invert(?string $text = null): self
    {
        return $this->negative($text);
    }

    /**
     * Print white text on a black background
     */
    public function negative(?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Negative::class);
        }
        $this->current()[] = new Negative(new Text($text));
        return $this;
    }

    /**
     * Sets the text size
     */
    public function magnify(int $width, ?int $height = null, ?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Magnify::class, [$width, $height]);
        }
        $this->current()[] = new Magnify($width, $height, new Text($text));
        return $this;
    }

    // --------------------
    // Layout commands
    // --------------------

    /**
     * Prints a column of text (left and right)
     */
    public function column(string|callable $left, string|callable $right, string|callable|null $short = null, ?int $indent = null, ?string $spacer = ' '): self
    {
        if (is_string($left)) {
            $left = [new Text($left)];
        } else {
            $leftBuilder = self::create();
            $left($leftBuilder);
            $left = $leftBuilder->build()->getCommands();
        }

        if (is_string($right)) {
            $right = [new Text($right)];
        } else {
            $rightBuilder = self::create();
            $right($rightBuilder);
            $right = $rightBuilder->build()->getCommands();
        }
        if (is_string($short)) {
            $short = [new Text($short)];
        } elseif ($short !== null) {
            $shortBuilder = self::create();
            $short($shortBuilder);
            $short = $shortBuilder->build()->getCommands();
        }

        $this->current()[] = new Column($left, $right, $short, $indent, $spacer);

        return $this;
    }

    /**
     * Prints a separator line
     */
    public function separator(string $char = '-'): self
    {
        $this->current()[] = new Separator($char);
        return $this;
    }

    /**
     * Prints text
     */
    public function text(string $text): self
    {
        $this->current()[] = new Text($text);
        return $this;
    }

    /**
     * Underlines text
     */
    public function underline(?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Underline::class);
        }
        $this->current()[] = new Underline(new Text($text));
        return $this;
    }

    /**
     * Underlines text
     */
    public function upperline(?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Upperline::class);
        }
        $this->current()[] = new Upperline(new Text($text));
        return $this;
    }

    /**
     * Underlines text
     */
    public function upsideDown(?string $text = null): self
    {
        if ($text === null) {
            return $this->open(Invert::class);
        }
        $this->current()[] = new Invert(new Text($text));
        return $this;
    }

    // --------------------
    // Paper commands
    // --------------------

    /**
     * Cuts the paper
     */
    public function cut(?bool $feed = true, ?bool $partial = false): self
    {
        $this->current()[] = new Cut($feed, $partial);
        return $this;
    }

    /**
     * Feeds the paper
     */
    public function feed(int $lines = 1): self
    {
        $this->current()[] = new Feed($lines);
        return $this;
    }

    /**
     * Opens the cash drawer connected to the printer
     */
    public function openDrawer(): self
    {
        $this->current()[] = new OpenDrawer();
        return $this;
    }

    // --------------------
    // Barcode commands
    // --------------------

    /**
     * Prints a barcode
     */
    public function barcode(
        string $data,
        BarcodeType $type = BarcodeType::CODE39,
        int $width = 1,
        int $height = 80,
        bool $hri = true
    ): self {
        $this->current()[] = new Barcode($data, $type, $width, $height, $hri);
        return $this;
    }

    /**
     * Prints a GS1 DataBar Expanded barcode
     */
    public function gs1DataBarExpanded(string $data): self
    {
        $this->current()[] = new GS1DataBarExpanded($data);
        return $this;
    }

    /**
     * Prints a PDF417 barcode
     */
    public function pdf417(
        string $data,
        ?int $sizeMode = 0,
        ?int $verticalWeight = 2,
        ?int $horizontalWeight = 3,
        ?int $ecc = 3,
        ?int $moduleX = 3,
        ?int $aspect = 3
    ): self {
        $this->current()[] = new Pdf417($data, $sizeMode, $verticalWeight, $horizontalWeight, $ecc, $moduleX, $aspect);
        return $this;
    }

    /**
     * Prints a QR code
     */
    public function qrCode(
        string $data,
        int $size = 5,
        QRCodeErrorCorrection $ec = QRCodeErrorCorrection::MEDIUM,
    ): self {
        $this->current()[] = new QRCode($data, $size, $ec);
        return $this;
    }

    // --------------------
    // Graphics commands
    // --------------------

    /**
     * Print one of the logos stored on the printer
     */
    public function logo(?int $number = 1, ?int $scale = 1): self
    {
        $this->current()[] = new Logo($number, $scale);
        return $this;
    }

    /**
     * Prints an image file in black and white. Width and height are in dots;
     * with height 0 the aspect ratio is kept. An image that is too wide for the
     * paper is scaled down.
     */
    public function imageFile(string $path, $with, $height, ?int $scale = 1)
    {
        $this->current()[] = new ImageFile($path, $with, $height, $scale);
        return $this;
    }

    /**
     * Prints an image from a http(s) or data URL, keeping its proportions.
     * Widths are in dots, or use ImageWidth for millimetres and percentages.
     */
    public function imageUrl(string $url, ImageWidth|int|null $width = null, ImageWidth|int|null $minWidth = null): self
    {
        $this->current()[] = new ImageUrl(
            $url,
            \is_int($width) ? ImageWidth::dots($width) : $width,
            \is_int($minWidth) ? ImageWidth::dots($minWidth) : $minWidth,
        );
        return $this;
    }

    // --------------------
    // Build
    // --------------------

    /**
     * Builds the receipt
     */
    public function build(): Receipt
    {
        if (count($this->stack) !== 1) {
            throw new \LogicException('Unclosed receipt scopes.');
        }

        return new Receipt($this->printSettings, $this->stack[0]);
    }
}