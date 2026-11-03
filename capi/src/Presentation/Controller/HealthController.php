<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use Doctrine\DBAL\Connection;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

final readonly class HealthController
{
    public function __construct(private Connection $connection)
    {
    }

    #[Route('/api/health', name: 'health', methods: ['GET'])]
    #[OA\Get(summary: 'Liveness and database check', security: [], tags: ['Health'])]
    #[OA\Response(response: 200, description: 'Healthy', content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'string', example: 'ok')]))]
    #[OA\Response(response: 503, description: 'Database unreachable')]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (Throwable) {
            return new JsonResponse(['status' => 'database_unavailable'], 503);
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
