'use client';

import {
  type CouponRejectionReason,
  Currency,
  type Quote,
  type QuoteRequest
} from '@/api/price-service/model';
import { createQuoteAction, placeOrderAction } from '@/app/actions';
import { CouponPicker } from '@/components/checkout/coupon-picker';
import {
  type CustomerChoice,
  CustomerPicker
} from '@/components/checkout/customer-picker';
import { LineBreakdown } from '@/components/line-breakdown';
import { OrderStatusBadge } from '@/components/order-status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from '@/components/ui/select';
import type { Coupon, Order, Product } from '@/lib/api/capi';
import type { Customer } from '@/lib/api/ims';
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

// What was sent, kept with each result so the result column never reads the live form.
type Sent = {
  customer: CustomerChoice;
  productName: string;
  currency: Currency;
  couponCode: string | null;
};

type Props = {
  products: Product[];
  discountedProductIds: string[];
  coupons: Coupon[];
  customers: ApiResult<Customer[]>;
};

export function Checkout({
  products,
  discountedProductIds,
  coupons,
  customers
}: Props) {
  const [customer, setCustomer] = useState<CustomerChoice | null>(() => {
    const first = customers.ok ? customers.data[0] : undefined;
    return first ? { id: first.id, customer: first } : null;
  });
  const [productId, setProductId] = useState(products[0]?.id ?? '');
  const [currency, setCurrency] = useState<Currency>(Currency.USD);
  const [couponCode, setCouponCode] = useState('');
  const [quote, setQuote] = useState<{ quote: Quote; sent: Sent } | null>(null);
  const [order, setOrder] = useState<{ order: Order; sent: Sent } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [pending, startTransition] = useTransition();

  function snapshot(): { body: QuoteRequest; sent: Sent } | null {
    if (!customer) {
      return null;
    }
    const code = couponCode.trim();
    return {
      body: {
        customerId: customer.id,
        productId,
        currency,
        ...(code ? { couponCode: code } : {})
      },
      sent: {
        customer,
        productName:
          products.find((product) => product.id === productId)?.name ??
          productId,
        currency,
        couponCode: code || null
      }
    };
  }

  function onGetQuote(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const request = snapshot();
    if (!request) {
      return;
    }
    setError(null);
    startTransition(async () => {
      const result = await createQuoteAction(request.body);
      setOrder(null);
      setQuote(result.ok ? { quote: result.data, sent: request.sent } : null);
      if (!result.ok) {
        setError(describeFailure(result));
      }
    });
  }

  function onPlaceOrder() {
    const request = snapshot();
    if (!request) {
      return;
    }
    setError(null);
    startTransition(async () => {
      const result = await placeOrderAction(request.body);
      setOrder(result.ok ? { order: result.data, sent: request.sent } : null);
      if (!result.ok) {
        setError(describeFailure(result));
      }
    });
  }

  const ready = Boolean(productId && customer);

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
              <Label htmlFor='customer'>Customer</Label>
              <CustomerPicker
                id='customer'
                initial={customers}
                value={customer}
                onChange={setCustomer}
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
              <Label htmlFor='coupon'>Coupon, optional</Label>
              <CouponPicker
                id='coupon'
                coupons={coupons}
                products={products}
                productId={productId}
                value={couponCode}
                onChange={setCouponCode}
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
              Get quote calls the price service. Place order goes through capi,
              which records the quote.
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
        {order ? (
          <PlacedOrder
            order={order.order}
            sent={order.sent}
          />
        ) : null}
        {quote ? (
          <QuoteResult
            quote={quote.quote}
            sent={quote.sent}
            stale={order !== null}
          />
        ) : order ? null : (
          <p className='text-sm text-muted-foreground'>
            Get a quote to see the price breakdown, or place an order.
          </p>
        )}
      </div>
    </div>
  );
}

function RequestSummary({ sent }: { sent: Sent }) {
  const items: [string, string][] = [
    ['Customer', sent.customer.customer?.email ?? sent.customer.id],
    ['Product', sent.productName],
    ['Currency', sent.currency],
    ['Coupon', sent.couponCode ?? 'none']
  ];
  return (
    <dl className='grid grid-cols-2 gap-x-4 gap-y-1 rounded-md bg-muted/50 px-3 py-2 text-xs sm:grid-cols-4'>
      {items.map(([term, detail]) => (
        <div
          key={term}
          className='min-w-0'
        >
          <dt className='text-muted-foreground'>{term}</dt>
          <dd
            className='truncate font-medium'
            title={detail}
          >
            {detail}
          </dd>
        </div>
      ))}
    </dl>
  );
}

function QuoteResult({
  quote,
  sent,
  stale
}: {
  quote: Quote;
  sent: Sent;
  stale: boolean;
}) {
  const rejection = quote.couponRejection;
  return (
    <Card>
      <CardHeader className='gap-2'>
        <CardTitle>{stale ? 'Last quote' : 'Quote'}</CardTitle>
        <p className='font-mono text-xs text-muted-foreground'>
          {quote.id}, {formatDateTime(quote.createdAt)}
        </p>
        <RequestSummary sent={sent} />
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

function PlacedOrder({ order, sent }: { order: Order; sent: Sent }) {
  return (
    <Card>
      <CardHeader className='gap-2'>
        <CardTitle>Order placed</CardTitle>
        <p className='font-mono text-xs text-muted-foreground'>
          {formatDateTime(order.createdAt)}
        </p>
        <RequestSummary sent={sent} />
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
