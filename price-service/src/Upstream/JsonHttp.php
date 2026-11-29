<?php

declare(strict_types=1);

namespace App\Upstream;

use JsonException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * GET with a decoded JSON answer. The scoped client carries the base URL, the bearer key and the timeouts.
 * Every failure becomes an UpstreamException that names the service, the path and what went wrong.
 */
final readonly class JsonHttp
{
    public function __construct(
        private HttpClientInterface $client,
        private string $service,
    ) {
    }

    /**
     * @param string                $path  already URL-encoded where it carries input
     * @param array<string, string> $query
     *
     * @return mixed the decoded body, or null when the service answers 404
     */
    public function get(string $path, array $query = []): mixed
    {
        try {
            $response = $this->client->request('GET', $path, ['query' => $query]);
            $status = $response->getStatusCode();
            if ($status === 404) {
                return null;
            }
            if ($status !== 200) {
                throw new UpstreamException(sprintf('%s answered HTTP %d to GET %s.', $this->service, $status, $path));
            }
            $body = $response->getContent();
        } catch (ExceptionInterface $exception) {
            throw new UpstreamException(
                sprintf('%s did not answer GET %s: %s', $this->service, $path, $exception->getMessage()),
                previous: $exception,
            );
        }

        try {
            return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UpstreamException(
                sprintf('%s answered invalid JSON to GET %s.', $this->service, $path),
                previous: $exception,
            );
        }
    }

    /**
     * Runs a mapping of an upstream answer and turns bad data (a wrong type, an unknown enum value, a value
     * the domain rejects) into an UpstreamException.
     *
     * @template T
     *
     * @param callable(): T $map
     *
     * @return T
     */
    public function map(string $what, callable $map): mixed
    {
        try {
            return $map();
        } catch (InvalidPayload | \InvalidArgumentException | \ValueError $exception) {
            throw new UpstreamException(
                sprintf('%s answered an invalid %s: %s', $this->service, $what, $exception->getMessage()),
                previous: $exception,
            );
        }
    }
}
