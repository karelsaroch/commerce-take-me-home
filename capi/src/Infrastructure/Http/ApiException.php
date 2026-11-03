<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class ApiException extends HttpException
{
    public function __construct(int $statusCode, public readonly string $errorCode, string $message)
    {
        parent::__construct($statusCode, $message);
    }

    public static function notFound(string $what, string $id): self
    {
        return new self(404, 'not_found', sprintf('%s "%s" not found.', $what, $id));
    }

    public static function badRequest(string $errorCode, string $message): self
    {
        return new self(400, $errorCode, $message);
    }

    public static function conflict(string $errorCode, string $message): self
    {
        return new self(409, $errorCode, $message);
    }

    public static function unprocessable(string $errorCode, string $message): self
    {
        return new self(422, $errorCode, $message);
    }
}
