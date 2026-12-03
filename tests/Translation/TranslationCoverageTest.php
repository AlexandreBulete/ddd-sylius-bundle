<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Tests\Translation;

use AlexandreBulete\DddSyliusBundle\Translation\TranslationBadge;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationCoverage;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationState;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TranslationCoverageTest extends TestCase
{
    #[Test]
    public function anOriginalShowsEachOtherLanguage(): void
    {
        $family = [
            new TranslationVersion('fr-1', 'fr', 'À propos', true, false),
            new TranslationVersion('en-1', 'en', 'About', true, false),
            new TranslationVersion('es-1', 'es', 'Acerca', false, false),
            new TranslationVersion('de-1', 'de', 'À propos', false, false),
        ];

        self::assertEquals([
            new TranslationBadge('en', TranslationState::Online, 'en-1'),
            new TranslationBadge('es', TranslationState::Draft, 'es-1'),
            new TranslationBadge('de', TranslationState::Untranslated, 'de-1'),
            new TranslationBadge('it', TranslationState::Missing, null),
        ], TranslationCoverage::badges('fr-1', $family, ['fr', 'en', 'es', 'de', 'it']));
    }

    #[Test]
    public function aTranslationShowsItsOriginalByItsStatus(): void
    {
        $family = [
            new TranslationVersion('fr-1', 'fr', 'À propos', false, false),
            new TranslationVersion('en-1', 'en', 'About', true, false),
        ];

        self::assertEquals(
            [new TranslationBadge('fr', TranslationState::Draft, 'fr-1')],
            TranslationCoverage::badges('en-1', $family, ['fr', 'en']),
        );
    }

    #[Test]
    public function aRecordAloneHasEveryOtherLanguageMissing(): void
    {
        self::assertEquals(
            [new TranslationBadge('en', TranslationState::Missing, null)],
            TranslationCoverage::badges('fr-1', [new TranslationVersion('fr-1', 'fr', 'Accueil', true, false)], ['fr', 'en']),
        );
    }
}
