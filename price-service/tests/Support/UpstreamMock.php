<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Stands in for capi and ims in the test environment (framework.http_client.mock_response_factory), so the
 * real scoped clients, with their base URLs, keys and timeouts, run against canned answers.
 * A request nobody prepared answers 500, so a missing fixture fails loudly as a 502.
 */
final class UpstreamMock
{
    /** @var array<string, array{string, array<string, mixed>}> "GET http://capi.test/api/..." => [body, info] */
    private array $responses = [];

    /** @var list<array{method: string, url: string, options: array<mixed>}> */
    public array $requests = [];

    /** @param array<string, mixed> $info e.g. ['http_code' => 404] */
    public function respond(string $method, string $url, mixed $body, array $info = []): void
    {
        $encoded = is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR);
        $this->responses[$method . ' ' . $url] = [$encoded, $info];
    }

    /** @param array<mixed> $options */
    public function __invoke(string $method, string $url, array $options): ResponseInterface
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'options' => $options];
        [$body, $info] = $this->responses[$method . ' ' . $url] ?? ['{"error":"not_mocked"}', ['http_code' => 500]];

        return new MockResponse($body, $info);
    }
}
