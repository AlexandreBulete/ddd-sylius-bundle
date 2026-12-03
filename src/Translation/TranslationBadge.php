<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Translation;

/**
 * One language of a record in a grid row: its state, and the version to open
 * when there is one.
 */
final readonly class TranslationBadge
{
    public function __construct(
        public string $locale,
        public TranslationState $state,
        public ?string $id,
    ) {}
}
