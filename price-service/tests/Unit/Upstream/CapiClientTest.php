<?php

declare(strict_types=1);

namespace App\Tests\Unit\Upstream;

use App\Pricing\Currency;
use App\Pricing\DiscountKind;
use App\Upstream\CapiClient;
use App\Upstream\UpstreamException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CapiClientTest extends TestCase
{
    private const array PRODUCT = [
        'id' => 'prod_001',
        'name' => 'Starter plan',
        'prices' => ['USD' => 4900, 'EUR' => 4500, 'CZK' => 119000, 'GBP' => 3900],
    ];

    private const array COUPON = [
        'code' => 'MIN500EUR',
        'kind' => 'fixed',
        'value' => 3000,
        'currency' => 'EUR',
        'validFrom' => '2026-01-01T00:00:00Z',
        'validTo' => '2030-12-31T23:59:59Z',
        'productIds' => ['prod_001'],
        'minOrderMinor' => 50000,
    ];

    /** @var list<MockResponse> */
    private array $sent = [];

    public function testFindsAProduct(): void
    {
        $product = $this->client(self::json(self::PRODUCT))->findProduct('prod_001');

        self::assertNotNull($product);
        self::assertSame('prod_001', $product->id);
        self::assertSame(119000, $product->priceIn(Currency::CZK));
        self::assertSame('http://capi.test/api/products/prod_001', $this->sent[0]->getRequestUrl());
    }

    public function testUnknownProductIsNull(): void
    {
        self::assertNull($this->client(self::json(['error' => 'not_found'], 404))->findProduct('nope'));
    }

    public function testInputIsEncodedIntoThePath(): void
    {
        $client = $this->client(self::json(['error' => 'not_found'], 404), self::json(['error' => 'not_found'], 404));
        $client->findProduct('../coupons/X?y=1');
        $client->findCoupon('A/B');

        self::assertSame('http://capi.test/api/products/..%2Fcoupons%2FX%3Fy%3D1', $this->sent[0]->getRequestUrl());
        self::assertSame('http://capi.test/api/coupons/A%2FB', $this->sent[1]->getRequestUrl());
    }

    /** @return iterable<string, array{MockResponse}> */
    public static function failures(): iterable
    {
        yield 'server error' => [self::json(['error' => 'boom'], 500)];
        yield 'wrong api key' => [self::json(['error' => 'unauthorized'], 401)];
        yield 'timeout' => [new MockResponse('', ['error' => 'Idle timeout reached'])];
        yield 'invalid json' => [new MockResponse('{"id":', ['http_code' => 200])];
        yield 'not an object' => [self::json(['prod_001'])];
        yield 'missing price' => [self::json(['id' => 'prod_001', 'prices' => ['USD' => 4900]])];
        $prices = self::PRODUCT['prices'];
        $float = '{"id":"prod_001","prices":{"USD":4900.0,"EUR":4500,"CZK":119000,"GBP":3900}}';
        yield 'price as a float' => [new MockResponse($float, ['http_code' => 200])];
        yield 'price as a string' => [self::json(['id' => 'prod_001', 'prices' => ['USD' => '4900'] + $prices])];
    }

    #[DataProvider('failures')]
    public function testFailuresAndBadDataBecomeUpstreamExceptions(MockResponse $response): void
    {
        $this->expectException(UpstreamException::class);
        $this->client($response)->findProduct('prod_001');
    }

    public function testProductDiscounts(): void
    {
        $client = $this->client(self::json([
            [
                'id' => 'pd_001', 'productId' => 'prod_003', 'kind' => 'percent', 'value' => 30, 'currency' => null,
                'validFrom' => '2026-01-01T00:00:00Z', 'validTo' => '2030-12-31T23:59:59Z',
            ],
            [
                'id' => 'pd_002', 'productId' => 'prod_003', 'kind' => 'fixed', 'value' => 1000, 'currency' => 'EUR',
                'validFrom' => '2025-01-01T00:00:00Z', 'validTo' => '2025-12-31T23:59:59Z',
            ],
            [
                'id' => 'pd_003', 'productId' => 'prod_999', 'kind' => 'percent', 'value' => 99, 'currency' => null,
                'validFrom' => '2026-01-01T00:00:00Z', 'validTo' => '2030-12-31T23:59:59Z',
            ],
        ]));

        $discounts = $client->productDiscounts('prod_003');

        self::assertSame('http://capi.test/api/product-discounts?productId=prod_003', $this->sent[0]->getRequestUrl());
        self::assertCount(2, $discounts, 'a discount of another product is ignored');
        self::assertSame(DiscountKind::Percent, $discounts[0]->discount->kind);
        self::assertSame(30, $discounts[0]->discount->value);
        self::assertSame(DiscountKind::Fixed, $discounts[1]->discount->kind);
        self::assertSame(Currency::EUR, $discounts[1]->discount->currency);
        self::assertEquals(new DateTimeImmutable('2025-12-31T23:59:59Z'), $discounts[1]->validTo);
    }

    public function testUnknownDiscountKindIsBadData(): void
    {
        $client = $this->client(self::json([[
            'id' => 'pd_001', 'productId' => 'prod_003', 'kind' => 'bogo', 'value' => 1, 'currency' => null,
            'validFrom' => '2026-01-01T00:00:00Z', 'validTo' => '2030-12-31T23:59:59Z',
        ]]));

        $this->expectException(UpstreamException::class);
        $client->productDiscounts('prod_003');
    }

    public function testFindsACoupon(): void
    {
        $coupon = $this->client(self::json(self::COUPON))->findCoupon('MIN500EUR');

        self::assertNotNull($coupon);
        self::assertSame('MIN500EUR', $coupon->code);
        self::assertSame(DiscountKind::Fixed, $coupon->discount->kind);
        self::assertSame(3000, $coupon->discount->value);
        self::assertSame(['prod_001'], $coupon->productIds);
        self::assertSame(50000, $coupon->minOrderMinor);
        self::assertSame(Currency::EUR, $coupon->minOrderCurrency);
        self::assertEquals(new DateTimeImmutable('2026-01-01T00:00:00Z'), $coupon->validFrom);
    }

    public function testPercentCouponWithoutMinimumHasNoCurrency(): void
    {
        $percent = ['kind' => 'percent', 'value' => 10, 'currency' => null, 'minOrderMinor' => null] + self::COUPON;
        $coupon = $this->client(self::json($percent))->findCoupon('MIN500EUR');

        self::assertNotNull($coupon);
        self::assertNull($coupon->minOrderCurrency);
    }

    public function testUnknownCouponIsNull(): void
    {
        self::assertNull($this->client(self::json(['error' => 'not_found'], 404))->findCoupon('NOPE'));
    }

    public function testMinimumOrderWithoutCurrencyIsBadData(): void
    {
        $percent = ['kind' => 'percent', 'value' => 10, 'currency' => null] + self::COUPON;

        $this->expectException(UpstreamException::class);
        $this->client(self::json($percent))->findCoupon('MIN500EUR');
    }

    public function testExchangeRates(): void
    {
        $rates = $this->client(self::json([
            'base' => 'USD',
            'rates' => ['EUR' => '0.918400', 'CZK' => '23.157000', 'GBP' => '0.784200'],
        ]))->exchangeRates();

        self::assertSame(1102, $rates->convert(1200, Currency::USD, Currency::EUR));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function badRates(): iterable
    {
        yield 'other base' => [['base' => 'EUR', 'rates' => ['USD' => '1.08', 'CZK' => '25.2', 'GBP' => '0.85']]];
        yield 'rate as a float' => [
            ['base' => 'USD', 'rates' => ['EUR' => 0.9184, 'CZK' => '23.157', 'GBP' => '0.7842']],
        ];
        yield 'missing currency' => [['base' => 'USD', 'rates' => ['EUR' => '0.9184']]];
    }

    /** @param array<string, mixed> $body */
    #[DataProvider('badRates')]
    public function testBadRatesAreBadData(array $body): void
    {
        $this->expectException(UpstreamException::class);
        $this->client(self::json($body))->exchangeRates();
    }

    private function client(MockResponse ...$responses): CapiClient
    {
        $this->sent = array_values($responses);

        return new CapiClient(new MockHttpClient($responses, 'http://capi.test'));
    }

    private static function json(mixed $body, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($body, JSON_THROW_ON_ERROR), ['http_code' => $status]);
    }
}
