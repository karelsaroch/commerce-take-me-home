<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\Repository\CouponRepository;
use App\Infrastructure\Http\ApiException;
use App\Presentation\Request\PageQuery;
use App\Presentation\Response\CouponResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Coupons')]
final readonly class CouponController
{
    public function __construct(private CouponRepository $couponRepository)
    {
    }

    #[Route('/api/coupons', name: 'coupons_list', methods: ['GET'])]
    #[OA\Get(description: 'CAPI holds coupon definitions only; it does not track how often a coupon was used.', summary: 'List coupons by code')]
    #[OA\Response(
        response: 200,
        description: 'One page of coupons, ordered by code. The total number of coupons is in X-Total-Count.',
        headers: [new OA\Header(header: 'X-Total-Count', description: 'Total number of coupons', schema: new OA\Schema(type: 'integer'))],
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: CouponResponse::class))),
    )]
    #[OA\Response(response: 422, description: 'Invalid paging, e.g. limit above 50', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function list(#[MapQueryString(validationFailedStatusCode: 422)] PageQuery $query = new PageQuery()): JsonResponse
    {
        $coupons = $this->couponRepository->findPage($query->page, $query->limit);

        return new JsonResponse(
            array_map(CouponResponse::fromEntity(...), $coupons),
            200,
            ['X-Total-Count' => (string) $this->couponRepository->count()],
        );
    }

    #[Route('/api/coupons/{code}', name: 'coupons_detail', methods: ['GET'])]
    #[OA\Get(summary: 'Coupon by code (exact, case-sensitive)')]
    #[OA\Response(response: 200, description: 'The coupon', content: new OA\JsonContent(ref: new Model(type: CouponResponse::class)))]
    #[OA\Response(response: 404, description: 'Unknown coupon code', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
    public function detail(string $code): JsonResponse
    {
        $coupon = $this->couponRepository->find($code);
        if ($coupon === null) {
            throw ApiException::notFound('Coupon', $code);
        }

        return new JsonResponse(CouponResponse::fromEntity($coupon));
    }
}
