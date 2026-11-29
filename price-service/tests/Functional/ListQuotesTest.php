<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Cache\CacheItemPoolInterface;

final class ListQuotesTest extends QuoteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->givenCustomer('cus_002', 'regular');
        $this->givenCustomer('cus_003', 'regular');
    }

    public function testEmptyList(): void
    {
        $this->authorizedRequest('GET', '/quotes');

        self::assertResponseStatusCodeSame(200);
        self::assertSame(['items' => [], 'total' => 0, 'page' => 1, 'limit' => 20], $this->responseJson());
        self::assertSame([], $this->upstream->requests, 'no quotes, no ims call');
    }

    public function testNewestFirstWithTheCustomerEmail(): void
    {
        $first = $this->createAt('cus_001', '2026-11-15T10:00:00Z');
        $second = $this->createAt('cus_002', '2026-11-15T11:00:00Z');
        $third = $this->createAt('cus_001', '2026-11-15T12:00:00Z');
        $this->givenEmails(['cus_001', 'cus_002']);
        $before = count($this->upstream->requests);

        $this->authorizedRequest('GET', '/quotes');

        $page = $this->responseJson();
        self::assertSame([$third, $second, $first], self::ids($page));
        self::assertSame(3, $page['total']);
        $items = $page['items'];
        self::assertIsArray($items);
        self::assertIsArray($items[0]);
        self::assertSame('cus_001@example.org', $items[0]['customerEmail']);
        self::assertSame(8360, $items[0]['totalMinor'], 'each item is a whole quote');
        self::assertIsArray($items[1]);
        self::assertSame('cus_002@example.org', $items[1]['customerEmail']);
        self::assertCount($before + 1, $this->upstream->requests, 'one batched ims call per page');
    }

    public function testQuotesOfTheSameInstantNewestStoredFirst(): void
    {
        $first = $this->createQuote();
        $second = $this->createQuote();
        $this->givenEmails(['cus_001']);

        $this->authorizedRequest('GET', '/quotes');

        self::assertSame([$second, $first], self::ids($this->responseJson()));
    }

    public function testCustomerImsNoLongerKnowsHasANullEmail(): void
    {
        $this->createQuote('cus_002');
        $this->givenEmails(['cus_002'], unknown: ['cus_002']);

        $this->authorizedRequest('GET', '/quotes');

        $items = $this->responseJson()['items'] ?? null;
        self::assertIsArray($items);
        self::assertIsArray($items[0]);
        self::assertArrayHasKey('customerEmail', $items[0]);
        self::assertNull($items[0]['customerEmail']);
    }

    public function testFilterByCustomer(): void
    {
        $ofOne = $this->createAt('cus_001', '2026-11-15T10:00:00Z');
        $this->createAt('cus_002', '2026-11-15T11:00:00Z');
        $this->givenEmails(['cus_001']);

        $this->authorizedRequest('GET', '/quotes?customerId=cus_001');

        $page = $this->responseJson();
        self::assertSame([$ofOne], self::ids($page));
        self::assertSame(1, $page['total']);
    }

    public function testAQuoteLostFromTheStoreIsLeftOutInsteadOfFailingTheList(): void
    {
        $kept = $this->createAt('cus_001', '2026-11-15T10:00:00Z');
        $lost = $this->createAt('cus_002', '2026-11-15T11:00:00Z');
        $pool = static::getContainer()->get('quotes.pool');
        self::assertInstanceOf(CacheItemPoolInterface::class, $pool);
        $pool->deleteItem('quote_' . $lost);
        $this->givenEmails(['cus_001']);

        $this->authorizedRequest('GET', '/quotes');

        self::assertResponseStatusCodeSame(200);
        $page = $this->responseJson();
        self::assertSame([$kept], self::ids($page));
        self::assertSame(2, $page['total'], 'the index still counts it');
    }

    public function testPages(): void
    {
        $a = $this->createAt('cus_001', '2026-11-15T10:00:00Z');
        $b = $this->createAt('cus_002', '2026-11-15T11:00:00Z');
        $c = $this->createAt('cus_003', '2026-11-15T12:00:00Z');
        $this->givenEmails(['cus_003', 'cus_002']);
        $this->givenEmails(['cus_001']);

        $this->authorizedRequest('GET', '/quotes?limit=2');
        self::assertSame([$c, $b], self::ids($this->responseJson()));

        $this->authorizedRequest('GET', '/quotes?limit=2&page=2');
        $page = $this->responseJson();
        self::assertSame([$a], self::ids($page));
        self::assertSame(['total' => 3, 'page' => 2, 'limit' => 2], array_diff_key($page, ['items' => true]));

        $this->authorizedRequest('GET', '/quotes?limit=2&page=3');
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['items' => [], 'total' => 3, 'page' => 3, 'limit' => 2], $this->responseJson());
    }

    public function testLimitOfFiftyIsAllowed(): void
    {
        $this->authorizedRequest('GET', '/quotes?limit=50');

        self::assertResponseStatusCodeSame(200);
        self::assertSame(50, $this->responseJson()['limit'] ?? null);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidQueries(): iterable
    {
        yield 'limit above 50' => ['limit=51'];
        yield 'limit 0' => ['limit=0'];
        yield 'negative limit' => ['limit=-1'];
        yield 'limit not a number' => ['limit=ten'];
        yield 'limit with decimals' => ['limit=2.0'];
        yield 'empty limit' => ['limit='];
        yield 'page 0' => ['page=0'];
        yield 'page with a plus' => ['page=%2B1'];
        yield 'page as an array' => ['page[]=1'];
        yield 'empty customerId' => ['customerId='];
        yield 'customerId over 64 characters' => ['customerId=' . str_repeat('c', 65)];
    }

    #[DataProvider('invalidQueries')]
    public function testInvalidQueryIs400(string $query): void
    {
        $this->authorizedRequest('GET', '/quotes?' . $query);

        $this->assertError(400, 'VALIDATION_FAILED');
    }

    public function testImsDownIs502(): void
    {
        $this->createQuote();
        // No batch prepared: the upstream mock answers 500.

        $this->authorizedRequest('GET', '/quotes');

        $this->assertError(502, 'UPSTREAM_UNAVAILABLE');
    }

    public function testNeedsTheApiKey(): void
    {
        $this->request('GET', '/quotes');

        $this->assertError(401, 'UNAUTHORIZED');
    }

    private function createAt(string $customerId, string $at): string
    {
        $this->clock->modify($at);

        return $this->createQuote($customerId);
    }

    /**
     * @param array<mixed> $page
     *
     * @return list<string>
     */
    private static function ids(array $page): array
    {
        $items = $page['items'] ?? null;
        self::assertIsArray($items);

        return array_values(array_map(static function (mixed $item): string {
            self::assertIsArray($item);
            self::assertIsString($item['id'] ?? null);

            return $item['id'];
        }, $items));
    }
}
