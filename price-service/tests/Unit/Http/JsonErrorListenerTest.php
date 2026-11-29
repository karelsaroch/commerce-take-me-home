<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use App\Http\ApiException;
use App\Http\JsonErrorListener;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Throwable;

final class JsonErrorListenerTest extends TestCase
{
    public function testUnexpectedExceptionAnswersGeneric500WithoutDetails(): void
    {
        $response = $this->handle(new RuntimeException('SQLSTATE secret connection string'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(
            ['error' => ['code' => 'INTERNAL_ERROR', 'message' => 'Something went wrong on our side.']],
            json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
        self::assertStringNotContainsString('secret', (string) $response->getContent());
    }

    public function testApiExceptionKeepsItsStatusCodeMessageAndHeaders(): void
    {
        $response = $this->handle(new ApiException(409, 'REQUEST_ID_CONFLICT', 'Already used.', ['X-Test' => '1']));

        self::assertSame(409, $response->getStatusCode());
        self::assertSame('1', $response->headers->get('X-Test'));
        self::assertSame(
            ['error' => ['code' => 'REQUEST_ID_CONFLICT', 'message' => 'Already used.']],
            json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    private function handle(Throwable $exception): Response
    {
        $kernel = self::createStub(HttpKernelInterface::class);
        $event = new ExceptionEvent($kernel, new Request(), HttpKernelInterface::MAIN_REQUEST, $exception);
        (new JsonErrorListener())($event);

        $response = $event->getResponse();
        self::assertNotNull($response);

        return $response;
    }
}
