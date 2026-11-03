<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        if (!$exception instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse(['error' => 'internal_error', 'message' => 'Internal server error.'], 500));

            return;
        }

        $statusCode = $exception->getStatusCode();
        $message = $exception->getMessage();
        if ($message === '') {
            $message = Response::$statusTexts[$statusCode] ?? 'Error';
        }
        $body = ['error' => $this->errorCode($exception, $statusCode), 'message' => $message];

        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $body['error'] = 'validation_failed';
            $body['message'] = 'The request is invalid.';
            $body['violations'] = array_map(
                static fn (ConstraintViolationInterface $violation): array => [
                    'field' => $violation->getPropertyPath(),
                    'message' => (string) $violation->getMessage(),
                ],
                iterator_to_array($previous->getViolations(), false),
            );
        }

        $event->setResponse(new JsonResponse($body, $statusCode, $exception->getHeaders()));
    }

    private function errorCode(HttpExceptionInterface $exception, int $statusCode): string
    {
        if ($exception instanceof ApiException) {
            return $exception->errorCode;
        }

        return match ($statusCode) {
            400 => 'bad_request',
            401 => 'unauthorized',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            409 => 'conflict',
            415 => 'unsupported_media_type',
            422 => 'unprocessable_entity',
            default => 'http_error',
        };
    }
}
