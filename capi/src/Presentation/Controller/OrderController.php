<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Entity\Order;
use App\Domain\Enum\OrderStatus;
use App\Domain\Repository\OrderRepository;
use App\Domain\Repository\ProductRepository;
use App\Infrastructure\Http\ApiException;
use App\Infrastructure\PriceService\PriceServiceClient;
use App\Infrastructure\PriceService\PriceServiceUnavailable;
use App\Presentation\Request\CreateOrderRequest;
use App\Presentation\Request\OrderListQuery;
use App\Presentation\Response\OrderResponse;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Uid\Uuid;

#[OA\Tag(name: 'Orders')]
final readonly class OrderController
{
    public function __construct(
        private OrderRepository $orderRepository,
        private ProductRepository $productRepository,
        private EntityManagerInterface $entityManager,
        private PriceServiceClient $priceServiceClient,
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

    #[Route('/api/orders', name: 'orders_create', methods: ['POST'])]
    #[OA\Post(
        description: 'Asks the price service for a quote (`POST {PRICE_SERVICE_BASE_URL}/quotes`, bearer `PRICE_SERVICE_API_KEY`, a new `X-Request-Id` per call, 5 s timeout) and stores the order with status `placed`. The quote id, `totalMinor` and `lines` are recorded exactly as the price service returned them; CAPI does not price anything and does not check the quote.',
        summary: 'Place an order, priced by the price service',
    )]
    #[OA\Response(response: 201, description: 'The new order', content: new OA\JsonContent(ref: new Model(type: OrderResponse::class)))]
    #[OA\Response(response: 422, description: 'Invalid body or unknown product', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    #[OA\Response(response: 502, description: 'The price service failed, timed out or answered something that is not a quote. No order was stored.', content: new OA\JsonContent(ref: '#/components/schemas/UpstreamError'))]
    public function create(#[MapRequestPayload] CreateOrderRequest $request): JsonResponse
    {
        if ($this->productRepository->find($request->productId) === null) {
            throw ApiException::unprocessable('unknown_product', sprintf('Product "%s" does not exist.', $request->productId));
        }

        try {
            $quote = $this->priceServiceClient->createQuote($request->customerId, $request->productId, $request->currency, $request->couponCode);
        } catch (PriceServiceUnavailable $exception) {
            return new JsonResponse(['error' => ['code' => 'PRICE_SERVICE_UNAVAILABLE', 'message' => $exception->getMessage()]], 502);
        }

        $order = new Order(
            Uuid::v7()->toRfc4122(),
            $request->customerId,
            $request->productId,
            $request->currency,
            $request->couponCode,
            $quote->id,
            $quote->totalMinor,
            $quote->lines,
            OrderStatus::Placed,
            new DateTimeImmutable('now', new DateTimeZone('UTC')),
        );
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return new JsonResponse(OrderResponse::fromEntity($order), 201);
    }

    #[Route('/api/orders/{id}', name: 'orders_detail', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Order detail')]
    #[OA\Response(response: 200, description: 'The order', content: new OA\JsonContent(ref: new Model(type: OrderResponse::class)))]
    #[OA\Response(response: 404, description: 'Unknown order', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function detail(string $id): JsonResponse
    {
        return new JsonResponse(OrderResponse::fromEntity($this->findOrder($id)));
    }

    #[Route('/api/orders/{id}/cancel', name: 'orders_cancel', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(
        description: 'Sets the status to `cancelled`.',
        summary: 'Cancel an order',
    )]
    #[OA\Response(response: 200, description: 'The cancelled order', content: new OA\JsonContent(ref: new Model(type: OrderResponse::class)))]
    #[OA\Response(response: 404, description: 'Unknown order', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    #[OA\Response(response: 409, description: 'The order is already cancelled', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function cancel(string $id): JsonResponse
    {
        $order = $this->findOrder($id);
        if ($order->getStatus() === OrderStatus::Cancelled) {
            throw ApiException::conflict('order_already_cancelled', sprintf('Order "%s" is already cancelled.', $id));
        }

        $order->cancel();
        $this->entityManager->flush();

        return new JsonResponse(OrderResponse::fromEntity($order));
    }

    private function findOrder(string $id): Order
    {
        $order = $this->orderRepository->find($id);
        if ($order === null) {
            throw ApiException::notFound('Order', $id);
        }

        return $order;
    }
}
