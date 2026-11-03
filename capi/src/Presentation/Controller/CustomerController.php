<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Repository\CustomerRepository;
use App\Infrastructure\Http\ApiException;
use App\Presentation\Response\CustomerResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[OA\Tag(name: 'Customers')]
final readonly class CustomerController
{
    public function __construct(
        private CustomerRepository $customerRepository,
        private IdListParser $idListParser,
    ) {
    }

    #[Route('/api/customers', name: 'customers_batch', methods: ['GET'])]
    #[OA\Get(summary: 'Fetch up to 50 customers in one call')]
    #[OA\Parameter(name: 'ids', description: 'Comma-separated customer ids, at most 50. Unknown ids are left out of the result.', in: 'query', required: true, schema: new OA\Schema(type: 'string'))]
    #[OA\Response(response: 200, description: 'Customers found', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: CustomerResponse::class))))]
    #[OA\Response(response: 422, description: 'Missing ids, more than 50, or not uuids', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function batch(#[MapQueryParameter] string $ids = ''): JsonResponse
    {
        $customers = $this->customerRepository->findByIds($this->idListParser->parse('ids', $ids));

        return new JsonResponse(array_map(CustomerResponse::fromEntity(...), $customers));
    }

    #[Route('/api/customers/{id}', name: 'customers_detail', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Customer detail')]
    #[OA\Response(response: 200, description: 'The customer', content: new OA\JsonContent(ref: new Model(type: CustomerResponse::class)))]
    #[OA\Response(response: 404, description: 'Unknown customer', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function detail(string $id): JsonResponse
    {
        $customer = $this->customerRepository->find($id);
        if ($customer === null) {
            throw ApiException::notFound('Customer', $id);
        }

        return new JsonResponse(CustomerResponse::fromEntity($customer));
    }
}
