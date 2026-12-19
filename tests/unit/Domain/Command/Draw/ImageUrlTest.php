<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Domain\Command\Draw;

use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageUrl;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageWidth;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImageUrlTest extends TestCase
{
    #[Test]
    public function theBuilderAcceptsDotsAndWidths(): void
    {
        $receipt = ReceiptBuilder::create()
            ->imageUrl('https://example.com/a.png', 384, ImageWidth::millimetres(30))
            ->build();

        self::assertEquals(
            [new ImageUrl('https://example.com/a.png', ImageWidth::dots(384), ImageWidth::millimetres(30))],
            $receipt->getCommands()
        );
    }

    #[Test]
    #[DataProvider('invalidUrlProvider')]
    public function itRejectsOtherUrls(string $url): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ImageUrl($url);
    }

    public static function invalidUrlProvider(): iterable
    {
        foreach (['', 'logo.png', '/etc/passwd', 'file:///etc/passwd', 'php://input', "https://example.com/a\nb"] as $url) {
            yield $url => [$url];
        }
    }

    #[Test]
    #[DataProvider('widthProvider')]
    public function itConvertsWidthsToDots(string $width, int $dots, string $normalized): void
    {
        $width = ImageWidth::fromString($width);

        self::assertSame($dots, $width->toDots(400, 203));
        self::assertSame($normalized, (string) $width);
    }

    public static function widthProvider(): iterable
    {
        yield ['200', 200, '200'];
        yield ['60%', 240, '60%'];
        yield ['12.5 %', 50, '12.5%'];
        yield ['48MM', 384, '48mm'];
    }

    #[Test]
    #[DataProvider('invalidWidthProvider')]
    public function itRejectsInvalidWidths(string $width): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ImageWidth::fromString($width);
    }

    public static function invalidWidthProvider(): iterable
    {
        foreach (['', '0', '-5', '5cm', 'wide', '1e9'] as $width) {
            yield $width => [$width];
        }
    }
}
