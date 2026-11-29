<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class GetQuoteTest extends QuoteTestCase
{
    public function testAnswersTheSameBodyAsTheCreation(): void
    {
        $this->postQuote(self::workedExample());
        $created = $this->responseJson();
        self::assertIsString($created['id'] ?? null);
        $calls = count($this->upstream->requests);
        $this->clock->modify('+1 year'); // quotes do not expire, and nothing is priced again

        $this->authorizedRequest('GET', '/quotes/' . $created['id']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($created, $this->responseJson());
        self::assertCount($calls, $this->upstream->requests, 'reading a quote calls nobody');
    }

    /** @return iterable<string, array{string}> */
    public static function unknownIds(): iterable
    {
        yield 'well-formed but unknown' => ['q_' . str_repeat('0', 32)];
        yield 'not one of our ids' => ['abc'];
        yield 'cache key characters' => [rawurlencode('q_{a}/b@c')];
        yield 'very long' => [str_repeat('q', 300)];
    }

    #[DataProvider('unknownIds')]
    public function testUnknownQuoteIs404(string $id): void
    {
        $this->authorizedRequest('GET', '/quotes/' . $id);

        $this->assertError(404, 'QUOTE_NOT_FOUND');
    }

    public function testNeedsTheApiKey(): void
    {
        $id = $this->createQuote();

        $this->request('GET', '/quotes/' . $id);

        $this->assertError(401, 'UNAUTHORIZED');
    }
}
