<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Domain\Enum\OrderStatus;
use App\Tests\Support\RecordingHttpClient;

final class DevWebhookTest extends ApiTestCase
{
    public function testEmitsSignedPaymentEventWithoutAuthentication(): void
    {
        $order = $this->findOrder(OrderStatus::Failed);
        $eventId = '0193f1b2-7c4d-7e5f-8a9b-0c1d2e3f4a5b';

        $this->request('POST', '/api/_dev/emit-webhook', body: [
            'type' => 'payment.failed',
            'orderId' => $order->getId(),
            'eventId' => $eventId,
        ], authenticated: false);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->responseJson()['delivered']);
        self::assertCount(1, RecordingHttpClient::$requests);

        $webhook = RecordingHttpClient::$requests[0];
        $expected = 'sha256=' . hash_hmac('sha256', $webhook['body'], self::WEBHOOK_SECRET);
        self::assertSame($expected, $webhook['headers']['x-capi-signature']);

        $event = json_decode($webhook['body'], true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($event);
        self::assertSame($eventId, $event['id']);
        self::assertSame('payment.failed', $event['type']);
        self::assertIsArray($event['data']);
        self::assertSame($order->getId(), $event['data']['orderId']);
        self::assertNotNull($event['data']['failureReason']);
    }
}
