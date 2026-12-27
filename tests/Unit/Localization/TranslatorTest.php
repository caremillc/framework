<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Localization;

use Careminate\Localization\Exception\LocalizationException;
use Careminate\Localization\Loader\ArrayLoader;
use Careminate\Localization\Locale;
use Careminate\Localization\LocaleResolver;
use Careminate\Localization\TranslationRepository;
use Careminate\Localization\Translator;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private function translator(): Translator
    {
        return new Translator(new TranslationRepository(new ArrayLoader(['en' => ['messages' => ['welcome' => 'Hello {name}','nested' => ['key' => 'Value'],'empty' => '','plural' => '{count, plural, one {# item} other {# items}}']], 'ar' => ['messages' => ['welcome' => 'مرحبًا {name}','plural' => '{count, plural, two {إشعاران} other {# إشعار}}']]])));
    }
    public function testParameters(): void
    {
        self::assertSame('Hello Ada', $this->translator()->translate('messages.welcome', ['name' => 'Ada']));
    }
    public function testNested(): void
    {
        self::assertSame('Value', $this->translator()->translate('messages.nested.key'));
    }
    public function testFallback(): void
    {
        self::assertSame('Value', $this->translator()->translate('messages.nested.key', [], 'ar'));
    }
    public function testMissing(): void
    {
        self::assertSame('messages.unknown', $this->translator()->translate('messages.unknown'));
    }
    public function testEmpty(): void
    {
        self::assertSame('', $this->translator()->translate('messages.empty'));
    }
    public function testEnglishPlural(): void
    {
        self::assertSame('2 items', $this->translator()->translate('messages.plural', ['count' => 2]));
    }
    public function testArabicPlural(): void
    {
        self::assertSame('إشعاران', $this->translator()->translate('messages.plural', ['count' => 2], 'ar'));
    }
    public function testDirection(): void
    {
        self::assertSame('rtl', (new Locale('ar-AE'))->direction());
    }
    public function testInvalidLocale(): void
    {
        $this->expectException(LocalizationException::class);
        new Locale('../en');
    }
    public function testTraversal(): void
    {
        $this->expectException(LocalizationException::class);
        $this->translator()->has('../messages');
    }
    public function testNegotiation(): void
    {
        self::assertSame('ar', (new LocaleResolver(['en','ar']))->negotiate('ar-AE,en;q=0.5'));
    }
    public function testQuality(): void
    {
        self::assertSame('en', (new LocaleResolver(['en','ar']))->negotiate('ar;q=0.4,en;q=0.9'));
    }
    public function testZeroQuality(): void
    {
        self::assertSame('ar', (new LocaleResolver(['en','ar']))->negotiate('en;q=0,*;q=0.5'));
    }
    public function testIsolation(): void
    {
        $t = $this->translator();
        self::assertSame('مرحبًا Ada', $t->translate('messages.welcome', ['name' => 'Ada'], 'ar'));
        self::assertSame('Hello Ada', $t->translate('messages.welcome', ['name' => 'Ada']));
    }
}
