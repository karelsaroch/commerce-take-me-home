<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class CatalogTest extends ApiTestCase
{
    public function testCouponsArePaginatedWithTotal(): void
    {
        $this->request('GET', '/api/coupons?page=3&limit=10');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Total-Count', '25');
        self::assertCount(5, $this->responseJson());
    }

    public function testCouponLimitAboveFiftyIsRejected(): void
    {
        $this->request('GET', '/api/coupons?limit=50');
        self::assertResponseIsSuccessful();

        $this->request('GET', '/api/coupons?limit=51');
        self::assertResponseStatusCodeSame(422);
    }

    public function testCouponByCode(): void
    {
        $this->request('GET', '/api/coupons/FLAT10EUR');

        self::assertResponseIsSuccessful();
        $coupon = $this->responseJson();
        self::assertSame('fixed', $coupon['kind']);
        self::assertSame('EUR', $coupon['currency']);
        self::assertSame(['code', 'kind', 'value', 'currency', 'validFrom', 'validTo', 'productIds', 'minOrderMinor'], array_keys($coupon));

        $this->request('GET', '/api/coupons/NOPE');
        self::assertResponseStatusCodeSame(404);
    }

    public function testProductsCarryAPricePerCurrency(): void
    {
        $this->request('GET', '/api/products');

        self::assertResponseIsSuccessful();
        $products = $this->responseJson();
        self::assertCount(8, $products);
        self::assertIsArray($products[0]);
        self::assertIsArray($products[0]['prices']);
        self::assertSame(['USD', 'EUR', 'CZK', 'GBP'], array_keys($products[0]['prices']));

        $this->request('GET', '/api/products/prod_999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testProductDiscountsFilterByProduct(): void
    {
        $this->request('GET', '/api/product-discounts');
        self::assertCount(6, $this->responseJson());

        $this->request('GET', '/api/product-discounts?productId=prod_003');
        $discounts = $this->responseJson();
        self::assertCount(2, $discounts);
        foreach ($discounts as $discount) {
            self::assertIsArray($discount);
            self::assertSame('prod_003', $discount['productId']);
        }
    }
}
