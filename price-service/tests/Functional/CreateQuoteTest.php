<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class CreateQuoteTest extends QuoteTestCase
{
    public function testWorkedExampleFromTheTask(): void
    {
        $this->postQuote(self::workedExample());

        self::assertResponseStatusCodeSame(201);
        $quote = $this->responseJson();
        self::assertIsString($quote['id'] ?? null);
        self::assertMatchesRegularExpression('/^q_[0-9a-f]{32}$/', $quote['id']);
        unset($quote['id']);
        self::assertSame([
            'customerId' => 'cus_001',
            'productId' => 'prod_001',
            'currency' => 'USD',
            'createdAt' => '2026-11-15T10:00:00Z',
            'lines' => [
                ['type' => 'base', 'label' => 'Base price', 'amountMinor' => 10000, 'applied' => true],
                [
                    'type' => 'discount', 'kind' => 'product_discount', 'label' => 'Product discount 10 %',
                    'amountMinor' => -1000, 'applied' => false,
                ],
                [
                    'type' => 'discount', 'kind' => 'coupon', 'code' => 'FIX12USD',
                    'label' => 'Coupon FIX12USD (12.00 USD)', 'amountMinor' => -1200, 'applied' => true,
                ],
                [
                    'type' => 'discount', 'kind' => 'segment', 'label' => 'VIP 5 %',
                    'amountMinor' => -440, 'applied' => true,
                ],
            ],
            'totalMinor' => 8360,
        ], $quote);
    }

    public function testUnknownCouponIsReportedAndPricedWithoutIt(): void
    {
        $this->postQuote(['couponCode' => 'NOPE'] + self::workedExample());

        self::assertResponseStatusCodeSame(201);
        $quote = $this->responseJson();
        self::assertSame(['code' => 'NOPE', 'reason' => 'UNKNOWN'], $quote['couponRejection'] ?? null);
        self::assertSame(['base', 'product_discount', 'segment'], self::lineKinds($quote));
        self::assertSame(8550, $quote['totalMinor']); // 10000 - 1000, then 5 % of 9000
    }

    public function testCouponIsCheckedAgainstTheQuoteTime(): void
    {
        $this->clock->modify('2027-01-01 00:00:00'); // the coupon ran until the end of 2026

        $this->postQuote(self::workedExample());

        $rejection = $this->responseJson()['couponRejection'] ?? null;
        self::assertSame(['code' => 'FIX12USD', 'reason' => 'EXPIRED'], $rejection);
    }

    public function testValidityIsCheckedAgainstCreatedAtAsWritten(): void
    {
        // Half a second after the coupon's inclusive end. createdAt says 23:59:59Z, so the coupon applies.
        $this->clock->modify('2026-12-31 23:59:59.500000');

        $this->postQuote(self::workedExample());

        $quote = $this->responseJson();
        self::assertSame('2026-12-31T23:59:59Z', $quote['createdAt'] ?? null);
        self::assertArrayNotHasKey('couponRejection', $quote);
        self::assertSame(['base', 'product_discount', 'coupon', 'segment'], self::lineKinds($quote));
    }

    public function testUnknownProduct(): void
    {
        $this->postQuote(['productId' => 'prod_404'] + self::workedExample());

        $this->assertError(422, 'UNKNOWN_PRODUCT');
    }

    public function testUnknownCustomer(): void
    {
        $this->postQuote(['customerId' => 'cus_404'] + self::workedExample());

        $this->assertError(422, 'UNKNOWN_CUSTOMER');
    }

    public function testUpstreamFailureIs502WithoutDetails(): void
    {
        $this->givenCapiFails('/api/exchange-rates');

        $this->postQuote(self::workedExample());

        $this->assertError(502, 'UPSTREAM_UNAVAILABLE');
        self::assertStringNotContainsString('capi', (string) $this->client->getResponse()->getContent());
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function invalidRequests(): iterable
    {
        $valid = json_encode(self::workedExample(), JSON_THROW_ON_ERROR);
        $with = static fn (array $change): string => json_encode($change + self::workedExample(), JSON_THROW_ON_ERROR);
        $without = static function (string $field): string {
            $body = self::workedExample();
            unset($body[$field]);

            return json_encode($body, JSON_THROW_ON_ERROR);
        };

        yield 'not json' => ['{"customerId":', []];
        yield 'a list' => ['[]', []];
        yield 'a string' => ['"quote"', []];
        yield 'empty object' => ['{}', []];
        yield 'missing customerId' => [$without('customerId'), []];
        yield 'missing productId' => [$without('productId'), []];
        yield 'missing currency' => [$without('currency'), []];
        yield 'unknown field' => [$with(['discount' => 100]), []];
        yield 'unknown currency' => [$with(['currency' => 'JPY']), []];
        yield 'lowercase currency' => [$with(['currency' => 'usd']), []];
        yield 'empty customerId' => [$with(['customerId' => '']), []];
        yield 'productId over 64 characters' => [$with(['productId' => str_repeat('p', 65)]), []];
        yield 'couponCode null' => [$with(['couponCode' => null]), []];
        yield 'couponCode a number' => [$with(['couponCode' => 10]), []];
        yield 'empty X-Request-Id' => [$valid, ['HTTP_X_REQUEST_ID' => '']];
        yield 'X-Request-Id over 128 characters' => [$valid, ['HTTP_X_REQUEST_ID' => str_repeat('r', 129)]];
    }

    /** @param array<string, string> $headers */
    #[DataProvider('invalidRequests')]
    public function testInvalidRequestIs400(string $body, array $headers): void
    {
        $this->request('POST', '/quotes', $headers + [
            'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_KEY,
            'CONTENT_TYPE' => 'application/json',
        ], $body);

        $this->assertError(400, 'VALIDATION_FAILED');
        self::assertSame([], $this->upstream->requests, 'an invalid request calls nobody');
    }

    public function testCouponCodeIsOptional(): void
    {
        $body = self::workedExample();
        unset($body['couponCode']);
        $this->postQuote($body);

        self::assertResponseStatusCodeSame(201);
        self::assertArrayNotHasKey('couponRejection', $this->responseJson());
    }

    public function testNeedsTheApiKey(): void
    {
        $this->request('POST', '/quotes', ['CONTENT_TYPE' => 'application/json'], '{}');

        $this->assertError(401, 'UNAUTHORIZED');
    }

    /**
     * @param array<mixed> $quote
     *
     * @return list<string>
     */
    private static function lineKinds(array $quote): array
    {
        $lines = $quote['lines'] ?? null;
        self::assertIsArray($lines);

        return array_values(array_map(static function (mixed $line): string {
            self::assertIsArray($line);
            $kind = $line['kind'] ?? $line['type'] ?? null;
            self::assertIsString($kind);

            return $kind;
        }, $lines));
    }
}
