<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Repository\ProductDiscountRepository;
use App\Domain\Repository\ProductRepository;
use App\Infrastructure\Http\ApiException;
use App\Presentation\Response\ProductDiscountResponse;
use App\Presentation\Response\ProductResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Products')]
final readonly class ProductController
{
    public function __construct(
        private ProductRepository $productRepository,
        private ProductDiscountRepository $productDiscountRepository,
    ) {
    }

    #[Route('/api/products', name: 'products_list', methods: ['GET'])]
    #[OA\Get(summary: 'All products with their prices')]
    #[OA\Response(response: 200, description: 'Products ordered by id', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: ProductResponse::class))))]
    public function list(): JsonResponse
    {
        return new JsonResponse(array_map(ProductResponse::fromEntity(...), $this->productRepository->findAllOrdered()));
    }

    #[Route('/api/products/{id}', name: 'products_detail', methods: ['GET'])]
    #[OA\Get(summary: 'Product detail')]
    #[OA\Response(response: 200, description: 'The product', content: new OA\JsonContent(ref: new Model(type: ProductResponse::class)))]
    #[OA\Response(response: 404, description: 'Unknown product', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function detail(string $id): JsonResponse
    {
        $product = $this->productRepository->find($id);
        if ($product === null) {
            throw ApiException::notFound('Product', $id);
        }

        return new JsonResponse(ProductResponse::fromEntity($product));
    }

    #[Route('/api/product-discounts', name: 'product_discounts_list', methods: ['GET'])]
    #[OA\Get(
        description: 'Includes expired and future discounts; check `validFrom`/`validTo` yourself. At most one discount per product is valid at any moment.',
        summary: 'Product discounts',
        tags: ['Product discounts'],
    )]
    #[OA\Parameter(name: 'productId', description: 'Only discounts of this product.', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'prod_003'))]
    #[OA\Response(response: 200, description: 'Discounts ordered by id', content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: ProductDiscountResponse::class))))]
    public function discounts(#[MapQueryParameter] ?string $productId = null): JsonResponse
    {
        if ($productId === '') {
            $productId = null;
        }

        return new JsonResponse(array_map(ProductDiscountResponse::fromEntity(...), $this->productDiscountRepository->findByProduct($productId)));
    }
}
