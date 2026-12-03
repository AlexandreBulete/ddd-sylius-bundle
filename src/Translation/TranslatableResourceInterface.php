<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Translation;

/**
 * An admin resource that has a version per language: what the translations
 * card of its form shows (TranslationsType).
 */
interface TranslatableResourceInterface
{
    /**
     * Null until the record is saved: nothing to translate yet.
     */
    public function translationSubjectId(): ?string;

    /**
     * The original first, then its translations; the one being edited is
     * marked current.
     *
     * @return list<TranslationVersion>
     */
    public function translationVersions(): array;

    /**
     * Enabled languages it has no version in yet, as locale codes.
     *
     * @return list<string>
     */
    public function missingLocales(): array;
}
