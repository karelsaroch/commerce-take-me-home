<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class ErrorResponseTest extends ApiTestCase
{
    public function testUnknownRouteAnswersTheErrorBody(): void
    {
        $this->authorizedRequest('GET', '/does-not-exist');

        $this->assertError(404, 'NOT_FOUND');
    }

    public function testWrongMethodAnswersTheErrorBodyAndKeepsAllow(): void
    {
        $this->request('POST', '/health');

        $this->assertError(405, 'METHOD_NOT_ALLOWED');
        self::assertResponseHeaderSame('Allow', 'GET');
    }
}
