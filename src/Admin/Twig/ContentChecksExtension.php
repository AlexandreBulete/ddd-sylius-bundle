<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Admin\Twig;

use AlexandreBulete\DddFoundation\Application\Check\ContentChecks;
use AlexandreBulete\DddFoundation\Application\Check\FindContentChecksQuery;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSyliusBundle\Admin\Check\CheckedResourceInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `admin_content_checks(resource)`: the checks of the content being edited,
 * null for a resource without checks or not saved yet.
 */
final class ContentChecksExtension extends AbstractExtension
{
    public function __construct(
        private readonly QueryBusInterface $queryBus,
    ) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('admin_content_checks', $this->checks(...))];
    }

    public function checks(mixed $resource): ?ContentChecks
    {
        if (!$resource instanceof CheckedResourceInterface || $resource->checkId() === null) {
            return null;
        }
        $id = $resource->checkId();
        /** @var array<string, ContentChecks> $checks */
        $checks = $this->queryBus->ask(new FindContentChecksQuery($resource->checkKind(), [$id]));

        return $checks[$id] ?? null;
    }
}
