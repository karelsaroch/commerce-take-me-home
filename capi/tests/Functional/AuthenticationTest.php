<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class AuthenticationTest extends ApiTestCase
{
    public function testMissingTokenIsRejected(): void
    {
        $this->request('GET', '/api/orders', authenticated: false);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('unauthorized', $this->responseJson()['error']);
        self::assertResponseHeaderSame('WWW-Authenticate', 'Bearer');
    }

    public function testWrongTokenIsRejected(): void
    {
        $this->request('GET', '/api/exchange-rates', ['Authorization' => 'Bearer not-the-key'], authenticated: false);

        self::assertResponseStatusCodeSame(401);
    }

    public function testValidTokenIsAccepted(): void
    {
        $this->request('GET', '/api/exchange-rates');

        self::assertResponseIsSuccessful();
        self::assertSame('USD', $this->responseJson()['base']);
    }

    public function testHealthNeedsNoToken(): void
    {
        $this->request('GET', '/api/health', authenticated: false);

        self::assertResponseIsSuccessful();
    }
}
