<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Admin;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * A back-office action the domain refuses — removing a category posts still
 * use, deleting a published post — is a message for the person who clicked,
 * not an error page.
 *
 * On a write to a Sylius admin route, a \DomainException (anywhere in the
 * chain: a bus may wrap it) becomes an error flash (see RefusalMessage) and a
 * redirect back.
 *
 * Reads (GET) are left alone: redirecting back from a page that failed to
 * render could loop. Anything else than a \DomainException is a bug, and
 * keeps its error page.
 */
final readonly class DomainRefusalListener
{
    private const array WRITES = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(
        private RefusalMessage $messages = new RefusalMessage(),
    ) {}

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!self::isAdminWrite($request)) {
            return;
        }

        $refusal = self::refusalIn($event->getThrowable());
        if ($refusal === null) {
            return;
        }

        $session = $request->hasSession() ? $request->getSession() : null;
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return;
        }

        $session->getFlashBag()->add('error', $this->messages->for($refusal));
        $event->setResponse(new RedirectResponse(self::backTo($request), Response::HTTP_SEE_OTHER));
    }

    private static function isAdminWrite(Request $request): bool
    {
        $sylius = $request->attributes->get('_sylius');

        return is_array($sylius)
            && ($sylius['section'] ?? null) === 'admin'
            && in_array($request->getMethod(), self::WRITES, true);
    }

    private static function refusalIn(\Throwable $throwable): ?\DomainException
    {
        for ($current = $throwable; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof \DomainException) {
                return $current;
            }
        }

        return null;
    }


    /**
     * Where the click came from, on this host; the admin home otherwise.
     */
    private static function backTo(Request $request): string
    {
        $referer = $request->headers->get('referer');
        if (is_string($referer) && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return $referer;
        }

        return $request->getSchemeAndHttpHost() . $request->getBaseUrl() . '/admin/';
    }
}
