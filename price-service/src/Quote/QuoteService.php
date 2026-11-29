<?php

declare(strict_types=1);

namespace App\Quote;

use App\Http\ApiException;
use App\Pricing\Coupon;
use App\Pricing\CouponValidator;
use App\Pricing\PriceCalculator;
use App\Pricing\PricingInput;
use App\Pricing\ProductDiscount;
use App\Upstream\CapiClient;
use App\Upstream\ImsClient;
use App\Upstream\UpstreamException;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Psr\Clock\ClockInterface;

/** Fetches what a quote needs from capi and ims, prices it and stores it, once per X-Request-Id. */
final readonly class QuoteService
{
    public function __construct(
        private CapiClient $capi,
        private ImsClient $ims,
        private CouponValidator $couponValidator,
        private PriceCalculator $calculator,
        private QuoteRepository $quotes,
        private ClockInterface $clock,
    ) {
    }

    /**
     * A repeated request id with the same body answers the stored quote unchanged and calls nobody; with
     * a different body it is a conflict. Only created quotes are stored, so after a 422 or 502 a retry with
     * the same id is priced again.
     *
     * @throws ApiException       409, 422
     * @throws UpstreamException  502
     */
    public function create(QuoteRequest $request, ?string $requestId): Quote
    {
        // One reading of the clock: the same instant decides the discount, the coupon and createdAt. Cut to
        // whole seconds, as createdAt is written, so a window checked here is the one a client can check.
        $now = $this->clock->now()->setTimezone(new DateTimeZone('UTC'))->setMicrosecond(0);

        if ($requestId !== null) {
            $previous = $this->quotes->findRequest($requestId, $now);
            if ($previous !== null) {
                if (!hash_equals($previous->fingerprint, $request->fingerprint())) {
                    throw ApiException::requestIdConflict();
                }

                return $this->quotes->find($previous->quoteId)
                    ?? throw new LogicException('A stored request id points to a missing quote.');
            }
        }

        $quote = $this->price($request, $now);
        $stored = $requestId === null ? null : new StoredRequest($request->fingerprint(), $quote->id, $now);
        $this->quotes->save($quote, $requestId, $stored);

        return $quote;
    }

    /** @throws ApiException 404 */
    public function get(string $id): Quote
    {
        return $this->quotes->find($id) ?? throw ApiException::quoteNotFound();
    }

    /**
     * One page of the audit list, each quote with its customer's email: one ims call per page, in batches,
     * not one per quote. `customerEmail` is null when ims no longer knows the customer.
     *
     * @return array{list<array<string, mixed>>, int} the items and the number of quotes matching the filter
     *
     * @throws UpstreamException 502
     */
    public function list(?string $customerId, int $page, int $limit): array
    {
        [$quotes, $total] = $this->quotes->page($customerId, $page, $limit);
        $emails = $this->ims->emailsByIds(array_map(static fn (Quote $q) => $q->customerId, $quotes));

        $items = array_map(
            static fn (Quote $q) => $q->toArray() + ['customerEmail' => $emails[$q->customerId] ?? null],
            $quotes,
        );

        return [$items, $total];
    }

    private function price(QuoteRequest $request, DateTimeImmutable $now): Quote
    {
        $product = $this->capi->findProduct($request->productId) ?? throw ApiException::unknownProduct();
        $customer = $this->ims->findCustomer($request->customerId) ?? throw ApiException::unknownCustomer();
        $rates = $this->capi->exchangeRates();
        $base = $product->priceIn($request->currency);
        $productDiscount = ProductDiscount::activeAt($this->capi->productDiscounts($request->productId), $now);

        [$validCoupon, $rejection] = [null, null];
        if ($request->couponCode !== null) {
            $coupon = $this->capi->findCoupon($request->couponCode);
            $reason = $this->couponValidator->validate(
                $coupon,
                $request->productId,
                $base,
                $request->currency,
                $now,
                $rates,
            );
            if ($reason === null && $coupon instanceof Coupon) {
                $validCoupon = $coupon;
            } elseif ($reason !== null) {
                $rejection = new CouponRejection($request->couponCode, $reason);
            }
        }

        $pricing = $this->calculator->price(new PricingInput(
            $request->currency,
            $base,
            $productDiscount?->discount,
            $validCoupon,
            $customer->segment,
            $rates,
        ));

        return new Quote(
            QuoteRepository::newId(),
            $request->customerId,
            $request->productId,
            $request->currency,
            $now,
            $pricing,
            $rejection,
        );
    }
}
