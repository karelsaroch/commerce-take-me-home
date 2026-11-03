<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Closure;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Stands in for every outgoing HTTP call in the test env (framework.http_client.mock_response_factory). Records each
 * request and answers with `$respond`, or with a fixed price-service quote when no test set one.
 */
final class RecordingHttpClient
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: string}> */
    public static array $requests = [];

    /** @var (Closure(string, string, array<string, mixed>): MockResponse)|null */
    public static ?Closure $respond = null;

    public const array QUOTE = [
        'id' => 'q_test_0001',
        'customerId' => 'cus_007',
        'productId' => 'prod_003',
        'currency' => 'EUR',
        'createdAt' => '2026-11-03T10:00:00Z',
        'lines' => [
            ['type' => 'base', 'label' => 'Base price', 'amountMinor' => 18499, 'applied' => true],
            ['type' => 'discount', 'kind' => 'product_discount', 'label' => 'Product discount 10.00 EUR', 'amountMinor' => -1000, 'applied' => true],
        ],
        'totalMinor' => 17499,
    ];

    public static function reset(): void
    {
        self::$requests = [];
        self::$respond = null;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        $headers = [];
        $headerLines = $options['headers'] ?? [];
        foreach (is_array($headerLines) ? $headerLines : [] as $line) {
            if (!is_string($line) || !str_contains($line, ':')) {
                continue;
            }
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower($name)] = trim($value);
        }

        $body = $options['body'] ?? '';
        self::$requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => is_string($body) ? $body : ''];

        if (self::$respond !== null) {
            return (self::$respond)($method, $url, $options);
        }

        return new MockResponse(json_encode(self::QUOTE, JSON_THROW_ON_ERROR), ['http_code' => 201, 'response_headers' => ['Content-Type' => 'application/json']]);
    }
}
