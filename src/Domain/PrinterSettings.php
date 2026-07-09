<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\Domain;

use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterModelInterface;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Dpi;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\Margin;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\SupportedFont;

final class PrinterSettings implements PrinterSettingsInterface
{
    private ?PrintSettings $printSettings = null;

    /** @param array<SupportedFont> $supportedFonts */

    public function __construct(
        public readonly string $manufacturer,
        public readonly PrinterModelInterface $model,
        public readonly Dpi $dpi,
        public readonly PaperWidth $paperWidth,
        public readonly Margin $margin,
        public readonly array $supportedFonts
    ) {
    }

    public function setPrintSettings(PrintSettings $printSettings): void
    {
        $this->printSettings = $printSettings;
    }

    public function getPrintSetting(string $printSetting): ?PrintSetting
    {
        return $this->printSettings?->get($printSetting);
    }

    public function getPrintSettings(): ?PrintSettings
    {
        return $this->printSettings;
    }

    public function getSupportedFont(FontType $font): SupportedFont
    {
        foreach ($this->supportedFonts as $supportedFont) {
            if ($supportedFont->font === $font) {
                return $supportedFont;
            }
        }

        throw new \InvalidArgumentException(sprintf("Font %s not supported.", $font->name));
    }
}