<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Tests\Translation;

use AlexandreBulete\DddSyliusBundle\Admin\RefusalMessage;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationStarter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class TranslationStarterTest extends TestCase
{
    #[Test]
    public function it_opens_the_new_version(): void
    {
        $request = $this->request('good');

        $response = $this->starter()->start($request, 'thing_translate', 'thing_update', 'a1', 'en', static fn (): string => 'b2');

        self::assertSame('/things/b2', $response->getTargetUrl());
        self::assertSame(['EN'], $this->flashes($request, 'success'));
    }

    #[Test]
    public function a_refusal_comes_back_to_the_record(): void
    {
        $request = $this->request('good');

        $response = $this->starter()->start($request, 'thing_translate', 'thing_update', 'a1', 'en', static function (): string {
            throw new \DomainException('Already translated.');
        });

        self::assertSame('/things/a1', $response->getTargetUrl());
        self::assertSame(['Already translated.'], $this->flashes($request, 'error'));
    }

    #[Test]
    public function a_bad_token_is_refused_before_anything_starts(): void
    {
        $started = false;

        $this->expectException(AccessDeniedHttpException::class);
        try {
            $this->starter()->start($this->request('forged'), 'thing_translate', 'thing_update', 'a1', 'en', static function () use (&$started): string {
                $started = true;

                return 'b2';
            });
        } finally {
            self::assertFalse($started);
        }
    }

    private function starter(): TranslationStarter
    {
        $csrf = new class implements CsrfTokenManagerInterface {
            public function getToken(string $tokenId): CsrfToken
            {
                return new CsrfToken($tokenId, 'good');
            }

            public function refreshToken(string $tokenId): CsrfToken
            {
                return $this->getToken($tokenId);
            }

            public function removeToken(string $tokenId): ?string
            {
                return null;
            }

            public function isTokenValid(CsrfToken $token): bool
            {
                return $token->getId() === 'thing_translate' && $token->getValue() === 'good';
            }
        };
        $urls = new class implements UrlGeneratorInterface {
            public function setContext(RequestContext $context): void {}

            public function getContext(): RequestContext
            {
                return new RequestContext();
            }

            /** @param array<mixed> $parameters */
            public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
            {
                $id = $parameters['id'] ?? '';

                return '/things/' . (is_string($id) ? $id : '');
            }
        };

        return new TranslationStarter($csrf, $urls, new RefusalMessage());
    }

    private function request(string $token): Request
    {
        $request = Request::create('/things/a1/translate/en', 'POST', [TranslationStarter::TOKEN_FIELD => $token]);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    /**
     * @return array<mixed>
     */
    private function flashes(Request $request, string $type): array
    {
        $session = $request->getSession();
        self::assertInstanceOf(Session::class, $session);

        return $session->getFlashBag()->get($type);
    }
}
