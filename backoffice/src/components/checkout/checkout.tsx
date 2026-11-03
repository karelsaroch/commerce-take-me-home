'use client';

import {
  type CouponRejectionReason,
  Currency,
  type Quote,
  type QuoteRequest
} from '@/api/price-service/model';
import { createQuoteAction, placeOrderAction } from '@/app/actions';
import { LineBreakdown } from '@/components/line-breakdown';
import { OrderStatusBadge } from '@/components/order-status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import type { Order, Product } from '@/lib/api/capi';
import type { ApiResult } from '@/lib/api/result';
import { formatMoney } from '@/lib/money';
import { formatDateTime } from '@/lib/utils';
import Link from 'next/link';
import { type FormEvent, useState, useTransition } from 'react';

const CURRENCIES = Object.values(Currency);

const REASON_LABEL: Record<CouponRejectionReason, string> = {
  UNKNOWN: 'Unknown code',
  EXPIRED: 'Expired',
  NOT_YET_VALID: 'Not valid yet',
  PRODUCT_MISMATCH: 'Not valid for this product',
  MIN_ORDER: 'Base price below the minimum order'
};

type Failure = Extract<ApiResult<unknown>, { ok: false }>;

function describeFailure(failure: Failure): string {
  const status = failure.status === null ? '' : ` (HTTP ${failure.status})`;
  return `${failure.code}${status}: ${failure.message}`;
}

type Props = { products: Product[]; discountedProductIds: string[] };

export function Checkout({ products, discountedProductIds }: Props) {
  const [customerId, setCustomerId] = useState('cus_001');
  const [productId, setProductId] = useState(products[0]?.id ?? '');
  const [currency, setCurrency] = useState<Currency>(Currency.USD);
  const [couponCode, setCouponCode] = useState('');
  const [quote, setQuote] = useState<Quote | null>(null);
  const [order, setOrder] = useState<Order | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [pending, startTransition] = useTransition();

  function request(): QuoteRequest {
    const code = couponCode.trim();
    return {
      customerId: customerId.trim(),
      productId,
      currency,
      ...(code ? { couponCode: code } : {})
    };
  }

  function onGetQuote(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError(null);
    startTransition(async () => {
      const result = await createQuoteAction(request());
      setOrder(null);
      setQuote(result.ok ? result.data : null);
      if (!result.ok) {
        setError(describeFailure(result));
      }
    });
  }

  function onPlaceOrder() {
    setError(null);
    startTransition(async () => {
      const result = await placeOrderAction(request());
      setQuote(null);
      setOrder(result.ok ? result.data : null);
      if (!result.ok) {
        setError(describeFailure(result));
      }
    });
  }

  const ready = Boolean(productId && customerId.trim());

  return (
    <div className='grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]'>
      <Card>
        <CardHeader>
          <CardTitle>Request</CardTitle>
        </CardHeader>
        <CardContent>
          <form
            onSubmit={onGetQuote}
            className='grid gap-4'
          >
            <div className='grid gap-2'>
              <Label htmlFor='customer-id'>Customer id</Label>
              <Input
                id='customer-id'
                value={customerId}
                maxLength={64}
                autoComplete='off'
                onChange={(event) => setCustomerId(event.target.value)}
              />
            </div>
            <div className='grid gap-2'>
              <Label htmlFor='product'>Product</Label>
              <Select
                value={productId}
                onValueChange={setProductId}
              >
                <SelectTrigger id='product'>
                  <SelectValue placeholder='No products' />
                </SelectTrigger>
                <SelectContent>
                  {products.map((product) => {
                    const price = product.prices[currency];
                    return (
                      <SelectItem
                        key={product.id}
                        value={product.id}
                      >
                        {product.name}
                        {price === undefined
                          ? ', no price'
                          : `, ${formatMoney(price, currency)}`}
                        {discountedProductIds.includes(product.id) ? (
                          <Badge
                            variant='warning'
                            className='ml-2'
                          >
                            On discount
                          </Badge>
                        ) : null}
                      </SelectItem>
                    );
                  })}
                </SelectContent>
              </Select>
            </div>
            <div className='grid gap-2'>
              <Label htmlFor='currency'>Currency</Label>
              <Select
                value={currency}
                onValueChange={(value) => setCurrency(value as Currency)}
              >
                <SelectTrigger id='currency'>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {CURRENCIES.map((value) => (
                    <SelectItem
                      key={value}
                      value={value}
                    >
                      {value}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
            <div className='grid gap-2'>
              <Label htmlFor='coupon-code'>Coupon code, optional</Label>
              <Input
                id='coupon-code'
                value={couponCode}
                maxLength={64}
                autoComplete='off'
                placeholder='Code'
                onChange={(event) => setCouponCode(event.target.value)}
              />
            </div>
            <div className='flex flex-wrap gap-2'>
              <Button
                type='submit'
                variant='outline'
                disabled={pending || !ready}
              >
                Get quote
              </Button>
              <Button
                type='button'
                disabled={pending || !ready}
                onClick={onPlaceOrder}
              >
                Place order
              </Button>
            </div>
            <p className='text-xs text-muted-foreground'>
              Get quote asks the price service directly. Place order goes
              through capi, which asks the price service and records the quote
              it gets back.
            </p>
          </form>
        </CardContent>
      </Card>
      <div className='space-y-4'>
        {error ? (
          <p
            role='alert'
            className='rounded-md border border-destructive/40 p-3 text-sm text-destructive'
          >
            {error}
          </p>
        ) : null}
        {order ? <PlacedOrder order={order} /> : null}
        {quote ? (
          <QuoteResult quote={quote} />
        ) : order ? null : (
          <p className='text-sm text-muted-foreground'>
            Get a quote to see the price breakdown, or place an order.
          </p>
        )}
      </div>
    </div>
  );
}

function QuoteResult({ quote }: { quote: Quote }) {
  const rejection = quote.couponRejection;
  return (
    <Card>
      <CardHeader>
        <CardTitle>Quote</CardTitle>
        <p className='font-mono text-xs text-muted-foreground'>
          {quote.id}, {formatDateTime(quote.createdAt)}
        </p>
      </CardHeader>
      <CardContent className='space-y-4'>
        <LineBreakdown
          lines={quote.lines}
          currency={quote.currency}
          totalMinor={quote.totalMinor}
        />
        {rejection ? (
          <p className='flex justify-between gap-2 text-sm'>
            <span>
              Coupon <span className='font-mono'>{rejection.code}</span>{' '}
              rejected
            </span>
            <span className='text-muted-foreground'>
              {REASON_LABEL[rejection.reason]} ({rejection.reason})
            </span>
          </p>
        ) : null}
      </CardContent>
    </Card>
  );
}

function PlacedOrder({ order }: { order: Order }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>Order placed</CardTitle>
      </CardHeader>
      <CardContent className='flex flex-wrap items-center gap-3 text-sm'>
        <Link
          href={`/orders?order=${encodeURIComponent(order.id)}`}
          className='font-mono underline'
        >
          {order.id}
        </Link>
        <OrderStatusBadge status={order.status} />
        <span className='tabular-nums'>
          {formatMoney(order.totalMinor, order.currency)}
        </span>
        <span className='font-mono text-xs text-muted-foreground'>
          quote {order.quoteId ?? '-'}
        </span>
      </CardContent>
    </Card>
  );
}
