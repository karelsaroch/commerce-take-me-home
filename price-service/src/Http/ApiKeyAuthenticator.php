<?php

declare(strict_types=1);

namespace App\Http;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Requires `Authorization: Bearer <PRICE_SERVICE_API_KEY>` on every path except the public ones.
 *
 * Runs before routing (the router listener has priority 32), so an unauthenticated client gets 401
 * for unknown paths as well and cannot probe which routes exist.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 40)]
final readonly class ApiKeyAuthenticator
{
    private const array PUBLIC_PATHS = ['/health'];

    public function __construct(
        #[Autowire(env: 'PRICE_SERVICE_API_KEY')]
        private string $apiKey,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (in_array($request->getPathInfo(), self::PUBLIC_PATHS, true)) {
            return;
        }

        // Fail closed: an empty key would otherwise match an empty token.
        if ($this->apiKey === '') {
            throw new LogicException('PRICE_SERVICE_API_KEY is not configured.');
        }

        $header = $request->headers->get('Authorization', '');
        if (preg_match('/^Bearer +(\S+)$/i', $header, $matches) !== 1 || !hash_equals($this->apiKey, $matches[1])) {
            throw ApiException::unauthorized();
        }
    }
}
