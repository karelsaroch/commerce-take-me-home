<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class OrderListTest extends ApiTestCase
{
    public function testPaginatesAndReportsTotal(): void
    {
        $this->request('GET', '/api/orders?page=2&limit=7');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Total-Count', '200');
        self::assertCount(7, $this->responseJson());
    }

    public function testFiltersByStatus(): void
    {
        $this->request('GET', '/api/orders?status=refunded&limit=50');

        self::assertResponseIsSuccessful();
        $orders = $this->responseJson();
        self::assertSame((string) count($orders), $this->client->getResponse()->headers->get('X-Total-Count'));
        foreach ($orders as $order) {
            self::assertIsArray($order);
            self::assertSame('refunded', $order['status']);
        }
    }

    public function testRejectsLimitAboveFifty(): void
    {
        $this->request('GET', '/api/orders?limit=51');

        self::assertResponseStatusCodeSame(422);
    }
}
