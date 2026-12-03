<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Translation;

use AlexandreBulete\DddSyliusBundle\Admin\RefusalMessage;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What happens behind a button of the translations card (TranslationsType):
 * the token is checked, the version in the asked language is started, then
 * opened. A refusal (the version exists, the site is not written in that
 * language, the address is taken) comes back to the record as a message.
 *
 * A bundle's action only says how to start its own version.
 */
final readonly class TranslationStarter
{
    /** The token the card posts with each button. */
    public const string TOKEN_FIELD = '_translate_token';

    public function __construct(
        private CsrfTokenManagerInterface $csrf,
        private UrlGeneratorInterface $urls,
        private RefusalMessage $refusals,
        private ?TranslatorInterface $translator = null,
    ) {}

    /**
     * @param string           $csrfId    the card's `csrf_id`
     * @param string           $editRoute the card's `edit_route`, taking an `id`
     * @param \Closure(): string $translate starts the version, returns its identifier
     */
    public function start(Request $request, string $csrfId, string $editRoute, string $id, string $locale, \Closure $translate): RedirectResponse
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($csrfId, $request->request->getString(self::TOKEN_FIELD)))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }

        try {
            $translation = $translate();
        } catch (\DomainException $refusal) {
            self::flash($request, 'error', $this->refusals->for($refusal));

            return $this->edit($editRoute, $id);
        }

        $label = strtoupper($locale);
        self::flash($request, 'success', $this->translator?->trans('ddd_sylius.translations.started', ['%locale%' => $label], 'flashes') ?? $label);

        return $this->edit($editRoute, $translation);
    }

    private function edit(string $route, string $id): RedirectResponse
    {
        return new RedirectResponse($this->urls->generate($route, ['id' => $id]), Response::HTTP_SEE_OTHER);
    }

    private static function flash(Request $request, string $type, string $message): void
    {
        $session = $request->hasSession() ? $request->getSession() : null;
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, $message);
        }
    }
}
