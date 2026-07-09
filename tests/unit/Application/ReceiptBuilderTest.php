<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Application;

use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Cut;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Feed;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\OpenDrawer;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Barcode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Column;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\GS1DataBarExpanded;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Logo;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Pdf417;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\QRCode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Separator;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\Align;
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
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReceiptBuilderTest extends TestCase
{
    #[Test]
    public function itCanAddTextAndBoldCommands(): void
    {
        $receipt = ReceiptBuilder::create()
            ->text('Hello')
            ->bold('Bold Text')
            ->build();

        $commands = $receipt->getCommands();
        $this->assertCount(2, $commands);
        $this->assertInstanceOf(Text::class, $commands[0]);
        $this->assertInstanceOf(Bold::class, $commands[1]);
    }

    #[Test]
    public function itCanUseAlignAndFontCommands(): void
    {
        $receipt = ReceiptBuilder::create()
            ->align(Alignment::CENTER)->end()
            ->font(FontType::A, 'Font A Text')
            ->build();

        $commands = $receipt->getCommands();
        $this->assertInstanceOf(Align::class, $commands[0]);
        $this->assertInstanceOf(Font::class, $commands[1]);
    }

    #[Test]
    public function itCanUseInvertMagnifyUnderlineUpperlineAndUpsideDown(): void
    {
        $receipt = ReceiptBuilder::create()
            ->invert('Invert Text')
            ->magnify(2, 3, 'Magnified')
            ->underline('Underline')
            ->upperline('Upperline')
            ->upsideDown('UpsideDown')
            ->build();

        $commands = $receipt->getCommands();
        $this->assertInstanceOf(Negative::class, $commands[0]);
        $this->assertInstanceOf(Magnify::class, $commands[1]);
        $this->assertInstanceOf(Underline::class, $commands[2]);
        $this->assertInstanceOf(Upperline::class, $commands[3]);
        $this->assertInstanceOf(Invert::class, $commands[4]);
    }

    #[Test]
    public function itCanUseColumnAndSeparatorCommands(): void
    {
        $receipt = ReceiptBuilder::create()
            ->column('Left', 'Right')
            ->separator('-')
            ->build();

        $commands = $receipt->getCommands();
        $this->assertInstanceOf(Column::class, $commands[0]);
        $this->assertInstanceOf(Separator::class, $commands[1]);
    }

    #[Test]
    public function itCanUsePaperCommands(): void
    {
        $receipt = ReceiptBuilder::create()
            ->cut()
            ->feed(2)
            ->openDrawer()
            ->build();

        $commands = $receipt->getCommands();
        $this->assertInstanceOf(Cut::class, $commands[0]);
        $this->assertInstanceOf(Feed::class, $commands[1]);
        $this->assertInstanceOf(OpenDrawer::class, $commands[2]);
    }

    #[Test]
    public function itCanAddAllBarcodeCommands(): void
    {
        $receipt = ReceiptBuilder::create()
            ->barcode('123', BarcodeType::CODE128)
            ->gs1DataBarExpanded('456')
            ->pdf417('789')
            ->qrCode('ABC', 5, QRCodeErrorCorrection::MEDIUM)
            ->build();

        $commands = $receipt->getCommands();
        $this->assertInstanceOf(Barcode::class, $commands[0]);
        $this->assertInstanceOf(GS1DataBarExpanded::class, $commands[1]);
        $this->assertInstanceOf(Pdf417::class, $commands[2]);
        $this->assertInstanceOf(QRCode::class, $commands[3]);
    }

    #[Test]
    public function itCanAddGraphicsCommands(): void
    {
        $receipt = ReceiptBuilder::create()
            ->logo(1, 2)
            ->imageFile('/path/to/file', 100, 50)
            ->build();

        $commands = $receipt->getCommands();
        $this->assertInstanceOf(Logo::class, $commands[0]);
        $this->assertInstanceOf(ImageFile::class, $commands[1]);
    }

    #[Test]
    public function itCanBuildNestedCommandsWithOpenAndEnd(): void
    {
        $receipt = ReceiptBuilder::create()
            ->bold()
            ->text('Nested Bold')
            ->end()
            ->align(Alignment::RIGHT)
            ->text('Nested Align')
            ->end()
            ->build();

        $commands = $receipt->getCommands();
        $this->assertCount(2, $commands);
        $this->assertInstanceOf(Bold::class, $commands[0]);
        $this->assertInstanceOf(Align::class, $commands[1]);


        $boldChildren = $commands[0]->children();
        $this->assertCount(1, $boldChildren);
        $this->assertInstanceOf(Text::class, $boldChildren[0]);

        $alignChildren = $commands[1]->children();
        $this->assertCount(1, $alignChildren);
        $this->assertInstanceOf(Text::class, $alignChildren[0]);
    }

    #[Test]
    public function itThrowsExceptionWhenEndingWithoutOpenBlock(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('No open block to end.');

        ReceiptBuilder::create()->end();
    }

    #[Test]
    public function itThrowsExceptionForUnclosedScopesOnBuild(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Unclosed receipt scopes.');

        ReceiptBuilder::create()
            ->bold()
            ->build(); // forgot to end the bold block
    }
}
