<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Entity\Order;
use App\Domain\Entity\Payment;
use App\Domain\Enum\PaymentStatus;
use App\Domain\Enum\WebhookEventType;
use App\Domain\Repository\OrderRepository;
use App\Infrastructure\Http\ApiException;
use App\Infrastructure\Webhook\PaymentEvent;
use App\Infrastructure\Webhook\WebhookSender;
use App\Presentation\Request\EmitWebhookRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Dev helpers')]
final readonly class DevWebhookController
{
    public function __construct(
        private OrderRepository $orderRepository,
        private WebhookSender $webhookSender,
    ) {
    }

    #[Route('/api/_dev/emit-webhook', name: 'dev_emit_webhook', methods: ['POST'])]
    #[OA\Post(
        description: 'Sends one signed PaymentEvent to WEBHOOK_TARGET_URL right now and reports how the receiver answered. Built from the latest payment with the matching status (payment.*) or the latest refund (refund.succeeded) of the order. No authentication.',
        summary: 'Send a webhook on demand',
        security: [],
    )]
    #[OA\Response(
        response: 200,
        description: 'The event that was sent and the delivery result',
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'delivered', type: 'boolean'),
            new OA\Property(property: 'statusCode', type: 'integer', nullable: true),
            new OA\Property(property: 'error', type: 'string', nullable: true),
            new OA\Property(property: 'event', ref: new Model(type: PaymentEvent::class)),
        ]),
    )]
    #[OA\Response(response: 404, description: 'Unknown order', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    #[OA\Response(response: 422, description: 'The order has no payment or refund for this event type', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function __invoke(#[MapRequestPayload] EmitWebhookRequest $request): JsonResponse
    {
        $order = $this->orderRepository->find($request->orderId);
        if ($order === null) {
            throw ApiException::notFound('Order', $request->orderId);
        }

        $event = $this->buildEvent($order, $request->type, $request->eventId);
        $delivery = $this->webhookSender->send($event);

        return new JsonResponse([
            'delivered' => $delivery->delivered,
            'statusCode' => $delivery->statusCode,
            'error' => $delivery->error,
            'event' => $event,
        ]);
    }

    private function buildEvent(Order $order, WebhookEventType $type, ?string $eventId): PaymentEvent
    {
        if ($type === WebhookEventType::RefundSucceeded) {
            $refunds = $order->getRefunds();
            $refund = end($refunds);
            if ($refund === false) {
                throw ApiException::unprocessable('no_matching_record', 'The order has no refund.');
            }

            return PaymentEvent::forRefund($refund, $eventId);
        }

        $wantedStatus = PaymentStatus::Failed;
        if ($type === WebhookEventType::PaymentSucceeded) {
            $wantedStatus = PaymentStatus::Succeeded;
        }

        $matching = array_values(array_filter(
            $order->getPayments(),
            static fn (Payment $payment): bool => $payment->getStatus() === $wantedStatus,
        ));
        $payment = end($matching);
        if ($payment === false) {
            throw ApiException::unprocessable('no_matching_record', sprintf('The order has no %s payment.', $wantedStatus->value));
        }

        return PaymentEvent::forPayment($payment, $eventId);
    }
}
