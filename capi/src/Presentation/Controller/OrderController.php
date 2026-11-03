<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Repository\OrderRepository;
use App\Domain\Service\RefundService;
use App\Infrastructure\Http\ApiException;
use App\Presentation\Request\OrderListQuery;
use App\Presentation\Request\RefundRequest;
use App\Presentation\Response\OrderResponse;
use App\Presentation\Response\RefundResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[OA\Tag(name: 'Orders')]
final readonly class OrderController
{
    public function __construct(
        private OrderRepository $orderRepository,
        private RefundService $refundService,
    ) {
    }

    #[Route('/api/orders', name: 'orders_list', methods: ['GET'])]
    #[OA\Get(summary: 'List orders, newest first')]
    #[OA\Response(
        response: 200,
        description: 'One page of orders. The total number of matching orders is in X-Total-Count.',
        headers: [new OA\Header(header: 'X-Total-Count', description: 'Total orders matching the filters', schema: new OA\Schema(type: 'integer'))],
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: OrderResponse::class))),
    )]
    #[OA\Response(response: 422, description: 'Invalid filter, e.g. limit above 50', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function list(#[MapQueryString(validationFailedStatusCode: 422)] OrderListQuery $query = new OrderListQuery()): JsonResponse
    {
        $paginator = $this->orderRepository->findFiltered($query->status, $query->customerId, $query->page, $query->limit);

        $orders = [];
        foreach ($paginator as $order) {
            $orders[] = OrderResponse::fromEntity($order);
        }

        return new JsonResponse($orders, 200, ['X-Total-Count' => (string) count($paginator)]);
    }

    #[Route('/api/orders/{id}', name: 'orders_detail', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Order detail')]
    #[OA\Response(response: 200, description: 'The order', content: new OA\JsonContent(ref: new Model(type: OrderResponse::class)))]
    #[OA\Response(response: 404, description: 'Unknown order', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function detail(string $id): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if ($order === null) {
            throw ApiException::notFound('Order', $id);
        }

        return new JsonResponse(OrderResponse::fromEntity($order));
    }

    #[Route('/api/orders/{id}/refund', name: 'orders_refund', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'Refund part or all of a paid order')]
    #[OA\Parameter(
        name: 'Idempotency-Key',
        description: 'Required. Retrying with the same key and body replays the original response (header Idempotent-Replayed: true) instead of refunding twice. Reusing a key with a different body is rejected.',
        in: 'header',
        required: true,
        schema: new OA\Schema(type: 'string', maxLength: 255),
    )]
    #[OA\Response(response: 201, description: 'Refund created, or replayed', content: new OA\JsonContent(ref: new Model(type: RefundResponse::class)))]
    #[OA\Response(response: 400, description: 'Missing Idempotency-Key', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    #[OA\Response(response: 404, description: 'Unknown order', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    #[OA\Response(response: 409, description: 'Amount exceeds paid minus already refunded', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    #[OA\Response(response: 422, description: 'Invalid body, currency differs from the order currency, or key reused with a different body', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function refund(string $id, Request $request, #[MapRequestPayload] RefundRequest $refundRequest): JsonResponse
    {
        $idempotencyKey = trim($request->headers->get('Idempotency-Key', ''));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 255) {
            throw ApiException::badRequest('idempotency_key_missing', 'The Idempotency-Key header is required (1 to 255 characters).');
        }

        $outcome = $this->refundService->refund(
            $id,
            $refundRequest->amountMinor,
            $refundRequest->currency,
            $refundRequest->reason,
            $idempotencyKey,
        );

        $response = JsonResponse::fromJsonString($outcome->body, $outcome->statusCode);
        if ($outcome->replayed) {
            $response->headers->set('Idempotent-Replayed', 'true');
        }

        return $response;
    }
}
