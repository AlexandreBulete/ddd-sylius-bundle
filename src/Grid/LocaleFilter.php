<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Grid;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use Sylius\Bundle\GridBundle\Builder\Filter\SelectFilter;
use Sylius\Component\Grid\Builder\Filter\FilterInterface;

/**
 * The language filter of a grid of records with a version per language. A
 * grid lists the default language until asked otherwise: the originals, each
 * with its translation badges, rather than every version mixed together.
 */
final class LocaleFilter
{
    public const string NAME = 'locale';
    public const string ALL = 'all';

    /**
     * The default language first (as LocalesInterface lists them) and no
     * blank choice, so that the select shows what an unfiltered grid lists.
     */
    public static function create(LocalesInterface $locales, string $label): FilterInterface
    {
        $choices = [];
        foreach ($locales->enabled() as $locale) {
            $choices[strtoupper(str_replace('_', '-', $locale->value()))] = $locale->value();
        }
        $choices['ddd_sylius.translations.all_languages'] = self::ALL;

        return SelectFilter::create(self::NAME, $choices)
            ->setLabel($label)
            ->addFormOption('placeholder', false)
            ->addFormOption('choice_translation_domain', 'messages');
    }

    /**
     * The grid criteria with the language resolved: the default one when
     * none is asked, no restriction for "all", left as is on a single-language
     * site.
     *
     * @param array<string, mixed> $criteria
     *
     * @return array<string, mixed>
     */
    public static function criteria(array $criteria, LocalesInterface $locales): array
    {
        if (!$locales->isMultilingual()) {
            unset($criteria[self::NAME]);

            return $criteria;
        }

        $asked = $criteria[self::NAME] ?? null;
        if ($asked === self::ALL) {
            unset($criteria[self::NAME]);
        } elseif (!is_string($asked) || $asked === '') {
            $criteria[self::NAME] = $locales->default()->value();
        }

        return $criteria;
    }
}
