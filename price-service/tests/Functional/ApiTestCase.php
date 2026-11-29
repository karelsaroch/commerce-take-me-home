<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected const string API_KEY = 'test-api-key';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // One kernel for the whole test: the quote store, the clock and the upstream mock keep their state.
        $this->client->disableReboot();
    }

    /** @param array<string, string> $headers e.g. ['HTTP_AUTHORIZATION' => 'Bearer x'] */
    protected function request(string $method, string $uri, array $headers = [], ?string $body = null): void
    {
        $this->client->request($method, $uri, server: $headers, content: $body);
    }

    protected function authorizedRequest(string $method, string $uri, ?string $body = null): void
    {
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer ' . self::API_KEY, 'CONTENT_TYPE' => 'application/json'];
        $this->request($method, $uri, $headers, $body);
    }

    /** @return array<mixed> */
    protected function responseJson(): array
    {
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    protected function assertError(int $status, string $code): void
    {
        self::assertResponseStatusCodeSame($status);
        $error = $this->responseJson()['error'] ?? null;
        self::assertIsArray($error);
        self::assertSame($code, $error['code'] ?? null);
        self::assertIsString($error['message'] ?? null);
    }
}
