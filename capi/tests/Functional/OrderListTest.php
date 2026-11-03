<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class OrderListTest extends ApiTestCase
{
    public function testPaginatesAndReportsTotal(): void
    {
        $this->request('GET', '/api/orders?page=2&limit=7');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Total-Count', '150');
        self::assertCount(7, $this->responseJson());
    }

    public function testFiltersByStatusAndCustomer(): void
    {
        $this->request('GET', '/api/orders?status=cancelled&limit=50');

        self::assertResponseIsSuccessful();
        $orders = $this->responseJson();
        self::assertNotEmpty($orders);
        self::assertSame((string) count($orders), $this->client->getResponse()->headers->get('X-Total-Count'));
        foreach ($orders as $order) {
            self::assertIsArray($order);
            self::assertSame('cancelled', $order['status']);
        }

        $this->request('GET', '/api/orders?customerId=cus_001&limit=50');
        self::assertResponseIsSuccessful();
        $orders = $this->responseJson();
        self::assertNotEmpty($orders);
        foreach ($orders as $order) {
            self::assertIsArray($order);
            self::assertSame('cus_001', $order['customerId']);
        }
    }

    public function testHistoricalOrdersHaveNoQuoteButCarryLines(): void
    {
        $this->request('GET', '/api/orders?limit=50');

        self::assertResponseIsSuccessful();
        foreach ($this->responseJson() as $order) {
            self::assertIsArray($order);
            self::assertNull($order['quoteId']);
            self::assertIsArray($order['lines']);
            self::assertNotEmpty($order['lines']);
            self::assertIsArray($order['lines'][0]);
            self::assertSame('base', $order['lines'][0]['type']);
            $sum = 0;
            foreach ($order['lines'] as $line) {
                self::assertIsArray($line);
                if ($line['applied'] === true) {
                    self::assertIsInt($line['amountMinor']);
                    $sum += $line['amountMinor'];
                }
            }
            self::assertSame($order['totalMinor'], $sum);
        }
    }

    public function testRejectsLimitAboveFifty(): void
    {
        $this->request('GET', '/api/orders?limit=51');

        self::assertResponseStatusCodeSame(422);
    }
}
