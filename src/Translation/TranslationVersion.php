<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Translation;

/**
 * One language version of a record, as the translations card lists it.
 */
final readonly class TranslationVersion
{
    public function __construct(
        public string $id,
        public string $locale,
        public string $title,
        public bool $published,
        public bool $current,
    ) {}
}
