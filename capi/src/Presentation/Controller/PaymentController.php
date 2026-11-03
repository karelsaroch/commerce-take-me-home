<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Repository\PaymentRepository;
use App\Presentation\Response\PaymentResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Payments')]
final readonly class PaymentController
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private IdListParser $idListParser,
    ) {
    }

    #[Route('/api/payments', name: 'payments_by_order', methods: ['GET'])]
    #[OA\Get(summary: 'Payment attempts of one or more orders, oldest first')]
    #[OA\Parameter(name: 'orderId', description: 'An order id, or up to 50 comma-separated order ids.', in: 'query', required: true, schema: new OA\Schema(type: 'string'))]
    #[OA\Response(response: 200, description: 'Payment attempts. An order can have several, e.g. two failed then one succeeded.', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: PaymentResponse::class))))]
    #[OA\Response(response: 422, description: 'Missing orderId, more than 50, or not uuids', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function list(#[MapQueryParameter] string $orderId = ''): JsonResponse
    {
        $payments = $this->paymentRepository->findByOrderIds($this->idListParser->parse('orderId', $orderId));

        return new JsonResponse(array_map(PaymentResponse::fromEntity(...), $payments));
    }
}
