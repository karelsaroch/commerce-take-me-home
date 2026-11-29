<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The OpenAPI contract this service implements: docs/price-service-openapi.yaml, unchanged, copied into the
 * image. Behind the API key like every route except /health, as the contract says.
 */
final readonly class OpenApiController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/openapi.yaml')]
        private string $specPath,
    ) {
    }

    #[Route('/openapi.yaml', name: 'openapi', methods: ['GET'])]
    public function __invoke(): Response
    {
        $spec = file_get_contents($this->specPath);
        if ($spec === false) {
            throw new \RuntimeException('The OpenAPI file is missing from the image.');
        }

        return new Response($spec, 200, ['Content-Type' => 'application/yaml']);
    }
}
