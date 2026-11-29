<?php

declare(strict_types=1);

namespace App\Upstream;

use App\Pricing\Coupon;
use App\Pricing\Currency;
use App\Pricing\DiscountInterface;
use App\Pricing\FixedDiscount;
use App\Pricing\PercentDiscount;
use App\Pricing\ExchangeRates;
use App\Pricing\Product;
use App\Pricing\ProductDiscount;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** capi (docs/capi-openapi.yaml): products, product discounts, coupons and exchange rates. */
final readonly class CapiClient
{
    private JsonHttp $http;

    public function __construct(HttpClientInterface $capiClient)
    {
        $this->http = new JsonHttp($capiClient, 'capi');
    }

    /** @throws UpstreamException */
    public function findProduct(string $id): ?Product
    {
        $body = $this->http->get('/api/products/' . rawurlencode($id));
        if ($body === null) {
            return null;
        }

        return $this->http->map('product', static function () use ($body): Product {
            $product = Payload::object($body, 'product');
            $prices = [];
            foreach (Payload::object($product['prices'] ?? null, '"prices"') as $currency => $price) {
                if (!is_int($price)) {
                    throw new InvalidPayload(sprintf('The %s price is not an integer.', $currency));
                }
                $prices[(string) $currency] = $price;
            }

            return new Product(Payload::string($product, 'id'), $prices);
        });
    }

    /**
     * All discounts of the product, past and future included.
     *
     * @return list<ProductDiscount>
     *
     * @throws UpstreamException
     */
    public function productDiscounts(string $productId): array
    {
        $body = $this->http->get('/api/product-discounts', ['productId' => $productId]);

        return $this->http->map('product discount list', static function () use ($body, $productId): array {
            $discounts = [];
            foreach (Payload::list($body, 'product discount list') as $item) {
                $discount = Payload::object($item, 'product discount');
                // The filter is capi's job; checked anyway, since a wrong match would misprice silently.
                if (Payload::string($discount, 'productId') !== $productId) {
                    continue;
                }
                $discounts[] = new ProductDiscount(
                    self::discount($discount),
                    Payload::dateTime($discount, 'validFrom'),
                    Payload::dateTime($discount, 'validTo'),
                );
            }

            return $discounts;
        });
    }

    /**
     * Exact, case-sensitive match. null when capi has no such code.
     *
     * @throws UpstreamException
     */
    public function findCoupon(string $code): ?Coupon
    {
        $body = $this->http->get('/api/coupons/' . rawurlencode($code));
        if ($body === null) {
            return null;
        }

        return $this->http->map('coupon', static function () use ($body): Coupon {
            $coupon = Payload::object($body, 'coupon');
            $currency = Payload::nullableString($coupon, 'currency');

            return new Coupon(
                Payload::string($coupon, 'code'),
                self::discount($coupon),
                Payload::dateTime($coupon, 'validFrom'),
                Payload::dateTime($coupon, 'validTo'),
                Payload::stringList($coupon, 'productIds'),
                Payload::nullableInt($coupon, 'minOrderMinor'),
                $currency === null ? null : Currency::from($currency),
            );
        });
    }

    /** @throws UpstreamException */
    public function exchangeRates(): ExchangeRates
    {
        $body = $this->http->get('/api/exchange-rates');

        return $this->http->map('exchange rate list', static function () use ($body): ExchangeRates {
            $answer = Payload::object($body, 'exchange rates');
            if (Payload::string($answer, 'base') !== Currency::USD->value) {
                throw new InvalidPayload('The rates are not against USD.');
            }
            $rates = [];
            foreach (Payload::object($answer['rates'] ?? null, '"rates"') as $currency => $rate) {
                if (!is_string($rate)) {
                    throw new InvalidPayload(sprintf('The %s rate is not a decimal string.', $currency));
                }
                $rates[(string) $currency] = $rate;
            }

            return new ExchangeRates($rates);
        });
    }

    /**
     * `kind`, `value` and `currency`, shared by product discounts and coupons.
     *
     * @param array<mixed> $item
     */
    private static function discount(array $item): DiscountInterface
    {
        $value = Payload::int($item, 'value');

        return match (Payload::string($item, 'kind')) {
            'percent' => new PercentDiscount($value),
            'fixed' => new FixedDiscount($value, Currency::from(Payload::string($item, 'currency'))),
            default => throw new InvalidPayload('"kind" is neither percent nor fixed.'),
        };
    }
}
