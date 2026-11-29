<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class HealthTest extends ApiTestCase
{
    public function testHealthAnswersOkWithoutAuthentication(): void
    {
        $this->request('GET', '/health');

        self::assertResponseStatusCodeSame(200);
        self::assertSame(['status' => 'ok'], $this->responseJson());
    }
}
