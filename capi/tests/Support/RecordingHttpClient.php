<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

final class RecordingHttpClient
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: string}> */
    public static array $requests = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        $headers = [];
        foreach ($options['headers'] ?? [] as $line) {
            [$name, $value] = explode(':', (string) $line, 2);
            $headers[strtolower($name)] = trim($value);
        }

        self::$requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => (string) ($options['body'] ?? '')];

        return new MockResponse('', ['http_code' => 204]);
    }
}
