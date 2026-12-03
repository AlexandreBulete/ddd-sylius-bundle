<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Tests\Grid;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Infrastructure\Locale\ConfiguredLocales;
use AlexandreBulete\DddSyliusBundle\Grid\LocaleFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LocaleFilterTest extends TestCase
{
    /**
     * @return iterable<string, array{non-empty-list<string>, array<string, mixed>, array<string, mixed>}>
     */
    public static function criteria(): iterable
    {
        yield 'nothing asked: the default language' => [['fr', 'en'], ['title' => 'x'], ['title' => 'x', 'locale' => 'fr']];
        yield 'blank: the default language' => [['fr', 'en'], ['locale' => ''], ['locale' => 'fr']];
        yield 'a language: kept' => [['fr', 'en'], ['locale' => 'en'], ['locale' => 'en']];
        yield 'all: no restriction' => [['fr', 'en'], ['locale' => 'all', 'title' => 'x'], ['title' => 'x']];
        yield 'one language: never restricted' => [['fr'], ['locale' => 'fr'], []];
    }

    /**
     * @param non-empty-list<string> $enabled
     * @param array<string, mixed> $asked
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('criteria')]
    public function resolvesTheLanguageOfAGrid(array $enabled, array $asked, array $expected): void
    {
        self::assertSame($expected, LocaleFilter::criteria($asked, self::locales($enabled)));
    }

    #[Test]
    public function offersTheDefaultLanguageFirstThenAll(): void
    {
        $filter = LocaleFilter::create(self::locales(['fr', 'en']), 'Language');

        self::assertSame(
            ['FR' => 'fr', 'EN' => 'en', 'ddd_sylius.translations.all_languages' => 'all'],
            $filter->getFormOptions()['choices'],
        );
        self::assertFalse($filter->getFormOptions()['placeholder']);
    }

    /**
     * @param non-empty-list<string> $codes the default first
     */
    private static function locales(array $codes): LocalesInterface
    {
        return new ConfiguredLocales($codes, $codes[0]);
    }
}
