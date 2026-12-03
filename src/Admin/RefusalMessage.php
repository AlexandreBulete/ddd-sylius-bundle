<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The words for a refusal of the domain, shown to the person who clicked:
 * the translation of `domain_refusal.<snake_case class name>` in the
 * `flashes` domain, with the exception's public properties as `%name%`
 * parameters; the exception message when no translation exists.
 */
final readonly class RefusalMessage
{
    public function __construct(
        private ?TranslatorInterface $translator = null,
    ) {}

    public function for(\DomainException $refusal): string
    {
        if ($this->translator === null) {
            return $refusal->getMessage();
        }

        $short = (new \ReflectionClass($refusal))->getShortName();
        $id = 'domain_refusal.' . strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $short));

        $parameters = [];
        foreach (get_object_vars($refusal) as $name => $value) {
            if (is_scalar($value) || $value instanceof \Stringable) {
                $parameters["%{$name}%"] = (string) $value;
            } elseif ($value instanceof \BackedEnum) {
                $parameters["%{$name}%"] = (string) $value->value;
            } elseif (is_object($value) && method_exists($value, 'value') && is_scalar($scalar = $value->value())) {
                $parameters["%{$name}%"] = (string) $scalar;
            }
        }

        $translated = $this->translator->trans($id, $parameters, 'flashes');

        return $translated === $id ? $refusal->getMessage() : $translated;
    }
}
