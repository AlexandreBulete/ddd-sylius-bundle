<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Translation;

/**
 * Where a record stands in one language, as a grid badge shows it.
 */
enum TranslationState: string
{
    /** Exists and is online. */
    case Online = 'online';
    /** Exists, offline. */
    case Draft = 'draft';
    /** Exists but still carries the original's title: copied, not rewritten. */
    case Untranslated = 'untranslated';
    /** No version in that language. */
    case Missing = 'missing';
}
