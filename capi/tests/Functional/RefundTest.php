<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Domain\Enum\OrderStatus;
use App\Infrastructure\Webhook\WebhookSender;
use App\Tests\Support\RecordingHttpClient;

final class RefundTest extends ApiTestCase
{
    public function testReplayWithSameKeyReturnsOriginalResponse(): void
    {
        $order = $this->findOrder(OrderStatus::Paid);
        $uri = sprintf('/api/orders/%s/refund', $order->getId());
        $body = ['amountMinor' => 1000, 'currency' => $order->getCurrency()->value, 'reason' => 'Customer request'];

        $this->request('POST', $uri, ['Idempotency-Key' => 'refund-replay-1'], $body);
        self::assertResponseStatusCodeSame(201);
        $first = (string) $this->client->getResponse()->getContent();

        $this->request('POST', $uri, ['Idempotency-Key' => 'refund-replay-1'], $body);
        self::assertResponseStatusCodeSame(201);
        self::assertResponseHeaderSame('Idempotent-Replayed', 'true');
        self::assertSame($first, $this->client->getResponse()->getContent());

        $this->request('GET', sprintf('/api/orders/%s', $order->getId()));
        $detail = $this->responseJson();
        self::assertSame('partially_refunded', $detail['status']);
        self::assertIsArray($detail['refunds']);
        self::assertCount(1, $detail['refunds']);
    }

    public function testSameKeyWithDifferentBodyIsRejected(): void
    {
        $order = $this->findOrder(OrderStatus::Paid);
        $uri = sprintf('/api/orders/%s/refund', $order->getId());
        $currency = $order->getCurrency()->value;

        $this->request('POST', $uri, ['Idempotency-Key' => 'refund-reuse-1'], ['amountMinor' => 1000, 'currency' => $currency, 'reason' => 'First']);
        $this->request('POST', $uri, ['Idempotency-Key' => 'refund-reuse-1'], ['amountMinor' => 2000, 'currency' => $currency, 'reason' => 'First']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('idempotency_key_reused', $this->responseJson()['error']);
    }

    public function testMissingKeyIsRejected(): void
    {
        $order = $this->findOrder(OrderStatus::Paid);

        $this->request('POST', sprintf('/api/orders/%s/refund', $order->getId()), body: [
            'amountMinor' => 1000,
            'currency' => $order->getCurrency()->value,
            'reason' => 'Customer request',
        ]);

        self::assertResponseStatusCodeSame(400);
    }

    public function testRefundAboveRefundableIsConflict(): void
    {
        $order = $this->findOrder(OrderStatus::Paid);

        $this->request('POST', sprintf('/api/orders/%s/refund', $order->getId()), ['Idempotency-Key' => 'refund-too-much'], [
            'amountMinor' => $order->getAmountMinor() + 1,
            'currency' => $order->getCurrency()->value,
            'reason' => 'Customer request',
        ]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testWrongCurrencyIsUnprocessable(): void
    {
        $order = $this->findOrder(OrderStatus::Paid);
        $otherCurrency = 'USD';
        if ($order->getCurrency()->value === 'USD') {
            $otherCurrency = 'EUR';
        }

        $this->request('POST', sprintf('/api/orders/%s/refund', $order->getId()), ['Idempotency-Key' => 'refund-currency'], [
            'amountMinor' => 100,
            'currency' => $otherCurrency,
            'reason' => 'Customer request',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('currency_mismatch', $this->responseJson()['error']);
    }

    public function testSuccessfulRefundSendsSignedWebhook(): void
    {
        $order = $this->findOrder(OrderStatus::Paid);

        $this->request('POST', sprintf('/api/orders/%s/refund', $order->getId()), ['Idempotency-Key' => 'refund-webhook'], [
            'amountMinor' => $order->getAmountMinor(),
            'currency' => $order->getCurrency()->value,
            'reason' => 'Customer request',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertCount(1, RecordingHttpClient::$requests);
        $webhook = RecordingHttpClient::$requests[0];
        self::assertSame('http://bff.test/webhooks/payment', $webhook['url']);
        self::assertSame(WebhookSender::sign($webhook['body'], self::WEBHOOK_SECRET), $webhook['headers']['x-capi-signature']);
        self::assertSame('sha256=' . hash_hmac('sha256', $webhook['body'], self::WEBHOOK_SECRET), $webhook['headers']['x-capi-signature']);

        $event = json_decode($webhook['body'], true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($event);
        self::assertSame('refund.succeeded', $event['type']);
        self::assertSame($event['id'], $webhook['headers']['x-capi-event-id']);
    }
}
