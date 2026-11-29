<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class IdempotencyTest extends QuoteTestCase
{
    public function testSameIdAndBodyAnswersTheStoredQuoteAndCallsNobody(): void
    {
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        $first = $this->responseJson();
        $calls = count($this->upstream->requests);
        $this->clock->sleep(60);

        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);

        self::assertResponseStatusCodeSame(201);
        self::assertSame($first, $this->responseJson(), 'same id, same createdAt, same lines');
        self::assertCount($calls, $this->upstream->requests);
    }

    public function testKeyOrderAndWhitespaceDoNotMakeADifferentBody(): void
    {
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        $first = $this->responseJson();

        $reordered = "{ \"couponCode\": \"FIX12USD\",\n \"currency\": \"USD\", \"productId\": \"prod_001\", "
            . '"customerId": "cus_001" }';
        $this->request('POST', '/quotes', [
            'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_KEY,
            'HTTP_X_REQUEST_ID' => 'order-1',
            'CONTENT_TYPE' => 'application/json',
        ], $reordered);

        self::assertResponseStatusCodeSame(201);
        self::assertSame($first['id'], $this->responseJson()['id'] ?? null);
    }

    public function testSameIdWithADifferentBodyIsAConflict(): void
    {
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);

        $this->postQuote(['currency' => 'EUR'] + self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);

        $this->assertError(409, 'REQUEST_ID_CONFLICT');
    }

    public function testWithoutAnIdEveryRequestCreatesAQuote(): void
    {
        $this->postQuote(self::workedExample());
        $first = $this->responseJson()['id'] ?? null;
        $this->postQuote(self::workedExample());

        self::assertNotSame($first, $this->responseJson()['id'] ?? null);
    }

    public function testDifferentIdsCreateDifferentQuotes(): void
    {
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        $first = $this->responseJson()['id'] ?? null;
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-2']);

        self::assertNotSame($first, $this->responseJson()['id'] ?? null);
    }

    public function testAnIdIsRememberedForTwentyFourHours(): void
    {
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        $first = $this->responseJson()['id'] ?? null;

        $this->clock->modify('+23 hours 59 minutes 59 seconds');
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        self::assertSame($first, $this->responseJson()['id'] ?? null);

        $this->clock->modify('+1 second');
        $this->postQuote(['currency' => 'EUR'] + self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        self::assertResponseStatusCodeSame(201, 'after 24 hours the id is free again, even for another body');
        self::assertNotSame($first, $this->responseJson()['id'] ?? null);
    }

    public function testAFailedRequestIsNotStoredSoARetryIsPricedAgain(): void
    {
        $this->givenCapiFails('/api/exchange-rates');
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);
        $this->assertError(502, 'UPSTREAM_UNAVAILABLE');

        $this->upstream->respond('GET', self::CAPI . '/api/exchange-rates', [
            'base' => 'USD',
            'rates' => ['EUR' => '0.918400', 'CZK' => '23.157000', 'GBP' => '0.784200'],
        ]);
        $this->postQuote(self::workedExample(), ['HTTP_X_REQUEST_ID' => 'order-1']);

        self::assertResponseStatusCodeSame(201);
        self::assertSame(8360, $this->responseJson()['totalMinor'] ?? null);
    }
}
