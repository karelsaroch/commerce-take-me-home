<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class AuthenticationTest extends ApiTestCase
{
    /** @return iterable<string, array{array<string, string>}> */
    public static function rejectedHeaders(): iterable
    {
        yield 'no header' => [[]];
        yield 'wrong key' => [['HTTP_AUTHORIZATION' => 'Bearer wrong-key']];
        yield 'key as a prefix' => [['HTTP_AUTHORIZATION' => 'Bearer test-api-key-and-more']];
        yield 'empty token' => [['HTTP_AUTHORIZATION' => 'Bearer ']];
        yield 'other scheme' => [['HTTP_AUTHORIZATION' => 'Basic ' . base64_encode('test-api-key:')]];
        yield 'bare key' => [['HTTP_AUTHORIZATION' => 'test-api-key']];
    }

    /** @param array<string, string> $headers */
    #[DataProvider('rejectedHeaders')]
    public function testRejectsRequestWithoutTheRightBearerToken(array $headers): void
    {
        $this->request('GET', '/quotes', $headers);

        $this->assertError(401, 'UNAUTHORIZED');
        self::assertResponseHeaderSame('WWW-Authenticate', 'Bearer');
    }

    public function testUnknownPathAnswers401WithoutAToken(): void
    {
        $this->request('GET', '/does-not-exist');

        $this->assertError(401, 'UNAUTHORIZED');
    }

    public function testRightTokenPassesAuthentication(): void
    {
        $this->authorizedRequest('GET', '/does-not-exist');

        // Past authentication, the router answers.
        $this->assertError(404, 'NOT_FOUND');
    }

    public function testSchemeIsCaseInsensitive(): void
    {
        $this->request('GET', '/does-not-exist', ['HTTP_AUTHORIZATION' => 'bearer ' . self::API_KEY]);

        $this->assertError(404, 'NOT_FOUND');
    }
}
