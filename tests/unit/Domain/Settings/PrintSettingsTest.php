<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\Domain\Settings;

use InvalidArgumentException;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FirstFakeSetting implements PrintSetting
{
}

final class SecondFakeSetting implements PrintSetting
{
}

final class PrintSettingsTest extends TestCase
{
    #[Test]
    public function itCanAddAndRetrieveASingleSetting(): void
    {
        $settings = new PrintSettings();
        $setting = $this->createMock(PrintSetting::class);
        $className = get_class($setting);

        $settings->add($setting);

        $this->assertSame($setting, $settings->get($className));
    }

    #[Test]
    public function itReturnsNullForAnUnknownSetting(): void
    {
        $settings = new PrintSettings();
        $setting = $this->createMock(PrintSetting::class);
        $className = get_class($setting);

        $this->assertNull($settings->get($className));
    }

    #[Test]
    public function itCanAddMultipleDifferentSettings(): void
    {
        $settings = new PrintSettings();

        $settingA = new FirstFakeSetting();
        $settingB = new SecondFakeSetting();

        $settings->add($settingA, $settingB);

        $this->assertSame($settingA, $settings->get(FirstFakeSetting::class));
        $this->assertSame($settingB, $settings->get(SecondFakeSetting::class));
    }

    #[Test]
    public function itReturnsAllSettings(): void
    {
        $settings = new PrintSettings();

        $settingA = new FirstFakeSetting();
        $settingB = new SecondFakeSetting();

        $settings->add($settingA, $settingB);

        $this->assertSame(
            [
                FirstFakeSetting::class => $settingA,
                SecondFakeSetting::class => $settingB,
            ],
            $settings->all()
        );
    }

    #[Test]
    public function itThrowsWhenAddingTheSameSettingTwice(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('already set');

        $settings = new PrintSettings();
        $setting = $this->createMock(PrintSetting::class);

        $settings->add($setting);
        $settings->add($setting);
    }
}
