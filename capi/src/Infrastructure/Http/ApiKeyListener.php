<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 256)]
final readonly class ApiKeyListener
{
    private const array PUBLIC_PATH_PREFIXES = ['/api/health', '/api/doc', '/api/_dev/'];

    public function __construct(
        #[Autowire(env: 'CAPI_API_KEY')]
        private string $apiKey,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/api/') || $this->isPublic($path)) {
            return;
        }

        $authorization = $event->getRequest()->headers->get('Authorization', '');
        if ($this->apiKey !== '' && hash_equals('Bearer ' . $this->apiKey, $authorization)) {
            return;
        }

        $event->setResponse(new JsonResponse(
            ['error' => 'unauthorized', 'message' => 'Missing or invalid bearer token.'],
            401,
            ['WWW-Authenticate' => 'Bearer'],
        ));
    }

    private function isPublic(string $path): bool
    {
        foreach (self::PUBLIC_PATH_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
