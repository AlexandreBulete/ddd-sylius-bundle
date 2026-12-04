<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Grid;

use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Component\Grid\Builder\Field\FieldInterface;

/**
 * A grid column of ContentChecks: their count ("7/9"), colored by the worst
 * of them, the ones to review in its tooltip. The grid's provider fills the
 * resources' `checks` with FindContentChecksQuery, for the whole page at once.
 */
final class ChecksField
{
    public static function create(string $path = 'checks'): FieldInterface
    {
        return TwigField::create('checks', '@DddSylius/admin/grid/field/checks.html.twig')
            ->setPath($path)
            ->setLabel('ddd.checks.column');
    }
}
