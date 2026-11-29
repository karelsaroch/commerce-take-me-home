<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class OpenApiTest extends ApiTestCase
{
    public function testServesTheContract(): void
    {
        $this->authorizedRequest('GET', '/openapi.yaml');

        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame('Content-Type', 'application/yaml');
        $spec = (string) $this->client->getResponse()->getContent();
        self::assertStringStartsWith('openapi: 3.1.0', $spec);
        self::assertStringContainsString('title: Commerce Price Service', $spec);
    }

    public function testNeedsTheApiKey(): void
    {
        $this->request('GET', '/openapi.yaml');

        $this->assertError(401, 'UNAUTHORIZED');
    }
}
