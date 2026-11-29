<?php

declare(strict_types=1);

namespace App\Http;

use App\Upstream\UpstreamException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Turns every exception into the contract `Error` body: `{"error": {"code", "message"}}`.
 *
 * Runs after Symfony's own listener has logged the exception (priority 0) and before it would render
 * an HTML error page (-128). Unexpected exceptions answer a generic 500 without any detail.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
final class JsonErrorListener
{
    private const array HTTP_CODES = [
        400 => ['VALIDATION_FAILED', 'The request is not valid.'],
        404 => ['NOT_FOUND', 'No such resource.'],
        405 => ['METHOD_NOT_ALLOWED', 'This method is not allowed here.'],
        406 => ['NOT_ACCEPTABLE', 'Only application/json is served.'],
        415 => ['UNSUPPORTED_MEDIA_TYPE', 'The request body must be application/json.'],
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof ApiException) {
            $event->setResponse(self::response(
                $exception->statusCode,
                $exception->errorCode,
                $exception->getMessage(),
                $exception->headers,
            ));

            return;
        }

        if ($exception instanceof UpstreamException) {
            $message = 'A service we depend on failed. Try again.';
            $event->setResponse(self::response(502, 'UPSTREAM_UNAVAILABLE', $message));

            return;
        }

        if ($exception instanceof HttpExceptionInterface && isset(self::HTTP_CODES[$exception->getStatusCode()])) {
            [$code, $message] = self::HTTP_CODES[$exception->getStatusCode()];
            // Keeps headers such as Allow on a 405.
            $event->setResponse(self::response($exception->getStatusCode(), $code, $message, $exception->getHeaders()));

            return;
        }

        $event->setResponse(self::response(500, 'INTERNAL_ERROR', 'Something went wrong on our side.'));
    }

    /** @param array<mixed> $headers HttpExceptionInterface::getHeaders() is untyped */
    private static function response(int $status, string $code, string $message, array $headers = []): JsonResponse
    {
        return new JsonResponse(['error' => ['code' => $code, 'message' => $message]], $status, $headers);
    }
}
