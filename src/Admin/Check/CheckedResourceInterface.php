<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Admin\Check;

/**
 * A back-office resource whose content has checks (FindContentChecksQuery):
 * its edition screen shows them in a card, its list in a column
 * ({@see \AlexandreBulete\DddSyliusBundle\Grid\ChecksField}).
 */
interface CheckedResourceInterface
{
    /**
     * The kind the checkers know the content by (`blog.post`).
     */
    public function checkKind(): string;

    /**
     * The content's id; null while it is being created.
     */
    public function checkId(): ?string;
}
