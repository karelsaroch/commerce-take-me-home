<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Domain\Enum\OrderStatus;
use App\Tests\Support\RecordingHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OrderLifecycleTest extends ApiTestCase
{
    private const array ORDER = [
        'customerId' => 'cus_007',
        'productId' => 'prod_003',
        'currency' => 'EUR',
        'couponCode' => 'PRO6',
    ];

    public function testPlacingAnOrderRecordsTheQuoteAsReturned(): void
    {
        $this->request('POST', '/api/orders', body: self::ORDER);

        self::assertResponseStatusCodeSame(201);
        $order = $this->responseJson();
        self::assertSame('placed', $order['status']);
        self::assertSame('cus_007', $order['customerId']);
        self::assertSame('PRO6', $order['couponCode']);
        self::assertSame(RecordingHttpClient::QUOTE['id'], $order['quoteId']);
        self::assertSame(RecordingHttpClient::QUOTE['totalMinor'], $order['totalMinor']);
        self::assertSame(RecordingHttpClient::QUOTE['lines'], $order['lines']);

        self::assertCount(1, RecordingHttpClient::$requests);
        $call = RecordingHttpClient::$requests[0];
        self::assertSame('POST', $call['method']);
        self::assertSame('http://price-service.test/quotes', $call['url']);
        self::assertSame('Bearer test-price-service-key', $call['headers']['authorization']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $call['headers']['x-request-id']);
        self::assertSame(self::ORDER, json_decode($call['body'], true, flags: JSON_THROW_ON_ERROR));

        self::assertIsString($order['id']);
        $this->request('GET', '/api/orders/' . $order['id']);
        self::assertResponseIsSuccessful();
        self::assertSame($order, $this->responseJson());
    }

    public function testCouponCodeIsOptionalAndEveryCallGetsANewRequestId(): void
    {
        $withoutCoupon = self::ORDER;
        unset($withoutCoupon['couponCode']);

        $this->request('POST', '/api/orders', body: $withoutCoupon);
        self::assertResponseStatusCodeSame(201);
        self::assertNull($this->responseJson()['couponCode']);
        $this->request('POST', '/api/orders', body: $withoutCoupon);
        self::assertResponseStatusCodeSame(201);

        self::assertCount(2, RecordingHttpClient::$requests);
        self::assertSame($withoutCoupon, json_decode(RecordingHttpClient::$requests[0]['body'], true, flags: JSON_THROW_ON_ERROR));
        self::assertNotSame(RecordingHttpClient::$requests[0]['headers']['x-request-id'], RecordingHttpClient::$requests[1]['headers']['x-request-id']);
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function failingPriceService(): iterable
    {
        yield 'unreachable' => [new MockResponse('', ['error' => 'Connection refused'])];
        yield 'server error' => [new MockResponse('{"error":{"code":"BOOM","message":"x"}}', ['http_code' => 500])];
        yield 'client error' => [new MockResponse('{"error":{"code":"UNKNOWN_CUSTOMER","message":"x"}}', ['http_code' => 422])];
        yield 'not json' => [new MockResponse('<html>gateway</html>', ['http_code' => 201])];
        yield 'not a quote' => [new MockResponse('{"id":"q_1","totalMinor":"100","lines":[]}', ['http_code' => 201])];
    }

    #[DataProvider('failingPriceService')]
    public function testPriceServiceFailureIsBadGatewayAndStoresNothing(MockResponse $response): void
    {
        $this->request('GET', '/api/orders?limit=1');
        $before = $this->client->getResponse()->headers->get('X-Total-Count');
        RecordingHttpClient::$respond = static fn (): MockResponse => $response;

        $this->request('POST', '/api/orders', body: self::ORDER);

        self::assertResponseStatusCodeSame(502);
        $error = $this->responseJson()['error'];
        self::assertIsArray($error);
        self::assertSame('PRICE_SERVICE_UNAVAILABLE', $error['code']);
        self::assertIsString($error['message']);

        $this->request('GET', '/api/orders?limit=1');
        self::assertSame($before, $this->client->getResponse()->headers->get('X-Total-Count'));
    }

    public function testTransportExceptionIsBadGateway(): void
    {
        RecordingHttpClient::$respond = static fn (): MockResponse => throw new TransportException('Timeout reached.');

        $this->request('POST', '/api/orders', body: self::ORDER);

        self::assertResponseStatusCodeSame(502);
    }

    public function testUnknownProductIsUnprocessableWithoutCallingThePriceService(): void
    {
        $this->request('POST', '/api/orders', body: ['productId' => 'prod_999'] + self::ORDER);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('unknown_product', $this->responseJson()['error']);
        self::assertSame([], RecordingHttpClient::$requests);
    }

    public function testInvalidBodyIsUnprocessable(): void
    {
        $this->request('POST', '/api/orders', body: ['currency' => 'JPY'] + self::ORDER);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([], RecordingHttpClient::$requests);
    }

    public function testCancelOnceThenConflicts(): void
    {
        $order = $this->findOrder(OrderStatus::Placed);

        $this->request('POST', sprintf('/api/orders/%s/cancel', $order->getId()));
        self::assertResponseIsSuccessful();
        self::assertSame('cancelled', $this->responseJson()['status']);

        $this->request('POST', sprintf('/api/orders/%s/cancel', $order->getId()));
        self::assertResponseStatusCodeSame(409);
        self::assertSame('order_already_cancelled', $this->responseJson()['error']);
        self::assertSame([], RecordingHttpClient::$requests);
    }
}
