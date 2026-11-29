<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use App\Http\ApiKeyAuthenticator;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiKeyAuthenticatorTest extends TestCase
{
    public function testEmptyConfiguredKeyFailsClosed(): void
    {
        $request = Request::create('/quotes', server: ['HTTP_AUTHORIZATION' => 'Bearer ']);
        $kernel = self::createStub(HttpKernelInterface::class);
        $event = new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST);

        $this->expectException(LogicException::class);
        (new ApiKeyAuthenticator(''))($event);
    }
}
