<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\UpstreamMock;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Clock\MockClock;

/**
 * capi and ims as they answer for the worked example of the task: a vip customer, a USD price of 10000,
 * a 10 % product discount and a fixed coupon of 1200 USD.
 */
abstract class QuoteTestCase extends ApiTestCase
{
    protected const string CAPI = 'http://capi.test';
    protected const string IMS = 'http://ims.test';

    protected UpstreamMock $upstream;
    protected MockClock $clock;

    protected function setUp(): void
    {
        parent::setUp();
        $container = static::getContainer();
        $upstream = $container->get(UpstreamMock::class);
        $clock = $container->get(MockClock::class);
        self::assertInstanceOf(UpstreamMock::class, $upstream);
        self::assertInstanceOf(MockClock::class, $clock);
        $this->upstream = $upstream;
        $this->clock = $clock;
        $pool = $container->get('quotes.pool');
        self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
        $pool->clear();

        $this->givenProduct('prod_001', 10000);
        $this->upstream->respond('GET', self::CAPI . '/api/product-discounts?productId=prod_001', [[
            'id' => 'pd_001', 'productId' => 'prod_001', 'kind' => 'percent', 'value' => 10, 'currency' => null,
            'validFrom' => '2026-01-01T00:00:00Z', 'validTo' => '2030-12-31T23:59:59Z',
        ]]);
        $this->upstream->respond('GET', self::CAPI . '/api/exchange-rates', [
            'base' => 'USD',
            'rates' => ['EUR' => '0.918400', 'CZK' => '23.157000', 'GBP' => '0.784200'],
        ]);
        $this->givenCoupon('FIX12USD', ['kind' => 'fixed', 'value' => 1200, 'currency' => 'USD']);
        $this->givenCustomer('cus_001', 'vip');
        $this->givenNotFound(self::CAPI . '/api/products/prod_404');
        $this->givenNotFound(self::CAPI . '/api/coupons/NOPE');
        $this->givenNotFound(self::IMS . '/customers/cus_404');
    }

    protected function givenProduct(string $id, int $usdPrice): void
    {
        $this->upstream->respond('GET', self::CAPI . '/api/products/' . $id, [
            'id' => $id,
            'name' => 'Plan',
            'prices' => ['USD' => $usdPrice, 'EUR' => 9184, 'CZK' => 231570, 'GBP' => 7842],
        ]);
    }

    /** @param array<string, mixed> $fields overrides of a coupon valid in 2026 for any product */
    protected function givenCoupon(string $code, array $fields): void
    {
        $this->upstream->respond('GET', self::CAPI . '/api/coupons/' . $code, $fields + [
            'code' => $code, 'kind' => 'percent', 'value' => 10, 'currency' => null,
            'validFrom' => '2026-01-01T00:00:00Z', 'validTo' => '2026-12-31T23:59:59Z',
            'productIds' => [], 'minOrderMinor' => null,
        ]);
    }

    protected function givenCustomer(string $id, string $segment): void
    {
        $this->upstream->respond('GET', self::IMS . '/customers/' . $id, [
            'id' => $id, 'email' => $id . '@example.org', 'country' => 'CZ', 'segment' => $segment,
            'createdAt' => '2026-01-17T16:55:50Z',
        ]);
    }

    /**
     * The ims batch lookup for these ids, in the order the page asks for them. ims leaves unknown ids out.
     *
     * @param list<string> $ids
     * @param list<string> $unknown
     */
    protected function givenEmails(array $ids, array $unknown = []): void
    {
        $known = array_values(array_diff($ids, $unknown));
        $this->upstream->respond('GET', self::IMS . '/customers?ids=' . rawurlencode(implode(',', $ids)), array_map(
            static fn (string $id) => [
                'id' => $id, 'email' => $id . '@example.org', 'country' => 'CZ', 'segment' => 'regular',
                'createdAt' => '2026-01-17T16:55:50Z',
            ],
            $known,
        ));
    }

    /** Creates a quote of the worked example for this customer and returns its id. */
    protected function createQuote(string $customerId = 'cus_001'): string
    {
        $this->postQuote(['customerId' => $customerId] + self::workedExample());
        self::assertResponseStatusCodeSame(201);
        $id = $this->responseJson()['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }

    protected function givenNotFound(string $url): void
    {
        $body = ['error' => 'not_found', 'message' => 'Not found.'];
        $this->upstream->respond('GET', $url, $body, ['http_code' => 404]);
    }

    protected function givenCapiFails(string $path): void
    {
        $this->upstream->respond('GET', self::CAPI . $path, ['error' => 'db down'], ['http_code' => 500]);
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers extra server headers, e.g. ['HTTP_X_REQUEST_ID' => 'r1']
     */
    protected function postQuote(array $body, array $headers = []): void
    {
        $this->request('POST', '/quotes', $headers + [
            'HTTP_AUTHORIZATION' => 'Bearer ' . self::API_KEY,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($body, JSON_THROW_ON_ERROR));
    }

    /** @return array<string, string> */
    protected static function workedExample(): array
    {
        return ['customerId' => 'cus_001', 'productId' => 'prod_001', 'currency' => 'USD', 'couponCode' => 'FIX12USD'];
    }
}
