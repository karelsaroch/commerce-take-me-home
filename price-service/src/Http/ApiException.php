<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * An error the API answers on purpose, with a contract `Error` body. The message is shown to clients
 * (the backoffice displays it), so it must never carry internal or upstream details.
 */
final class ApiException extends RuntimeException implements HttpExceptionInterface
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $errorCode,
        string $message,
        public readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public static function unauthorized(): self
    {
        return new self(401, 'UNAUTHORIZED', 'Missing or invalid bearer token.', ['WWW-Authenticate' => 'Bearer']);
    }

    public static function validationFailed(string $message): self
    {
        return new self(400, 'VALIDATION_FAILED', $message);
    }

    public static function quoteNotFound(): self
    {
        return new self(404, 'QUOTE_NOT_FOUND', 'No quote with this id.');
    }

    public static function requestIdConflict(): self
    {
        return new self(409, 'REQUEST_ID_CONFLICT', 'This X-Request-Id was already used with a different body.');
    }

    public static function unknownProduct(): self
    {
        return new self(422, 'UNKNOWN_PRODUCT', 'No product with this productId.');
    }

    public static function unknownCustomer(): self
    {
        return new self(422, 'UNKNOWN_CUSTOMER', 'No customer with this customerId.');
    }
}
