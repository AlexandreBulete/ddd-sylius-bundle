<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Grid;

use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Component\Grid\Builder\Field\FieldInterface;

/**
 * The grid column of a record's other languages: a badge per language, read
 * from a `list<TranslationBadge>` property of the resource, each linking to
 * the edit page of its version.
 */
final class TranslationsField
{
    public static function create(string $editRoute, string $path = 'translations'): FieldInterface
    {
        return TwigField::create('translations', '@DddSylius/admin/grid/field/translations.html.twig')
            ->setPath($path)
            ->setLabel('ddd_sylius.translations.column')
            ->setOption('vars', ['edit_route' => $editRoute]);
    }
}
