<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Translation;

/**
 * The other languages of a record at a glance: one badge per enabled language
 * but the record's own, saying whether that version exists, is online, or was
 * copied and never rewritten (same title as the original).
 */
final class TranslationCoverage
{
    /**
     * @param list<TranslationVersion> $family  the original first, then its translations
     * @param list<string>             $locales the enabled languages, in display order
     *
     * @return list<TranslationBadge>
     */
    public static function badges(string $recordId, array $family, array $locales): array
    {
        $original = $family[0] ?? null;
        $own = null;
        $byLocale = [];
        foreach ($family as $version) {
            $byLocale[$version->locale] = $version;
            if ($version->id === $recordId) {
                $own = $version->locale;
            }
        }

        $badges = [];
        foreach ($locales as $locale) {
            if ($locale === $own) {
                continue;
            }
            $version = $byLocale[$locale] ?? null;
            $badges[] = new TranslationBadge($locale, self::state($version, $original), $version?->id);
        }

        return $badges;
    }

    private static function state(?TranslationVersion $version, ?TranslationVersion $original): TranslationState
    {
        if ($version === null) {
            return TranslationState::Missing;
        }
        if ($original !== null && $version->id !== $original->id && $version->title === $original->title) {
            return TranslationState::Untranslated;
        }

        return $version->published ? TranslationState::Online : TranslationState::Draft;
    }
}
